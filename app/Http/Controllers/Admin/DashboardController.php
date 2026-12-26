<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Audit\Models\AuditLog;
use App\Domain\Family\Models\Family;
use App\Domain\Player\Models\PlayerProfile;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\TimeHelper;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(): Response
    {
        $recentLogs = AuditLog::query()
            ->with('actor:id,name')
            ->latest('created_at')
            ->limit(15)
            ->get()
            ->map(fn (AuditLog $log) => [
                'id' => $log->id,
                'action' => $log->action,
                'actor_name' => $log->actor?->name ?? 'Sistem',
                'family_id' => $log->family_id,
                'created_at_label' => TimeHelper::formatOperational($log->created_at),
            ]);

        return Inertia::render('Admin/Dashboard', [
            'stats' => [
                'total_users' => User::query()->count(),
                'total_families' => Family::query()->count(),
                'total_players' => PlayerProfile::query()->count(),
                'total_audit_logs' => AuditLog::query()->count(),
            ],
            'recentLogs' => $recentLogs,
        ]);
    }
}
