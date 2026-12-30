<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\SuratKeluar;
use App\Models\SuratMasuk;
use App\Support\ApprovalChain;
use App\Support\DocumentVisibility;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * "Menunggu ACC Saya".
 *
 * Mengumpulkan naskah yang tahapnya sedang berada di meja pengguna:
 * - surat masuk yang tujuannya dia dan tahapnya bukan tahap awal/akhir
 * - surat keluar yang dia tujukan atau dia sebagai penandatangan (termasuk Plh)
 *
 * Aturan tahap tetap dari ApprovalChain; halaman ini hanya menyaring.
 */
class ApprovalInboxController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $masuk = SuratMasuk::query()
            ->with(['statusSurat', 'creator'])
            ->tap(fn ($q) => DocumentVisibility::scope($q, $user))
            ->where('tujuan_user_id', $user->id)
            ->whereHas('statusSurat', fn ($q) => $q->whereNotIn('nama', ['Draft', 'Archived']))
            ->latest()
            ->limit(200)
            ->get()
            ->filter(fn (SuratMasuk $s) => ApprovalChain::canAdvance($s, $user))
            ->values();

        $keluar = SuratKeluar::query()
            ->with(['statusSurat', 'creator', 'penandatangan'])
            ->tap(fn ($q) => DocumentVisibility::scope($q, $user))
            ->where(function ($q) use ($user) {
                $q->where('penandatangan_id', $user->id)
                    ->orWhere('created_by', $user->id);
            })
            ->whereNotNull('penandatangan_id')
            ->whereNull('signed_at')
            ->latest()
            ->limit(200)
            ->get()
            ->filter(fn (SuratKeluar $s) => $s->status !== 'Selesai')
            ->values();

        return view('panel.acc-saya', [
            'panel' => $request->attributes->get('carik.panel', 'app'),
            'masuk' => $masuk,
            'keluar' => $keluar,
            'jumlah' => $masuk->count() + $keluar->count(),
        ]);
    }
}
