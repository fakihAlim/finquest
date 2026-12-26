<?php

namespace App\Http\Controllers\Auth;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Identity\Enums\AccountStatus;
use App\Domain\Identity\Enums\PlatformRole;
use App\Domain\Identity\Models\UserConsent;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterParentRequest;
use App\Models\User;
use App\Support\TimeHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class RegisteredParentController extends Controller
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    public function create(): Response
    {
        return Inertia::render('Auth/Register');
    }

    public function store(RegisterParentRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $user = DB::transaction(function () use ($validated, $request): User {
            $user = User::query()->create([
                'name' => trim($validated['name']),
                'email' => Str::lower(trim($validated['email'])),
                'password' => $validated['password'],
                'platform_role' => PlatformRole::User,
                'status' => AccountStatus::Active,
                'email_verified_at' => TimeHelper::nowUtc(),
            ]);

            UserConsent::query()->create([
                'family_id' => null,
                'parent_user_id' => $user->id,
                'child_user_id' => null,
                'consent_type' => 'privacy_policy',
                'policy_version' => (string) config('finquest.privacy_policy_version', '1.0'),
                'accepted_at' => TimeHelper::nowUtc(),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent() ? Str::limit($request->userAgent(), 255, '') : null,
            ]);

            $this->auditLogger->log(
                action: 'parent.registered',
                actor: $user,
                familyId: null,
                subject: $user,
                metadata: ['email' => $user->email],
                ipAddress: $request->ip(),
            );

            return $user;
        });

        Auth::login($user);

        return redirect()->route('parent.onboarding.family');
    }
}
