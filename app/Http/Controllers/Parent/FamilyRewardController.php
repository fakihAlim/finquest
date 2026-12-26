<?php

namespace App\Http\Controllers\Parent;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Family\Models\FamilyReward;
use App\Domain\Family\Support\FamilyContext;
use App\Domain\Finance\Actions\ProvisionPlayerSavingsAction;
use App\Domain\Learning\Models\LearningProgress;
use App\Domain\Notification\Models\AppNotification;
use App\Domain\Player\Models\PlayerProfile;
use App\Http\Controllers\Controller;
use App\Support\CurrencyHelper;
use App\Support\TimeHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class FamilyRewardController extends Controller
{
    public function __construct(
        private readonly FamilyContext $familyContext,
        private readonly ProvisionPlayerSavingsAction $provisionSavings,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function index(Request $request): Response|RedirectResponse
    {
        $family = $this->familyContext->activeFamily($request->user());
        if ($family === null) {
            return redirect()->route('parent.onboarding.family');
        }

        Gate::authorize('managePlayers', $family);

        $players = PlayerProfile::query()
            ->with('savingsAccount')
            ->forFamily($family->id)
            ->orderBy('display_name')
            ->get();

        $rewards = FamilyReward::query()
            ->with('player.savingsAccount')
            ->where('family_id', $family->id)
            ->latest('id')
            ->get()
            ->map(function (FamilyReward $reward) use ($family): array {
                $player = $reward->player;
                $current = match ($reward->target_type) {
                    'savings_balance' => (int) (($player->savingsAccount ?? $this->provisionSavings->execute($player))->cached_balance),
                    'total_xp' => (int) $player->total_xp,
                    'lessons_completed' => LearningProgress::query()->where('player_id', $player->id)->where('status', 'completed')->count(),
                    default => 0,
                };
                $percent = $reward->target_value > 0 ? (int) min(100, round(($current / $reward->target_value) * 100)) : 0;

                return [
                    'id' => $reward->id,
                    'player_name' => $player->display_name,
                    'title' => $reward->title,
                    'description' => $reward->description,
                    'target_type' => $reward->target_type,
                    'current_label' => $reward->target_type === 'savings_balance' ? CurrencyHelper::formatVrp($current) : (string) $current,
                    'target_label' => $reward->target_type === 'savings_balance' ? CurrencyHelper::formatVrp((int) $reward->target_value) : (string) $reward->target_value,
                    'progress_percent' => $percent,
                    'is_reached' => $current >= (int) $reward->target_value,
                    'status' => $reward->status,
                    'fulfilled_at_label' => TimeHelper::formatOperational($reward->fulfilled_at, 'd M Y', $family->timezone),
                ];
            });

        return Inertia::render('Parent/Rewards', [
            'players' => $players->map(fn (PlayerProfile $p) => [
                'id' => $p->id,
                'display_name' => $p->display_name,
            ])->values()->all(),
            'rewards' => $rewards,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $family = $this->familyContext->activeFamily($request->user());
        if ($family === null) {
            return redirect()->route('parent.onboarding.family');
        }

        Gate::authorize('managePlayers', $family);

        $validated = $request->validate([
            'player_id' => ['required', 'integer'],
            'title' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:400'],
            'target_type' => ['required', Rule::in(['savings_balance', 'total_xp', 'lessons_completed'])],
            'target_value' => ['required', 'integer', 'min:1', 'max:100000000'],
        ]);

        $player = PlayerProfile::query()->forFamily($family->id)->findOrFail((int) $validated['player_id']);

        $reward = FamilyReward::query()->create([
            'family_id' => $family->id,
            'player_id' => $player->id,
            'title' => trim($validated['title']),
            'description' => $validated['description'] ?? null,
            'target_type' => $validated['target_type'],
            'target_value' => (int) $validated['target_value'],
            'status' => 'active',
            'created_by' => $request->user()->id,
        ]);

        AppNotification::query()->create([
            'family_id' => $family->id,
            'user_id' => $player->user_id,
            'type' => 'family_reward_created',
            'title' => 'Hadiah Kesepakatan Baru',
            'body' => "Orang tuamu membuat target hadiah: \"{$reward->title}\".",
            'data' => ['family_reward_id' => $reward->id],
        ]);

        $this->auditLogger->log('family_reward.created', $request->user(), $family->id, $reward, ['player_id' => $player->id], $request->ip());

        return back()->with('success', "Target hadiah \"{$reward->title}\" berhasil dibuat.");
    }

    public function fulfill(Request $request, FamilyReward $reward): RedirectResponse
    {
        $family = $this->familyContext->activeFamily($request->user());
        abort_if($family === null || $reward->family_id !== $family->id, 403);

        $reward->update([
            'status' => 'fulfilled',
            'fulfilled_at' => TimeHelper::nowUtc(),
        ]);

        $this->auditLogger->log('family_reward.fulfilled', $request->user(), $family->id, $reward, [], $request->ip());

        return back()->with('success', "Hadiah \"{$reward->title}\" ditandai sudah diberikan.");
    }
}
