<?php

namespace App\Http\Controllers\Child;

use App\Domain\Family\Support\FamilyContext;
use App\Domain\Finance\Actions\ProvisionPlayerWalletAction;
use App\Domain\Finance\Models\JournalEntry;
use App\Http\Controllers\Controller;
use App\Support\CurrencyHelper;
use App\Support\TimeHelper;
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
        $wallet = $this->provisionWallet->execute($player);

        $entries = JournalEntry::query()
            ->with('transaction')
            ->where('financial_account_id', $wallet->financial_account_id)
            ->whereHas('transaction', fn ($q) => $q->where('family_id', $player->family_id))
            ->latest('created_at')
            ->latest('id')
            ->paginate(15)
            ->withQueryString()
            ->through(function (JournalEntry $entry) use ($family): array {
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
                    'occurred_at_label' => TimeHelper::formatOperational($tx->occurred_at, 'd M Y H:i', $family?->timezone),
                ];
            });

        return Inertia::render('Child/FinBank/Wallet', [
            'player' => [
                'display_name' => $player->display_name,
                'avatar_key' => $player->avatar_key,
            ],
            'wallet' => [
                'balance' => (int) $wallet->cached_balance,
                'balance_label' => CurrencyHelper::formatVrp((int) $wallet->cached_balance),
            ],
            'entries' => $entries,
            'avatars' => config('finquest.avatars', []),
        ]);
    }
}
