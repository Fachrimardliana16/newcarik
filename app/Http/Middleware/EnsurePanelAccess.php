<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Membatasi panel berdasarkan peran.
 *
 * Aturannya sama seperti Filament dulu (kolom panel_access pada role), hanya
 * tidak lagi bergantung pada kelas Panel.
 */
class EnsurePanelAccess
{
    public function handle(Request $request, Closure $next, string $panel): Response
    {
        $user = $request->user();

        if ($user === null) {
            abort(401);
        }

        if (! $user->canAccessPanel($panel)) {
            abort(403, 'Anda tidak memiliki akses ke panel ini.');
        }

        $request->attributes->set('carik.panel', $panel);

        return $next($request);
    }
}
