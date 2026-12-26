<?php

namespace App\Http\Controllers\Parent;

use App\Domain\Allowance\Actions\CreateAllowanceScheduleAction;
use App\Domain\Allowance\Actions\GrantManualAllowanceAction;
use App\Domain\Allowance\Actions\UpdateAllowanceScheduleAction;
use App\Domain\Allowance\Models\AllowanceSchedule;
use App\Domain\Family\Support\FamilyContext;
use App\Domain\Finance\Actions\EnsureFamilyEconomicSettingsAction;
use App\Domain\Finance\Actions\ProvisionPlayerWalletAction;
use App\Domain\Finance\Actions\ReverseTransactionAction;
use App\Domain\Finance\Exceptions\InsufficientBalanceException;
use App\Domain\Finance\Exceptions\TransactionAlreadyReversedException;
use App\Domain\Finance\Models\FinancialTransaction;
use App\Domain\Player\Models\PlayerProfile;
use App\Http\Controllers\Controller;
use App\Http\Requests\Allowance\GrantManualAllowanceRequest;
use App\Http\Requests\Allowance\StoreAllowanceScheduleRequest;
use App\Http\Requests\Allowance\UpdateAllowanceScheduleRequest;
use App\Http\Requests\Finance\ReverseTransactionRequest;
use App\Support\CurrencyHelper;
use App\Support\TimeHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class AllowanceController extends Controller
{
    public function __construct(
        private readonly FamilyContext $familyContext,
        private readonly ProvisionPlayerWalletAction $provisionWallet,
        private readonly EnsureFamilyEconomicSettingsAction $familySettings,
    ) {}

    public function index(Request $request): Response|RedirectResponse
    {
        $family = $this->familyContext->activeFamily($request->user());
        if ($family === null) {
            return redirect()->route('parent.onboarding.family');
        }

        Gate::authorize('managePlayers', $family);
        $settings = $this->familySettings->execute($family);

        $players = PlayerProfile::query()
            ->with('wallet')
            ->forFamily($family->id)
            ->orderBy('display_name')
            ->get()
            ->map(function (PlayerProfile $player): array {
                $wallet = $player->wallet ?? $this->provisionWallet->execute($player);

                return [
                    'id' => $player->id,
                    'display_name' => $player->display_name,
                    'login_username' => $player->login_username,
                    'avatar_key' => $player->avatar_key,
                    'status' => $player->status,
                    'wallet_balance' => (int) $wallet->cached_balance,
                    'wallet_balance_label' => CurrencyHelper::formatVrp((int) $wallet->cached_balance),
                ];
            });

        $schedules = AllowanceSchedule::query()
            ->with('player:id,display_name,login_username')
            ->withCount('payments')
            ->where('family_id', $family->id)
            ->latest('created_at')
            ->get()
            ->map(fn (AllowanceSchedule $s) => [
                'id' => $s->id,
                'player_id' => $s->player_id,
                'player_name' => $s->player?->display_name ?? '-',
                'amount' => (int) $s->amount,
                'amount_label' => CurrencyHelper::formatVrp((int) $s->amount),
                'frequency' => $s->frequency,
                'weekday' => $s->weekday,
                'day_of_month' => $s->day_of_month,
                'description' => $s->description,
                'starts_at' => $s->starts_at?->format('Y-m-d'),
                'ends_at' => $s->ends_at?->format('Y-m-d'),
                'next_run_label' => TimeHelper::formatOperational($s->next_run_at, 'd M Y H:i', $family->timezone),
                'status' => $s->status,
                'payments_count' => $s->payments_count,
            ]);

        $transactions = FinancialTransaction::query()
            ->with(['entries.account', 'reversal'])
            ->where('family_id', $family->id)
            ->latest('occurred_at')
            ->latest('id')
            ->paginate(12)
            ->withQueryString()
            ->through(function (FinancialTransaction $tx) use ($family): array {
                $totalAmount = (int) $tx->entries->where('entry_type', 'credit')->sum('amount');
                $recipientEntry = $tx->entries->first(fn ($e) => $e->account && str_starts_with($e->account->account_code, 'WALLET_LIABILITY:'));

                return [
                    'id' => $tx->id,
                    'transaction_number' => $tx->transaction_number,
                    'transaction_type' => $tx->transaction_type,
                    'description' => $tx->description,
                    'amount' => $totalAmount,
                    'amount_label' => CurrencyHelper::formatVrp($totalAmount),
                    'account_name' => $recipientEntry?->account?->account_name ?? '-',
                    'status' => $tx->status,
                    'can_reverse' => $tx->status === 'posted' && $tx->transaction_type !== 'reversal' && $tx->reversal === null,
                    'occurred_at_label' => TimeHelper::formatOperational($tx->occurred_at, 'd M Y H:i', $family->timezone),
                ];
            });

        return Inertia::render('Parent/Allowances/Index', [
            'family' => [
                'id' => $family->id,
                'name' => $family->name,
                'timezone' => $family->timezone,
            ],
            'limits' => [
                'max_manual_allowance' => (int) $settings->max_manual_allowance,
                'max_scheduled_allowance' => (int) $settings->max_scheduled_allowance,
            ],
            'selectedPlayerId' => $request->query('player') ? (int) $request->query('player') : null,
            'players' => $players,
            'schedules' => $schedules,
            'transactions' => $transactions,
            'avatars' => config('finquest.avatars', []),
            'todayLocal' => TimeHelper::nowUtc()->setTimezone($family->timezone)->format('Y-m-d'),
        ]);
    }

    public function grantManual(
        GrantManualAllowanceRequest $request,
        PlayerProfile $player,
        GrantManualAllowanceAction $action,
    ): RedirectResponse {
        Gate::authorize('updateByParent', $player);

        $result = $action->execute(
            parent: $request->user(),
            player: $player,
            amount: (int) $request->validated('amount'),
            description: (string) ($request->validated('description') ?? ''),
            clientIdempotencyKey: (string) $request->validated('idempotency_key'),
            ipAddress: $request->ip(),
        );

        $amountLabel = CurrencyHelper::formatVrp((int) $request->validated('amount'));
        $message = $result->wasDuplicate
            ? 'Permintaan ini sudah pernah diproses sebelumnya. Saldo tidak digandakan.'
            : "Uang saku {$amountLabel} berhasil dikirim ke {$player->display_name}.";

        return back()->with('success', $message);
    }

    public function storeSchedule(
        StoreAllowanceScheduleRequest $request,
        CreateAllowanceScheduleAction $action,
    ): RedirectResponse {
        $family = $this->familyContext->activeFamily($request->user());
        if ($family === null) {
            return redirect()->route('parent.onboarding.family');
        }

        // Batasi penerima strictly ke keluarga sesi terautentikasi.
        $player = PlayerProfile::query()
            ->forFamily($family->id)
            ->findOrFail((int) $request->validated('player_id'));

        Gate::authorize('updateByParent', $player);

        $action->execute(
            parent: $request->user(),
            player: $player,
            data: $request->validated(),
            ipAddress: $request->ip(),
        );

        return back()->with('success', "Jadwal uang saku untuk {$player->display_name} berhasil disimpan.");
    }

    public function updateSchedule(
        UpdateAllowanceScheduleRequest $request,
        AllowanceSchedule $schedule,
        UpdateAllowanceScheduleAction $action,
    ): RedirectResponse {
        Gate::authorize('manage', $schedule);

        $action->execute(
            parent: $request->user(),
            schedule: $schedule,
            data: $request->validated(),
            ipAddress: $request->ip(),
        );

        return back()->with('success', 'Jadwal uang saku diperbarui untuk pembayaran periode berikutnya.');
    }

    public function reverse(
        ReverseTransactionRequest $request,
        FinancialTransaction $transaction,
        ReverseTransactionAction $action,
    ): RedirectResponse {
        Gate::authorize('reverse', $transaction);

        try {
            $action->execute(
                actor: $request->user(),
                original: $transaction,
                reason: (string) $request->validated('reason'),
                ipAddress: $request->ip(),
            );
        } catch (InsufficientBalanceException|TransactionAlreadyReversedException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Transaksi pembalik (reversal) berhasil dicatat tanpa menghapus riwayat lama.');
    }
}
