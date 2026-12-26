<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Audit\Models\AuditLog;
use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Family\Models\Family;
use App\Domain\Identity\Enums\AccountStatus;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\TimeHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class UserFamilyController extends Controller
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    public function users(Request $request): Response
    {
        $search = trim((string) $request->query('q', ''));

        $users = User::query()
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('username', 'like', "%{$search}%");
                });
            })
            ->latest('id')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (User $u) => [
                'id' => $u->id,
                'name' => $u->name,
                'email' => $u->email,
                'username' => $u->username,
                'platform_role' => $u->platform_role->value,
                'status' => $u->status->value,
                'last_login_label' => TimeHelper::formatOperational($u->last_login_at),
                'created_at_label' => TimeHelper::formatOperational($u->created_at),
            ]);

        return Inertia::render('Admin/Users', [
            'users' => $users,
            'filters' => ['q' => $search],
        ]);
    }

    public function updateUserStatus(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
        }

        $validated = $request->validate([
            'status' => ['required', Rule::in(['active', 'inactive', 'suspended'])],
        ]);

        $before = $user->status->value;
        $user->update(['status' => AccountStatus::from($validated['status'])]);

        $this->auditLogger->log(
            action: 'admin.user_status_changed',
            actor: $request->user(),
            familyId: null,
            subject: $user,
            metadata: ['before' => $before, 'after' => $validated['status']],
            ipAddress: $request->ip(),
        );

        return back()->with('success', "Status akun {$user->name} diperbarui ke {$validated['status']}.");
    }

    public function families(): Response
    {
        $families = Family::query()
            ->with('creator:id,name,email')
            ->withCount(['members', 'players'])
            ->latest('id')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (Family $f) => [
                'id' => $f->id,
                'name' => $f->name,
                'family_code' => $f->family_code,
                'timezone' => $f->timezone,
                'status' => $f->status,
                'creator_name' => $f->creator?->name ?? '-',
                'members_count' => $f->members_count,
                'players_count' => $f->players_count,
                'created_at_label' => TimeHelper::formatOperational($f->created_at),
            ]);

        return Inertia::render('Admin/Families', [
            'families' => $families,
        ]);
    }

    public function updateFamilyStatus(Request $request, Family $family): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);

        $before = $family->status;
        $family->update(['status' => $validated['status']]);

        $this->auditLogger->log(
            action: 'admin.family_status_changed',
            actor: $request->user(),
            familyId: $family->id,
            subject: $family,
            metadata: ['before' => $before, 'after' => $validated['status']],
            ipAddress: $request->ip(),
        );

        return back()->with('success', "Status keluarga {$family->name} diperbarui ke {$validated['status']}.");
    }

    public function auditLogs(Request $request): Response
    {
        $actionFilter = trim((string) $request->query('action', ''));
        $familyFilter = trim((string) $request->query('family_id', ''));

        $logs = AuditLog::query()
            ->with('actor:id,name')
            ->when($actionFilter !== '', fn ($q) => $q->where('action', 'like', "%{$actionFilter}%"))
            ->when($familyFilter !== '' && ctype_digit($familyFilter), fn ($q) => $q->where('family_id', (int) $familyFilter))
            ->latest('created_at')
            ->latest('id')
            ->paginate(30)
            ->withQueryString()
            ->through(fn (AuditLog $log) => [
                'id' => $log->id,
                'action' => $log->action,
                'actor_name' => $log->actor?->name ?? 'Sistem',
                'family_id' => $log->family_id,
                'subject_type' => $log->subject_type ? class_basename($log->subject_type) : '-',
                'subject_id' => $log->subject_id,
                'metadata' => $log->metadata ? json_encode($log->metadata, JSON_UNESCAPED_UNICODE) : '-',
                'ip_address' => $log->ip_address ?? '-',
                'created_at_label' => TimeHelper::formatOperational($log->created_at),
            ]);

        return Inertia::render('Admin/AuditLogs', [
            'logs' => $logs,
            'filters' => [
                'action' => $actionFilter,
                'family_id' => $familyFilter,
            ],
        ]);
    }
}
