<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\View\View;

/**
 * Lonceng notifikasi tanpa Filament.
 *
 * Data sudah tersimpan lewat App\Notifications\CarikNotification; controller ini
 * hanya membaca, menandai terbaca, dan menyajikan dropdown-nya.
 */
class NotificationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'unread' => $user->unreadNotifications()->count(),
            'items' => $user->notifications()->limit(10)->get()->map(fn (DatabaseNotification $n) => [
                'id' => $n->id,
                'title' => $n->data['title'] ?? '(tanpa judul)',
                'body' => $n->data['body'] ?? null,
                'url' => $n->data['url'] ?? null,
                'color' => $n->data['color'] ?? 'primary',
                'read' => $n->read_at !== null,
                'at' => $n->created_at?->diffForHumans(),
            ]),
        ]);
    }

    public function read(Request $request, string $id): JsonResponse
    {
        $notification = $request->user()->notifications()->whereKey($id)->firstOrFail();
        $notification->markAsRead();

        return response()->json(['ok' => true]);
    }

    public function readAll(Request $request): JsonResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return response()->json(['ok' => true]);
    }

    /**
     * Halaman penuh — dipakai bila dropdown tidak cukup di layar kecil.
     */
    public function page(Request $request): View
    {
        return view('panel.notifikasi', [
            'panel' => $request->attributes->get('carik.panel', 'app'),
            'items' => $request->user()->notifications()->paginate(20),
        ]);
    }
}
