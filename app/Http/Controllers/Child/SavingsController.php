<?php

namespace App\Http\Controllers\Child;

use App\Domain\Family\Support\FamilyContext;
use App\Domain\Finance\Actions\ProvisionPlayerSavingsAction;
use App\Domain\Finance\Actions\ProvisionPlayerWalletAction;
use App\Domain\Finance\Actions\TransferWalletToSavingsAction;
use App\Domain\Finance\Actions\WithdrawSavingsToWalletAction;
use App\Domain\Finance\Exceptions\InsufficientBalanceException;
use App\Domain\Finance\Models\InterestAccrual;
use App\Domain\Finance\Models\SavingsGoal;
use App\Http\Controllers\Controller;
use App\Http\Requests\Finance\SavingsTransferRequest;
use App\Support\CurrencyHelper;
use App\Support\TimeHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SavingsController extends Controller
{
    public function __construct(
        private readonly FamilyContext $familyContext,
        private readonly ProvisionPlayerWalletAction $provisionWallet,
        private readonly ProvisionPlayerSavingsAction $provisionSavings,
    ) {}

    public function show(Request $request): Response
    {
        $player = $this->familyContext->activePlayerProfile($request->user());
        abort_if($player === null, 403, 'Profil pemain tidak ditemukan.');

        $family = $this->familyContext->activeFamily($request->user());
        $wallet = $this->provisionWallet->execute($player);
        $savings = $this->provisionSavings->execute($player);

        $totalInterest = (int) InterestAccrual::query()
            ->where('savings_account_id', $savings->id)
            ->sum('interest_amount');

        $accruals = InterestAccrual::query()
            ->where('savings_account_id', $savings->id)
            ->latest('period_end')
            ->paginate(10)
            ->withQueryString()
            ->through(fn (InterestAccrual $row) => [
                'id' => $row->id,
                'period_label' => TimeHelper::formatOperational($row->period_start, 'd M Y H:i', $family?->timezone)
                    .' s.d. '.TimeHelper::formatOperational($row->period_end, 'd M Y H:i', $family?->timezone),
                'principal_label' => CurrencyHelper::formatVrp((int) $row->principal_amount),
                'raw_interest' => (string) $row->raw_interest,
                'interest_amount' => (int) $row->interest_amount,
                'interest_label' => CurrencyHelper::formatVrp((int) $row->interest_amount),
                'remainder_after' => (string) $row->remainder_after,
                'status' => $row->status,
            ]);

        $goals = SavingsGoal::query()
            ->where('family_id', $player->family_id)
            ->where('player_id', $player->id)
            ->latest('id')
            ->get()
            ->map(function (SavingsGoal $g) use ($savings): array {
                $balance = (int) $savings->cached_balance;
                $target = (int) $g->target_amount;
                $percent = $target > 0 ? (int) min(100, round(($balance / $target) * 100)) : 0;

                return [
                    'id' => $g->id,
                    'title' => $g->title,
                    'target_amount' => $target,
                    'target_label' => CurrencyHelper::formatVrp($target),
                    'progress_percent' => $percent,
                    'is_reached' => $balance >= $target,
                    'status' => $g->status,
                ];
            });

        return Inertia::render('Child/FinBank/Savings', [
            'wallet' => [
                'balance' => (int) $wallet->cached_balance,
                'balance_label' => CurrencyHelper::formatVrp((int) $wallet->cached_balance),
            ],
            'savings' => [
                'balance' => (int) $savings->cached_balance,
                'balance_label' => CurrencyHelper::formatVrp((int) $savings->cached_balance),
                'interest_rate_decimal' => (string) $savings->interest_rate,
                'interest_rate_percent' => rtrim(rtrim(bcmul((string) $savings->interest_rate, '100', 4), '0'), '.'),
                'fractional_remainder' => (string) $savings->fractional_interest_remainder,
                'total_interest_label' => CurrencyHelper::formatVrp($totalInterest),
                'last_accrued_label' => TimeHelper::formatOperational($savings->last_accrued_at, 'd M Y H:i', $family?->timezone),
            ],
            'goals' => $goals,
            'accruals' => $accruals,
        ]);
    }

    public function storeGoal(Request $request): RedirectResponse
    {
        $player = $this->familyContext->activePlayerProfile($request->user());
        abort_if($player === null, 403);

        $validated = $request->validate([
            'title' => ['required', 'string', 'min:2', 'max:120'],
            'target_amount' => ['required', 'integer', 'min:1000', 'max:100000000'],
        ], [
            'title.required' => 'Nama target tabungan wajib diisi.',
            'target_amount.min' => 'Target minimal VRp1.000.',
        ]);

        SavingsGoal::query()->create([
            'family_id' => $player->family_id,
            'player_id' => $player->id,
            'title' => trim($validated['title']),
            'target_amount' => (int) $validated['target_amount'],
            'status' => 'active',
        ]);

        return back()->with('success', 'Target tabungan baru berhasil ditambahkan.');
    }

    public function completeGoal(Request $request, SavingsGoal $goal): RedirectResponse
    {
        $player = $this->familyContext->activePlayerProfile($request->user());
        abort_if($player === null || $goal->family_id !== $player->family_id || $goal->player_id !== $player->id, 403);

        $goal->update(['status' => 'completed']);

        return back()->with('success', "Selamat! Target tabungan \"{$goal->title}\" ditandai tercapai.");
    }

    public function deleteGoal(Request $request, SavingsGoal $goal): RedirectResponse
    {
        $player = $this->familyContext->activePlayerProfile($request->user());
        abort_if($player === null || $goal->family_id !== $player->family_id || $goal->player_id !== $player->id, 403);

        $goal->delete();

        return back()->with('success', 'Target tabungan dihapus.');
    }

    public function deposit(SavingsTransferRequest $request, TransferWalletToSavingsAction $action): RedirectResponse
    {
        $player = $this->familyContext->activePlayerProfile($request->user());
        abort_if($player === null, 403, 'Profil pemain tidak ditemukan.');

        try {
            $result = $action->execute(
                actor: $request->user(),
                player: $player,
                amount: (int) $request->validated('amount'),
                clientIdempotencyKey: (string) $request->validated('idempotency_key'),
                ipAddress: $request->ip(),
            );
        } catch (InsufficientBalanceException $e) {
            return back()->with('error', $e->getMessage());
        }

        $label = CurrencyHelper::formatVrp((int) $request->validated('amount'));
        $msg = $result->wasDuplicate
            ? 'Setoran ini sudah diproses sebelumnya.'
            : "Berhasil menabung {$label} dari Dompet ke Tabungan Pintar.";

        return back()->with('success', $msg);
    }

    public function withdraw(SavingsTransferRequest $request, WithdrawSavingsToWalletAction $action): RedirectResponse
    {
        $player = $this->familyContext->activePlayerProfile($request->user());
        abort_if($player === null, 403, 'Profil pemain tidak ditemukan.');

        try {
            $result = $action->execute(
                actor: $request->user(),
                player: $player,
                amount: (int) $request->validated('amount'),
                clientIdempotencyKey: (string) $request->validated('idempotency_key'),
                ipAddress: $request->ip(),
            );
        } catch (InsufficientBalanceException $e) {
            return back()->with('error', $e->getMessage());
        }

        $label = CurrencyHelper::formatVrp((int) $request->validated('amount'));
        $msg = $result->wasDuplicate
            ? 'Penarikan ini sudah diproses sebelumnya.'
            : "Berhasil menarik {$label} dari Tabungan Pintar ke Dompet.";

        return back()->with('success', $msg);
    }
}
