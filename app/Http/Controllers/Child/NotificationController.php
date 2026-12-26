<?php

namespace App\Http\Controllers\Child;

use App\Domain\Family\Support\FamilyContext;
use App\Domain\Notification\Models\AppNotification;
use App\Http\Controllers\Controller;
use App\Support\TimeHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class NotificationController extends Controller
{
    public function __construct(
        private readonly FamilyContext $familyContext,
    ) {}

    public function index(Request $request): Response
    {
        $player = $this->familyContext->activePlayerProfile($request->user());
        abort_if($player === null, 403, 'Profil pemain tidak ditemukan.');

        $family = $this->familyContext->activeFamily($request->user());

        $notifications = AppNotification::query()
            ->where('user_id', $request->user()->id)
            ->where('family_id', $player->family_id)
            ->latest('created_at')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (AppNotification $n) => [
                'id' => $n->id,
                'type' => $n->type,
                'title' => $n->title,
                'body' => $n->body,
                'is_read' => $n->read_at !== null,
                'created_at_label' => TimeHelper::formatOperational($n->created_at, 'd M Y H:i', $family?->timezone),
            ]);

        return Inertia::render('Child/Notifications/Index', [
            'notifications' => $notifications,
        ]);
    }

    public function markRead(Request $request, AppNotification $notification): RedirectResponse
    {
        $player = $this->familyContext->activePlayerProfile($request->user());
        abort_if(
            $player === null
            || $notification->user_id !== $request->user()->id
            || $notification->family_id !== $player->family_id,
            403,
        );

        if ($notification->read_at === null) {
            $notification->update(['read_at' => TimeHelper::nowUtc()]);
        }

        return back();
    }

    public function markAllRead(Request $request): RedirectResponse
    {
        $player = $this->familyContext->activePlayerProfile($request->user());
        abort_if($player === null, 403);

        AppNotification::query()
            ->where('user_id', $request->user()->id)
            ->where('family_id', $player->family_id)
            ->whereNull('read_at')
            ->update(['read_at' => TimeHelper::nowUtc()]);

        return back()->with('success', 'Semua notifikasi ditandai sudah dibaca.');
    }
}
