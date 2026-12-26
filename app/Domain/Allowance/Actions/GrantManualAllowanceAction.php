<?php

namespace App\Domain\Allowance\Actions;

use App\Domain\Allowance\Models\AllowancePayment;
use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Finance\Actions\EnsureFamilyEconomicSettingsAction;
use App\Domain\Finance\Actions\ProvisionPlayerWalletAction;
use App\Domain\Finance\Actions\ProvisionSystemAccountsAction;
use App\Domain\Finance\Data\JournalLine;
use App\Domain\Finance\Data\LedgerPostResult;
use App\Domain\Finance\Services\LedgerService;
use App\Domain\Notification\Models\AppNotification;
use App\Domain\Player\Models\PlayerProfile;
use App\Models\User;
use App\Support\CurrencyHelper;
use App\Support\TimeHelper;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class GrantManualAllowanceAction
{
    public function __construct(
        private readonly LedgerService $ledgerService,
        private readonly ProvisionSystemAccountsAction $systemAccounts,
        private readonly ProvisionPlayerWalletAction $provisionWallet,
        private readonly EnsureFamilyEconomicSettingsAction $familySettings,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function execute(
        User $parent,
        PlayerProfile $player,
        int $amount,
        string $description,
        string $clientIdempotencyKey,
        ?string $ipAddress = null,
    ): LedgerPostResult {
        if ($amount <= 0) {
            throw ValidationException::withMessages([
                'amount' => 'Nominal uang saku harus lebih dari 0 VRp.',
            ]);
        }

        $player->loadMissing('family');
        $settings = $this->familySettings->execute($player->family);

        if ($amount > $settings->max_manual_allowance) {
            $maxLabel = CurrencyHelper::formatVrp($settings->max_manual_allowance);
            throw ValidationException::withMessages([
                'amount' => "Nominal melebihi batas uang saku manual keluarga ({$maxLabel}).",
            ]);
        }

        $cleanKey = trim($clientIdempotencyKey);
        if ($cleanKey === '') {
            throw ValidationException::withMessages([
                'idempotency_key' => 'Kunci idempotency tidak valid. Muat ulang halaman dan coba lagi.',
            ]);
        }

        $idempotencyKey = "allowance:manual:{$player->family_id}:{$cleanKey}";

        return DB::transaction(function () use ($parent, $player, $amount, $description, $idempotencyKey, $ipAddress): LedgerPostResult {
            $treasury = $this->systemAccounts->treasury();
            $wallet = $this->provisionWallet->execute($player);

            $safeDescription = trim($description) !== ''
                ? Str::limit(trim($description), 200, '')
                : "Uang saku manual untuk {$player->display_name}";

            $result = $this->ledgerService->post(
                familyId: $player->family_id,
                transactionType: 'allowance_manual',
                description: $safeDescription,
                idempotencyKey: $idempotencyKey,
                lines: [
                    new JournalLine($treasury->id, 'debit', $amount),
                    new JournalLine($wallet->financial_account_id, 'credit', $amount),
                ],
                createdBy: $parent->id,
                sourceType: PlayerProfile::class,
                sourceId: $player->id,
            );

            if (! $result->wasDuplicate) {
                AllowancePayment::query()->create([
                    'family_id' => $player->family_id,
                    'allowance_schedule_id' => null,
                    'player_id' => $player->id,
                    'financial_transaction_id' => $result->transaction->id,
                    'scheduled_for' => null,
                    'amount' => $amount,
                    'status' => 'paid',
                    'created_at' => TimeHelper::nowUtc(),
                ]);

                $amountLabel = CurrencyHelper::formatVrp($amount);
                AppNotification::query()->create([
                    'family_id' => $player->family_id,
                    'user_id' => $player->user_id,
                    'type' => 'allowance_received',
                    'title' => 'Uang Saku Masuk',
                    'body' => "Kamu menerima uang saku sebesar {$amountLabel}. {$safeDescription}",
                    'data' => [
                        'transaction_id' => $result->transaction->id,
                        'amount' => $amount,
                    ],
                ]);

                $this->auditLogger->log(
                    action: 'allowance.granted',
                    actor: $parent,
                    familyId: $player->family_id,
                    subject: $result->transaction,
                    metadata: [
                        'player_id' => $player->id,
                        'amount' => $amount,
                        'transaction_number' => $result->transaction->transaction_number,
                    ],
                    ipAddress: $ipAddress,
                );
            }

            return $result;
        });
    }
}
