<?php

namespace App\Http\Middleware;

use App\Domain\Family\Support\FamilyContext;
use App\Domain\Notification\Models\AppNotification;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function __construct(
        private readonly FamilyContext $familyContext,
    ) {}

    public function version(Request $request): ?string
    {
        $manifest = public_path('build/manifest.json');

        if (is_file($manifest)) {
            $manifestHash = hash_file('xxh128', $manifest);
            $assetUrl = (string) config('app.asset_url', '');

            if ($manifestHash !== false) {
                return $assetUrl !== ''
                    ? hash('xxh128', $assetUrl.'|'.$manifestHash)
                    : $manifestHash;
            }
        }

        return parent::version($request);
    }

    /**
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();
        $membership = $user ? $this->familyContext->activeMembership($user) : null;
        $player = $user ? $this->familyContext->activePlayerProfile($user) : null;

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'platform_role' => $user->platform_role->value,
                    'family_role' => $membership?->role?->value,
                    'email_verified' => $user->email_verified_at !== null,
                ] : null,
                'family' => $membership?->family ? [
                    'id' => $membership->family->id,
                    'name' => $membership->family->name,
                    'family_code' => $membership->family->family_code,
                    'timezone' => $membership->family->timezone,
                ] : null,
                'player' => $player ? [
                    'id' => $player->id,
                    'display_name' => $player->display_name,
                    'login_username' => $player->login_username,
                    'avatar_key' => $player->avatar_key,
                    'total_xp' => $player->total_xp,
                    'current_level' => $player->current_level,
                ] : null,
            ],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
                'status' => fn () => $request->session()->get('status'),
            ],
            'appMeta' => [
                'name' => config('app.name', 'FinQuest Kids'),
                'currency' => config('finquest.currency_code', 'VRp'),
                'timezone' => config('finquest.operational_timezone', 'Asia/Jakarta'),
            ],
            'unreadNotificationsCount' => fn () => ($user && $membership?->family)
                ? AppNotification::query()
                    ->where('user_id', $user->id)
                    ->where('family_id', $membership->family->id)
                    ->whereNull('read_at')
                    ->count()
                : 0,
        ];
    }
}
