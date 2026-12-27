<?php

namespace App\Domain\Finance\Actions;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Finance\Data\JournalLine;
use App\Domain\Finance\Models\Deposit;
use App\Domain\Finance\Models\FinancialAccount;
use App\Domain\Finance\Models\FinancialProduct;
use App\Domain\Finance\Models\FinancialTransaction;
use App\Domain\Finance\Services\InterestCalculatorService;
use App\Domain\Finance\Services\LedgerService;
use App\Domain\Gamification\Services\AchievementService;
use App\Domain\Gamification\Services\XpService;
use App\Domain\Player\Models\PlayerProfile;
use App\Domain\Quest\Services\QuestService;
use App\Models\User;
use App\Support\CurrencyHelper;
use App\Support\TimeHelper;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OpenDepositAction
{
    public const OPEN_DEPOSIT_XP_BONUS = 40;

    public function __construct(
        private readonly ProvisionPlayerWalletAction $provisionWallet,
        private readonly EnsureFamilyEconomicSettingsAction $familySettings,
        private readonly InterestCalculatorService $calculator,
        private readonly LedgerService $ledgerService,
        private readonly AuditLogger $auditLogger,
        private readonly QuestService $questService,
        private readonly AchievementService $achievementService,
        private readonly XpService $xpService,
    ) {}

    public function execute(
        User $actor,
        PlayerProfile $player,
        int $tenorDays,
        int $amount,
        string $clientIdempotencyKey,
        ?CarbonInterface $openedAt = null,
        ?string $ipAddress = null,
    ): Deposit {
        $player->loadMissing('family');
        $settings = $this->familySettings->execute($player->family);

        if (! $settings->allow_child_deposits) {
            throw ValidationException::withMessages([
                'amount' => 'Pembukaan deposito saat ini dinonaktifkan oleh orang tua.',
            ]);
        }

        $product = FinancialProduct::query()
            ->where('product_type', 'deposit')
            ->where('tenor_days', $tenorDays)
            ->where('is_active', true)
            ->availableForFamily($player->family_id)
            // Prioritaskan skema custom keluarga jika tenor sama dengan produk global.
            ->orderByRaw('family_id IS NULL ASC')
            ->first();

        if ($product === null) {
            throw ValidationException::withMessages([
                'tenor_days' => 'Tenor deposito yang dipilih tidak tersedia.',
            ]);
        }

        if ($amount < (int) $product->min_amount) {
            $minLabel = CurrencyHelper::formatVrp((int) $product->min_amount);
            throw ValidationException::withMessages([
                'amount' => "Minimal pembukaan {$product->name} adalah {$minLabel}.",
            ]);
        }

        if ($product->max_amount !== null && $amount > (int) $product->max_amount) {
            $maxLabel = CurrencyHelper::formatVrp((int) $product->max_amount);
            throw ValidationException::withMessages([
                'amount' => "Maksimal pembukaan {$product->name} adalah {$maxLabel}.",
            ]);
        }

        $cleanKey = trim($clientIdempotencyKey);
        if ($cleanKey === '') {
            throw ValidationException::withMessages([
                'idempotency_key' => 'Token transaksi tidak valid.',
            ]);
        }

        $idempotencyKey = "deposit:open:{$player->id}:{$cleanKey}";
        $openedUtc = $openedAt
            ? CarbonImmutable::instance($openedAt)->setTimezone('UTC')
            : TimeHelper::nowUtc();

        $wasCreated = false;

        $deposit = DB::transaction(function () use ($actor, $player, $product, $amount, $idempotencyKey, $openedUtc, $ipAddress, &$wasCreated): Deposit {
            $existingTx = FinancialTransaction::query()
                ->where('idempotency_key', $idempotencyKey)
                ->first();

            if ($existingTx !== null && $existingTx->source_type === Deposit::class && $existingTx->source_id !== null) {
                return Deposit::query()->findOrFail($existingTx->source_id);
            }

            $wallet = $this->provisionWallet->execute($player);
            $annualRate = (string) $product->annual_interest_rate;
            $tenor = (int) $product->tenor_days;
            $maturityUtc = $openedUtc->addDays($tenor);

            $projectedInterest = $this->calculator->calculateDepositInterestHalfUp(
                principal: $amount,
                annualRateDecimal: $annualRate,
                tenorDays: $tenor,
            );

            $accountCode = "DEPOSIT_LIABILITY:{$player->id}:".Str::upper(Str::random(10));
            $depositAccount = FinancialAccount::query()->create([
                'family_id' => $player->family_id,
                'owner_type' => 'player',
                'owner_id' => $player->id,
                'account_code' => $accountCode,
                'account_name' => "Deposito {$tenor} Hari ({$player->display_name})",
                'account_type' => 'liability',
                'normal_balance' => 'credit',
                'status' => 'active',
            ]);

            $deposit = Deposit::query()->create([
                'family_id' => $player->family_id,
                'player_id' => $player->id,
                'financial_account_id' => $depositAccount->id,
                'financial_product_id' => $product->id,
                'principal_amount' => $amount,
                'annual_interest_rate' => $annualRate,
                'tenor_days' => $tenor,
                'opened_at' => $openedUtc,
                'maturity_at' => $maturityUtc,
                'projected_interest' => $projectedInterest,
                'actual_interest' => null,
                'status' => 'active',
                'matured_at' => null,
            ]);

            $this->ledgerService->post(
                familyId: $player->family_id,
                transactionType: 'deposit_open',
                description: "Buka Deposito {$tenor} hari (bunga snapshot ".rtrim(rtrim(bcmul($annualRate, '100', 4), '0'), '.').'% p.a.)',
                idempotencyKey: $idempotencyKey,
                lines: [
                    new JournalLine($wallet->financial_account_id, 'debit', $amount),
                    new JournalLine($depositAccount->id, 'credit', $amount),
                ],
                createdBy: $actor->id,
                sourceType: Deposit::class,
                sourceId: $deposit->id,
                occurredAt: $openedUtc,
            );

            $this->auditLogger->log(
                action: 'deposit.opened',
                actor: $actor,
                familyId: $player->family_id,
                subject: $deposit,
                metadata: [
                    'player_id' => $player->id,
                    'principal_amount' => $amount,
                    'tenor_days' => $tenor,
                    'annual_interest_rate' => $annualRate,
                    'projected_interest' => $projectedInterest,
                ],
                ipAddress: $ipAddress,
            );

            $wasCreated = true;

            return $deposit;
        }, 3);

        if ($wasCreated) {
            $this->xpService->award(
                player: $player,
                amount: self::OPEN_DEPOSIT_XP_BONUS,
                sourceType: Deposit::class,
                sourceId: $deposit->id,
                reason: "Bonus membuka Deposito {$deposit->tenor_days} hari",
                idempotencyKey: "xp:deposit_open:{$deposit->id}",
            );
            $this->questService->recordProgress($player, 'open_deposit');
            $this->achievementService->evaluateForPlayer($player);
        }

        return $deposit;
    }
}
