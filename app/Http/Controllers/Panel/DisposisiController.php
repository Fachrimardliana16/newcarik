<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\Disposisi;
use App\Support\DocumentVisibility;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DisposisiController extends Controller
{
    public function baca(Request $request, Disposisi $record): RedirectResponse
    {
        $this->authorize('update', $record);

        $user = $request->user();

        abort_unless(
            (int) $record->kepada_user_id === $user->id || DocumentVisibility::seesEverything($user),
            403,
            'Hanya penerima disposisi yang dapat mengonfirmasi baca.'
        );

        $record->update([
            'status' => $record->status === 'Pending' ? 'Diterima' : $record->status,
            'dibaca_pada' => $record->dibaca_pada ?? now(),
        ]);

        return back()->with('status', 'Disposisi ditandai sudah dibaca.');
    }

    public function selesai(Request $request, Disposisi $record): RedirectResponse
    {
        $this->authorize('update', $record);

        $user = $request->user();

        abort_unless(
            (int) $record->kepada_user_id === $user->id || DocumentVisibility::seesEverything($user),
            403,
            'Hanya penerima disposisi yang dapat menandai selesai.'
        );

        $data = $request->validate([
            'catatan_penyelesaian' => ['nullable', 'string', 'max:2000'],
        ]);

        $record->update([
            'status' => 'Selesai',
            'dibaca_pada' => $record->dibaca_pada ?? now(),
            'selesai_pada' => $record->selesai_pada ?? now(),
            'catatan_penyelesaian' => $data['catatan_penyelesaian'] ?? $record->catatan_penyelesaian,
        ]);

        return back()->with('status', 'Disposisi selesai ditindaklanjuti.');
    }
}
