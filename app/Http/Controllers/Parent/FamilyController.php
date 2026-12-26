<?php

namespace App\Http\Controllers\Parent;

use App\Domain\Family\Actions\CreateFamilyAction;
use App\Domain\Family\Actions\UpdateFamilyAction;
use App\Domain\Family\Support\FamilyContext;
use App\Http\Controllers\Controller;
use App\Http\Requests\Family\StoreFamilyRequest;
use App\Http\Requests\Family\UpdateFamilyRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class FamilyController extends Controller
{
    public function __construct(
        private readonly FamilyContext $familyContext,
    ) {}

    public function onboarding(Request $request): Response|RedirectResponse
    {
        if ($this->familyContext->activeFamily($request->user()) !== null) {
            return redirect()->route('parent.dashboard');
        }

        return Inertia::render('Parent/OnboardingFamily', [
            'defaultTimezone' => config('finquest.operational_timezone', 'Asia/Jakarta'),
        ]);
    }

    public function store(StoreFamilyRequest $request, CreateFamilyAction $action): RedirectResponse
    {
        $family = $action->execute(
            parent: $request->user(),
            name: $request->validated('name'),
            timezone: $request->validated('timezone'),
            ipAddress: $request->ip(),
        );

        return redirect()
            ->route('parent.dashboard')
            ->with('success', "Family World \"{$family->name}\" berhasil dibuat. Kode Keluarga: {$family->family_code}");
    }

    public function edit(Request $request): Response|RedirectResponse
    {
        $family = $this->familyContext->activeFamily($request->user());
        if ($family === null) {
            return redirect()->route('parent.onboarding.family');
        }

        Gate::authorize('view', $family);

        return Inertia::render('Parent/FamilySettings', [
            'family' => [
                'id' => $family->id,
                'name' => $family->name,
                'slug' => $family->slug,
                'family_code' => $family->family_code,
                'timezone' => $family->timezone,
            ],
            'timezones' => ['Asia/Jakarta', 'Asia/Makassar', 'Asia/Jayapura'],
        ]);
    }

    public function update(UpdateFamilyRequest $request, UpdateFamilyAction $action): RedirectResponse
    {
        $family = $this->familyContext->activeFamily($request->user());
        if ($family === null) {
            return redirect()->route('parent.onboarding.family');
        }

        Gate::authorize('update', $family);

        $action->execute(
            actor: $request->user(),
            family: $family,
            name: $request->validated('name'),
            timezone: $request->validated('timezone'),
            ipAddress: $request->ip(),
        );

        return back()->with('success', 'Pengaturan Family World berhasil diperbarui.');
    }
}
