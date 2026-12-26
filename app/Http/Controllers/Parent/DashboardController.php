<?php

namespace App\Http\Controllers\Parent;

use App\Domain\Audit\Models\AuditLog;
use App\Domain\Family\Support\FamilyContext;
use App\Domain\Finance\Actions\ProvisionPlayerSavingsAction;
use App\Domain\Finance\Actions\ProvisionPlayerWalletAction;
use App\Domain\Player\Models\PlayerProfile;
use App\Http\Controllers\Controller;
use App\Support\CurrencyHelper;
use App\Support\TimeHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __construct(
        private readonly FamilyContext $familyContext,
        private readonly ProvisionPlayerWalletAction $provisionWallet,
        private readonly ProvisionPlayerSavingsAction $provisionSavings,
    ) {}

    public function __invoke(Request $request): Response|RedirectResponse
    {
        $family = $this->familyContext->activeFamily($request->user());

        if ($family === null) {
            return redirect()->route('parent.onboarding.family');
        }

        $players = PlayerProfile::query()
            ->with(['wallet', 'savingsAccount'])
            ->withSum(['deposits as active_deposits_total' => fn ($q) => $q->where('status', 'active')], 'principal_amount')
            ->forFamily($family->id)
            ->orderBy('display_name')
            ->get()
            ->map(function (PlayerProfile $p): array {
                $wallet = $p->wallet ?? $this->provisionWallet->execute($p);
                $savings = $p->savingsAccount ?? $this->provisionSavings->execute($p);
                $activeDeposits = (int) ($p->active_deposits_total ?? 0);

                return [
                    'id' => $p->id,
                    'display_name' => $p->display_name,
                    'login_username' => $p->login_username,
                    'avatar_key' => $p->avatar_key,
                    'total_xp' => $p->total_xp,
                    'current_level' => $p->current_level,
                    'status' => $p->status,
                    'wallet_balance' => (int) $wallet->cached_balance,
                    'wallet_balance_label' => CurrencyHelper::formatVrp((int) $wallet->cached_balance),
                    'savings_balance_label' => CurrencyHelper::formatVrp((int) $savings->cached_balance),
                    'deposits_balance_label' => CurrencyHelper::formatVrp($activeDeposits),
                ];
            });

        $actionLabels = [
            'family.created' => 'Family World dibuat',
            'family.updated' => 'Pengaturan keluarga diperbarui',
            'family.economy_settings_updated' => 'Pengaturan ekonomi keluarga diperbarui',
            'family_reward.created' => 'Hadiah kesepakatan baru dibuat',
            'family_reward.fulfilled' => 'Hadiah kesepakatan ditandai diberikan',
            'child.created' => 'Akun anak baru dibuat',
            'child.updated' => 'Data akun anak diperbarui',
            'child.status_changed' => 'Status akun anak diubah',
            'child.pin_reset' => 'PIN akun anak direset',
            'child.logged_in' => 'Anak masuk ke aplikasi',
            'player.profile_updated' => 'Anak memperbarui profil/avatar',
            'allowance.granted' => 'Uang saku manual dikirim',
            'allowance.scheduled_paid' => 'Uang saku terjadwal masuk',
            'allowance_schedule.created' => 'Jadwal uang saku dibuat',
            'allowance_schedule.updated' => 'Jadwal uang saku diubah',
            'transaction.reversed' => 'Transaksi dibalik (reversal)',
            'savings.deposited' => 'Anak menyetor ke tabungan',
            'savings.withdrawn' => 'Anak menarik dari tabungan',
            'deposit.opened' => 'Anak membuka deposito baru',
            'deposit.matured' => 'Deposito anak jatuh tempo',
            'quest.reward_claimed' => 'Anak mengklaim hadiah misi',
            'achievement.awarded' => 'Anak meraih badge baru',
            'user.logged_in' => 'Pengguna masuk',
            'user.logged_out' => 'Pengguna keluar',
            'xp.adjusted' => 'Penyesuaian XP oleh admin',
        ];

        $recentLogs = AuditLog::query()
            ->where('family_id', $family->id)
            ->latest('created_at')
            ->limit(8)
            ->get()
            ->map(fn (AuditLog $log) => [
                'id' => $log->id,
                'action' => $actionLabels[$log->action] ?? $log->action,
                'created_at_label' => TimeHelper::formatOperational($log->created_at, 'd M Y H:i', $family->timezone),
            ]);

        return Inertia::render('Parent/Dashboard', [
            'family' => [
                'id' => $family->id,
                'name' => $family->name,
                'family_code' => $family->family_code,
                'timezone' => $family->timezone,
            ],
            'stats' => [
                'total_children' => $players->count(),
                'active_children' => $players->where('status', 'active')->count(),
            ],
            'players' => $players,
            'recentActivities' => $recentLogs,
            'avatars' => config('finquest.avatars', []),
        ]);
    }
}
