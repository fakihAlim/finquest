<?php

namespace App\Domain\Quest\Services;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Finance\Actions\ProvisionPlayerWalletAction;
use App\Domain\Finance\Actions\ProvisionSystemAccountsAction;
use App\Domain\Finance\Data\JournalLine;
use App\Domain\Finance\Services\LedgerService;
use App\Domain\Gamification\Services\AchievementService;
use App\Domain\Gamification\Services\XpService;
use App\Domain\Notification\Models\AppNotification;
use App\Domain\Player\Models\PlayerProfile;
use App\Domain\Quest\Models\PlayerQuest;
use App\Domain\Quest\Models\Quest;
use App\Models\User;
use App\Support\CurrencyHelper;
use App\Support\TimeHelper;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class QuestService
{
    public function __construct(
        private readonly XpService $xpService,
        private readonly AchievementService $achievementService,
        private readonly LedgerService $ledgerService,
        private readonly ProvisionSystemAccountsAction $systemAccounts,
        private readonly ProvisionPlayerWalletAction $provisionWallet,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function periodKey(string $frequency, string $timezone, ?CarbonInterface $at = null): string
    {
        $local = ($at ? CarbonImmutable::instance($at) : TimeHelper::nowUtc())->setTimezone($timezone);

        return match ($frequency) {
            'daily' => $local->format('Y-m-d'),
            'weekly' => $local->format('o-\WW'),
            default => 'special',
        };
    }

    public function ensureActiveQuestsForPlayer(PlayerProfile $player, ?CarbonInterface $at = null): void
    {
        $player->loadMissing('family');
        $timezone = $player->family?->timezone ?? TimeHelper::operationalTimezone();
        $quests = Quest::query()->where('is_active', true)->get();

        foreach ($quests as $quest) {
            $period = $this->periodKey($quest->frequency, $timezone, $at);

            PlayerQuest::query()->firstOrCreate(
                [
                    'player_id' => $player->id,
                    'quest_id' => $quest->id,
                    'period_key' => $period,
                ],
                [
                    'family_id' => $player->family_id,
                    'progress_value' => 0,
                    'target_value' => (int) $quest->target_value,
                    'status' => 'active',
                ],
            );
        }
    }

    public function recordProgress(PlayerProfile $player, string $ruleType, int $increment = 1, ?CarbonInterface $at = null): void
    {
        if ($increment <= 0) {
            return;
        }

        $this->ensureActiveQuestsForPlayer($player, $at);
        $player->loadMissing('family');
        $timezone = $player->family?->timezone ?? TimeHelper::operationalTimezone();

        $quests = Quest::query()
            ->where('is_active', true)
            ->where('rule_type', $ruleType)
            ->get();

        foreach ($quests as $quest) {
            $period = $this->periodKey($quest->frequency, $timezone, $at);

            DB::transaction(function () use ($player, $quest, $period, $increment): void {
                $pq = PlayerQuest::query()
                    ->where('player_id', $player->id)
                    ->where('quest_id', $quest->id)
                    ->where('period_key', $period)
                    ->lockForUpdate()
                    ->first();

                if ($pq === null || $pq->status !== 'active') {
                    return;
                }

                $newProgress = min((int) $pq->target_value, (int) $pq->progress_value + $increment);
                $completed = $newProgress >= (int) $pq->target_value;

                $pq->update([
                    'progress_value' => $newProgress,
                    'status' => $completed ? 'completed' : 'active',
                    'completed_at' => $completed ? TimeHelper::nowUtc() : null,
                ]);

                if ($completed) {
                    AppNotification::query()->create([
                        'family_id' => $player->family_id,
                        'user_id' => $player->user_id,
                        'type' => 'quest_completed',
                        'title' => 'Misi Selesai!',
                        'body' => "Misi \"{$quest->title}\" selesai. Klaim hadiahmu di Quest Center.",
                        'data' => ['player_quest_id' => $pq->id, 'quest_id' => $quest->id],
                    ]);
                }
            });
        }
    }

    public function claimReward(User $actor, PlayerQuest $playerQuest, ?string $ipAddress = null): PlayerQuest
    {
        $claimed = DB::transaction(function () use ($actor, $playerQuest, $ipAddress): PlayerQuest {
            $locked = PlayerQuest::query()
                ->with(['quest', 'player'])
                ->where('id', $playerQuest->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status === 'rewarded') {
                throw ValidationException::withMessages([
                    'quest' => 'Hadiah misi ini sudah pernah diklaim.',
                ]);
            }

            if ($locked->status !== 'completed') {
                throw ValidationException::withMessages([
                    'quest' => 'Misi ini belum selesai untuk diklaim.',
                ]);
            }

            $quest = $locked->quest;
            $player = $locked->player;

            if ((int) $quest->xp_reward > 0) {
                $this->xpService->award(
                    player: $player,
                    amount: (int) $quest->xp_reward,
                    sourceType: Quest::class,
                    sourceId: $quest->id,
                    reason: "Hadiah misi: {$quest->title}",
                    idempotencyKey: "quest:reward:xp:{$locked->id}",
                    createdBy: $actor,
                );
            }

            if ((int) $quest->vrp_reward > 0) {
                $treasury = $this->systemAccounts->treasury();
                $wallet = $this->provisionWallet->execute($player);
                $vrpLabel = CurrencyHelper::formatVrp((int) $quest->vrp_reward);

                $this->ledgerService->post(
                    familyId: $player->family_id,
                    transactionType: 'quest_reward',
                    description: "Hadiah misi {$quest->title} ({$vrpLabel})",
                    idempotencyKey: "quest:reward:vrp:{$locked->id}",
                    lines: [
                        new JournalLine($treasury->id, 'debit', (int) $quest->vrp_reward),
                        new JournalLine($wallet->financial_account_id, 'credit', (int) $quest->vrp_reward),
                    ],
                    createdBy: $actor->id,
                    sourceType: PlayerQuest::class,
                    sourceId: $locked->id,
                );
            }

            $locked->update([
                'status' => 'rewarded',
                'rewarded_at' => TimeHelper::nowUtc(),
            ]);

            $this->auditLogger->log(
                action: 'quest.reward_claimed',
                actor: $actor,
                familyId: $player->family_id,
                subject: $locked,
                metadata: [
                    'quest_code' => $quest->code,
                    'xp_reward' => (int) $quest->xp_reward,
                    'vrp_reward' => (int) $quest->vrp_reward,
                ],
                ipAddress: $ipAddress,
            );

            return $locked->refresh();
        }, 3);

        $this->achievementService->evaluateForPlayer($claimed->player);

        return $claimed;
    }

    public function ensureActiveQuestsForAllPlayers(string $frequency, ?CarbonInterface $at = null): int
    {
        $count = 0;
        $quests = Quest::query()->where('is_active', true)->where('frequency', $frequency)->get();
        if ($quests->isEmpty()) {
            return 0;
        }

        PlayerProfile::query()
            ->with('family')
            ->where('status', 'active')
            ->chunkById(200, function ($players) use ($quests, $frequency, $at, &$count): void {
                foreach ($players as $player) {
                    $timezone = $player->family?->timezone ?? TimeHelper::operationalTimezone();
                    $period = $this->periodKey($frequency, $timezone, $at);

                    foreach ($quests as $quest) {
                        PlayerQuest::query()->firstOrCreate(
                            [
                                'player_id' => $player->id,
                                'quest_id' => $quest->id,
                                'period_key' => $period,
                            ],
                            [
                                'family_id' => $player->family_id,
                                'progress_value' => 0,
                                'target_value' => (int) $quest->target_value,
                                'status' => 'active',
                            ],
                        );
                        $count++;
                    }
                }
            });

        return $count;
    }
}
