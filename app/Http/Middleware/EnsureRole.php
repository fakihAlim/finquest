<?php

namespace App\Http\Middleware;

use App\Domain\Family\Support\FamilyContext;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    public function __construct(
        private readonly FamilyContext $familyContext,
    ) {}

    public function handle(Request $request, Closure $next, string $role): Response
    {
        $user = $request->user();

        if ($user === null || ! $user->isActive()) {
            abort(403, 'Akses tidak diizinkan.');
        }

        $allowed = match ($role) {
            'admin' => $user->isPlatformAdmin(),
            'parent' => $this->isAllowedParent($user),
            'child' => ! $user->isPlatformAdmin() && $this->familyContext->isChild($user),
            default => false,
        };

        if (! $allowed) {
            abort(403, 'Anda tidak memiliki izin untuk mengakses halaman ini.');
        }

        return $next($request);
    }

    private function isAllowedParent(User $user): bool
    {
        if ($user->isPlatformAdmin()) {
            return false;
        }

        // Parent baru yang belum punya Family World boleh mengakses onboarding.
        $hasAnyMembership = $user->familyMemberships()->where('status', 'active')->exists();
        if (! $hasAnyMembership) {
            return true;
        }

        return $this->familyContext->isParent($user);
    }
}
