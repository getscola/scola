<?php

namespace App\Http\Controllers\Notifications;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Inertia\Inertia;
use Inertia\Response;

class NotificationController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $unreadOnly = $request->boolean('unread');

        $query = $user->notifications()->latest();

        if ($unreadOnly) {
            $query->whereNull('read_at');
        }

        $notifications = $query
            ->paginate(20)
            ->withQueryString()
            ->through(function (DatabaseNotification $notification): array {
                /** @var array<string, mixed> $data */
                $data = is_array($notification->data) ? $notification->data : [];

                return [
                    'id' => $notification->id,
                    'type' => (string) ($data['event_type'] ?? $notification->type),
                    'message' => (string) ($data['message'] ?? ''),
                    'target_url' => (string) ($data['target_url'] ?? ''),
                    'read_at' => $notification->read_at?->toJSON(),
                    'created_at' => $notification->created_at?->toJSON(),
                ];
            });

        return Inertia::render('notifications/index', [
            'notifications' => $notifications,
            'filters' => [
                'unread' => $unreadOnly,
            ],
        ]);
    }

    public function markRead(Request $request, string $notification): RedirectResponse
    {
        $record = $request->user()
            ->notifications()
            ->whereKey($notification)
            ->firstOrFail();

        $record->markAsRead();

        return back();
    }

    public function markAllRead(Request $request): RedirectResponse
    {
        $request->user()
            ->unreadNotifications()
            ->update(['read_at' => now()]);

        return back();
    }
}
