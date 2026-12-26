<?php

namespace App\Domain\Finance\Models;

use App\Domain\Family\Models\Family;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['family_id', 'owner_type', 'owner_id', 'account_code', 'account_name', 'account_type', 'normal_balance', 'status'])]
class FinancialAccount extends Model
{
    public const SYSTEM_TREASURY_CODE = 'SYSTEM_TREASURY';

    public const SYSTEM_INTEREST_EXPENSE_CODE = 'SYSTEM_INTEREST_EXPENSE';

    public function family(): BelongsTo
    {
        return $this->belongsTo(Family::class);
    }

    public function journalEntries(): HasMany
    {
        return $this->hasMany(JournalEntry::class);
    }

    public function wallet(): HasOne
    {
        return $this->hasOne(Wallet::class);
    }

    public function isCreditNormal(): bool
    {
        return $this->normal_balance === 'credit';
    }
}
