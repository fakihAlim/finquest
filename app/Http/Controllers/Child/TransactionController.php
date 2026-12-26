<?php

namespace App\Http\Controllers\Child;

use App\Domain\Family\Support\FamilyContext;
use App\Domain\Finance\Models\FinancialAccount;
use App\Domain\Finance\Models\FinancialTransaction;
use App\Http\Controllers\Controller;
use App\Support\CurrencyHelper;
use App\Support\TimeHelper;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TransactionController extends Controller
{
    public function __construct(
        private readonly FamilyContext $familyContext,
    ) {}

    public function index(Request $request): Response
    {
        $player = $this->familyContext->activePlayerProfile($request->user());
        abort_if($player === null, 403, 'Profil pemain tidak ditemukan.');

        $family = $this->familyContext->activeFamily($request->user());

        $accountIds = FinancialAccount::query()
            ->where('family_id', $player->family_id)
            ->where('owner_type', 'player')
            ->where('owner_id', $player->id)
            ->pluck('id');

        $transactions = FinancialTransaction::query()
            ->with(['entries.account'])
            ->where('family_id', $player->family_id)
            ->whereHas('entries', fn ($q) => $q->whereIn('financial_account_id', $accountIds))
            ->latest('occurred_at')
            ->latest('id')
            ->paginate(15)
            ->withQueryString()
            ->through(function (FinancialTransaction $tx) use ($family): array {
                $amount = (int) $tx->entries->where('entry_type', 'credit')->sum('amount');

                return [
                    'id' => $tx->id,
                    'transaction_number' => $tx->transaction_number,
                    'transaction_type' => $tx->transaction_type,
                    'description' => $tx->description,
                    'amount_label' => CurrencyHelper::formatVrp($amount),
                    'status' => $tx->status,
                    'occurred_at_label' => TimeHelper::formatOperational($tx->occurred_at, 'd M Y H:i', $family?->timezone),
                ];
            });

        return Inertia::render('Child/FinBank/Transactions', [
            'transactions' => $transactions,
        ]);
    }
}
