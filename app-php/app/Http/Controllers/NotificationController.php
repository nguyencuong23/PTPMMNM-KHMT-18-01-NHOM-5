<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        $filter = $request->query('filter') === 'unread' ? 'unread' : 'all';

        $baseQuery = $user->userNotifications();
        $unreadCount = (clone $baseQuery)->whereNull('read_at')->count();
        $totalCount = (clone $baseQuery)->count();

        $notifications = (clone $baseQuery)
            ->when($filter === 'unread', fn ($query) => $query->whereNull('read_at'))
            ->with('order:id,order_code,status')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        if ($notifications->currentPage() > $notifications->lastPage() && $notifications->lastPage() >= 1) {
            $params = array_filter([
                'filter' => $filter === 'unread' ? 'unread' : null,
                'page' => $notifications->lastPage() > 1 ? $notifications->lastPage() : null,
            ], fn ($v): bool => $v !== null);

            return redirect()->route('notifications.index', $params);
        }

        return view('notifications', compact('notifications', 'filter', 'unreadCount', 'totalCount'));
    }

    public function markRead(Request $request, int $id): RedirectResponse|JsonResponse
    {
        $user = $request->user();
        $notification = $user->userNotifications()->findOrFail($id);

        if ($notification->read_at === null) {
            $notification->forceFill(['read_at' => now()])->save();
        }

        $safeUrl = $notification->safeActionUrl();
        if ($request->boolean('open') && $safeUrl !== null) {
            return redirect($safeUrl);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'unread_count' => $user->userNotifications()->whereNull('read_at')->count(),
            ]);
        }

        return back()->with('status', 'Đã đánh dấu thông báo là đã đọc.');
    }

    public function markAllRead(Request $request): RedirectResponse|JsonResponse
    {
        $user = $request->user();
        $user->userNotifications()->whereNull('read_at')->update(['read_at' => now()]);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'unread_count' => 0,
            ]);
        }

        return back()->with('status', 'Đã đánh dấu tất cả thông báo là đã đọc.');
    }
}
