<?php

namespace App\Domain\Player\Models;

use App\Domain\Family\Models\Family;
use App\Domain\Finance\Models\Deposit;
use App\Domain\Finance\Models\SavingsAccount;
use App\Domain\Finance\Models\Wallet;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['family_id', 'user_id', 'login_username', 'display_name', 'avatar_key', 'equipped_frame_key', 'equipped_theme_key', 'date_of_birth', 'total_xp', 'current_level', 'status'])]
class PlayerProfile extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'total_xp' => 'integer',
            'current_level' => 'integer',
        ];
    }

    public function family(): BelongsTo
    {
        return $this->belongsTo(Family::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function wallet(): HasOne
    {
        return $this->hasOne(Wallet::class, 'player_id');
    }

    public function savingsAccount(): HasOne
    {
        return $this->hasOne(SavingsAccount::class, 'player_id');
    }

    public function deposits(): HasMany
    {
        return $this->hasMany(Deposit::class, 'player_id');
    }

    public function scopeForFamily(Builder $query, int $familyId): Builder
    {
        return $query->where('family_id', $familyId);
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }
}
