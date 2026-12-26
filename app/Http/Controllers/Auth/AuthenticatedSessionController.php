<?php

namespace App\Http\Controllers\Auth;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Family\Models\Family;
use App\Domain\Family\Models\FamilyMember;
use App\Domain\Family\Support\FamilyContext;
use App\Domain\Player\Models\PlayerProfile;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginChildRequest;
use App\Http\Requests\Auth\LoginParentRequest;
use App\Support\TimeHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class AuthenticatedSessionController extends Controller
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
        private readonly FamilyContext $familyContext,
    ) {}

    public function createParent(): Response
    {
        return Inertia::render('Auth/Login');
    }

    public function storeParent(LoginParentRequest $request): RedirectResponse
    {
        $credentials = [
            'email' => Str::lower(trim($request->validated('email'))),
            'password' => $request->validated('password'),
            'status' => 'active',
        ];

        if (! Auth::attempt($credentials, (bool) $request->validated('remember'))) {
            throw ValidationException::withMessages([
                'email' => 'Email atau kata sandi tidak sesuai, atau akun tidak aktif.',
            ]);
        }

        $request->session()->regenerate();
        $user = $request->user();

        if ($this->familyContext->isChild($user)) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            throw ValidationException::withMessages([
                'email' => 'Akun anak harus masuk melalui halaman Login Anak.',
            ]);
        }

        $user->forceFill(['last_login_at' => TimeHelper::nowUtc()])->save();

        $this->auditLogger->log(
            action: 'user.logged_in',
            actor: $user,
            familyId: $this->familyContext->activeFamilyId($user),
            subject: $user,
            ipAddress: $request->ip(),
        );

        if ($user->isPlatformAdmin()) {
            return redirect()->intended(route('admin.dashboard'));
        }

        if ($this->familyContext->activeFamily($user) === null) {
            return redirect()->route('parent.onboarding.family');
        }

        return redirect()->intended(route('parent.dashboard'));
    }

    public function createChild(): Response
    {
        return Inertia::render('Auth/ChildLogin');
    }

    public function storeChild(LoginChildRequest $request): RedirectResponse
    {
        $rawCode = trim((string) ($request->validated('family_code') ?? ''));
        $username = Str::lower(trim($request->validated('username')));
        $pin = $request->validated('pin');

        if ($rawCode !== '') {
            $code = Str::upper($rawCode);
            $family = Family::query()
                ->where('family_code', $code)
                ->where('status', 'active')
                ->first();

            if ($family === null) {
                throw ValidationException::withMessages([
                    'family_code' => 'Kode keluarga, username, atau PIN tidak valid.',
                ]);
            }

            $player = PlayerProfile::query()
                ->with('user')
                ->where('family_id', $family->id)
                ->where('login_username', $username)
                ->where('status', 'active')
                ->first();
            $errorField = 'family_code';
        } else {
            $candidates = PlayerProfile::query()
                ->with(['user', 'family'])
                ->where('login_username', $username)
                ->where('status', 'active')
                ->whereHas('family', fn ($q) => $q->where('status', 'active'))
                ->get();

            if ($candidates->count() > 1) {
                throw ValidationException::withMessages([
                    'username' => 'Username ini terdaftar di lebih dari satu keluarga. Hubungi orang tua Anda.',
                ]);
            }

            $player = $candidates->first();
            $family = $player?->family;
            $errorField = 'username';
        }

        if ($player === null || $family === null || $player->user === null || ! $player->user->isActive()) {
            throw ValidationException::withMessages([
                $errorField => 'Username atau PIN tidak sesuai.',
            ]);
        }

        $isActiveChildMember = FamilyMember::query()
            ->where('family_id', $family->id)
            ->where('user_id', $player->user_id)
            ->where('role', 'child')
            ->where('status', 'active')
            ->exists();

        if (! $isActiveChildMember || ! Hash::check($pin, $player->user->password)) {
            throw ValidationException::withMessages([
                $errorField => 'Username atau PIN tidak sesuai.',
            ]);
        }

        Auth::login($player->user, false);
        $request->session()->regenerate();
        $player->user->forceFill(['last_login_at' => TimeHelper::nowUtc()])->save();

        $this->auditLogger->log(
            action: 'child.logged_in',
            actor: $player->user,
            familyId: $family->id,
            subject: $player,
            ipAddress: $request->ip(),
        );

        return redirect()->intended(route('play.world'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        $user = $request->user();
        if ($user !== null) {
            $this->auditLogger->log(
                action: 'user.logged_out',
                actor: $user,
                familyId: $this->familyContext->activeFamilyId($user),
                subject: $user,
                ipAddress: $request->ip(),
            );
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
