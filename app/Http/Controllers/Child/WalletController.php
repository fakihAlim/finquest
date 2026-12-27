<?php

namespace App\Http\Controllers\Child;

use App\Domain\Family\Support\FamilyContext;
use App\Domain\Finance\Actions\ProvisionPlayerWalletAction;
use App\Domain\Finance\Actions\RecordSimulatedExpenseAction;
use App\Domain\Finance\Exceptions\InsufficientBalanceException;
use App\Domain\Finance\Models\JournalEntry;
use App\Domain\Finance\Models\SimulatedExpense;
use App\Http\Controllers\Controller;
use App\Support\CurrencyHelper;
use App\Support\TimeHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class WalletController extends Controller
{
    public function __construct(
        private readonly FamilyContext $familyContext,
        private readonly ProvisionPlayerWalletAction $provisionWallet,
    ) {}

    public function show(Request $request): Response
    {
        $player = $this->familyContext->activePlayerProfile($request->user());
        abort_if($player === null, 403, 'Profil pemain tidak ditemukan.');

        $family = $this->familyContext->activeFamily($request->user());
        $timezone = $family?->timezone ?? 'Asia/Jakarta';
        $wallet = $this->provisionWallet->execute($player);

        $entries = JournalEntry::query()
            ->with('transaction')
            ->where('financial_account_id', $wallet->financial_account_id)
            ->whereHas('transaction', fn ($q) => $q->where('family_id', $player->family_id))
            ->latest('created_at')
            ->latest('id')
            ->paginate(15)
            ->withQueryString()
            ->through(function (JournalEntry $entry) use ($timezone): array {
                $tx = $entry->transaction;
                $isIn = $entry->entry_type === 'credit';
                $signedAmount = $isIn ? (int) $entry->amount : -((int) $entry->amount);

                return [
                    'id' => $entry->id,
                    'transaction_number' => $tx->transaction_number,
                    'transaction_type' => $tx->transaction_type,
                    'description' => $tx->description,
                    'direction' => $isIn ? 'in' : 'out',
                    'amount' => (int) $entry->amount,
                    'signed_amount_label' => ($isIn ? '+' : '-').CurrencyHelper::formatVrp(abs($signedAmount)),
                    'status' => $tx->status,
                    'occurred_at_label' => TimeHelper::formatOperational($tx->occurred_at, 'd M Y H:i', $timezone),
                ];
            });

        $monthStartUtc = TimeHelper::nowUtc()->setTimezone($timezone)->startOfMonth()->setTimezone('UTC');
        $monthlyNeeds = (int) SimulatedExpense::query()
            ->where('family_id', $player->family_id)
            ->where('player_id', $player->id)
            ->where('category', 'need')
            ->where('spent_at', '>=', $monthStartUtc)
            ->sum('amount');
        $monthlyWants = (int) SimulatedExpense::query()
            ->where('family_id', $player->family_id)
            ->where('player_id', $player->id)
            ->where('category', 'want')
            ->where('spent_at', '>=', $monthStartUtc)
            ->sum('amount');
        $monthlyTotal = $monthlyNeeds + $monthlyWants;

        $recentExpenses = SimulatedExpense::query()
            ->where('family_id', $player->family_id)
            ->where('player_id', $player->id)
            ->latest('spent_at')
            ->limit(10)
            ->get()
            ->map(fn (SimulatedExpense $e) => [
                'id' => $e->id,
                'category' => $e->category,
                'title' => $e->title,
                'amount_label' => CurrencyHelper::formatVrp((int) $e->amount),
                'spent_at_label' => TimeHelper::formatOperational($e->spent_at, 'd M Y H:i', $timezone),
            ]);

        return Inertia::render('Child/FinBank/Wallet', [
            'player' => [
                'display_name' => $player->display_name,
                'avatar_key' => $player->avatar_key,
                'equipped_frame_key' => $player->equipped_frame_key,
            ],
            'wallet' => [
                'balance' => (int) $wallet->cached_balance,
                'balance_label' => CurrencyHelper::formatVrp((int) $wallet->cached_balance),
            ],
            'expenseSummary' => [
                'need_amount' => $monthlyNeeds,
                'need_label' => CurrencyHelper::formatVrp($monthlyNeeds),
                'need_percent' => $monthlyTotal > 0 ? (int) round(($monthlyNeeds / $monthlyTotal) * 100) : 0,
                'want_amount' => $monthlyWants,
                'want_label' => CurrencyHelper::formatVrp($monthlyWants),
                'want_percent' => $monthlyTotal > 0 ? (int) round(($monthlyWants / $monthlyTotal) * 100) : 0,
                'total_label' => CurrencyHelper::formatVrp($monthlyTotal),
            ],
            'recentExpenses' => $recentExpenses,
            'entries' => $entries,
            'avatars' => config('finquest.avatars', []),
        ]);
    }

    public function storeExpense(Request $request, RecordSimulatedExpenseAction $action): RedirectResponse
    {
        $player = $this->familyContext->activePlayerProfile($request->user());
        abort_if($player === null, 403);

        $validated = $request->validate([
            'category' => ['required', 'in:need,want'],
            'title' => ['required', 'string', 'min:2', 'max:120'],
            'amount' => ['required', 'integer', 'min:1', 'max:10000000'],
            'idempotency_key' => ['required', 'string', 'max:100'],
        ], [
            'title.required' => 'Nama pengeluaran wajib diisi.',
            'amount.min' => 'Nominal minimal VRp1.',
        ]);

        try {
            $expense = $action->execute(
                actor: $request->user(),
                player: $player,
                category: (string) $validated['category'],
                title: (string) $validated['title'],
                amount: (int) $validated['amount'],
                clientIdempotencyKey: (string) $validated['idempotency_key'],
                ipAddress: $request->ip(),
            );
        } catch (InsufficientBalanceException $e) {
            return back()->with('error', $e->getMessage());
        }

        $label = CurrencyHelper::formatVrp((int) $expense->amount);
        $catText = $expense->category === 'need' ? 'Kebutuhan' : 'Keinginan';

        return back()->with('success', "Pengeluaran {$catText} \"{$expense->title}\" sebesar {$label} tercatat.");
    }
}
