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
 * Dasbor panel. Angka diambil dari query yang sudah dibatasi Policy, bukan
 * dari hitungan global, supaya petugas tidak melihat jumlah naskah unit lain.
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $panel = $request->attributes->get('carik.panel', 'app');

        $terlihat = fn ($q) => DocumentVisibility::scope($q, $user);

        $suratMasuk = SuratMasuk::query()
            ->tap($terlihat)
            ->when(! $user->hasAnyRole(...ApprovalChain::ACTORS[ApprovalChain::REVIEW]),
                fn ($q) => $q->where('tujuan_user_id', $user->id))
            ->count();

        $perluAcc = SuratMasuk::query()
            ->tap($terlihat)
            ->whereHas('statusSurat', fn ($q) => $q->whereRaw('lower(nama) = ?', ['review']))
            ->where('tujuan_user_id', $user->id)
            ->count();

        $suratKeluarSaya = SuratKeluar::query()
            ->tap($terlihat)
            ->where('created_by', $user->id)
            ->count();

        // Antrean "Menunggu ACC": ditampilkan langsung di dasbor, bukan sebagai
        // menu terpisah, supaya petugas melihat pekerjaannya begitu masuk.
        // Dibatasi 200 baris terbaru agar halaman tetap ringan pada data besar.
        $antreanMasuk = SuratMasuk::query()
            ->with(['statusSurat', 'creator'])
            ->tap($terlihat)
            ->where('tujuan_user_id', $user->id)
            ->whereHas('statusSurat', fn ($q) => $q->whereNotIn('nama', ['Draft', 'Archived']))
            ->latest()
            ->limit(200)
            ->get()
            ->filter(fn (SuratMasuk $x) => ApprovalChain::canAdvance($x, $user))
            ->values();

        $antreanKeluar = SuratKeluar::query()
            ->with(['statusSurat', 'creator', 'penandatangan'])
            ->tap($terlihat)
            ->where('penandatangan_id', $user->id)
            ->whereNotNull('penandatangan_id')
            ->whereNull('signed_at')
            ->latest()
            ->limit(200)
            ->get()
            ->filter(fn (SuratKeluar $x) => $x->status !== 'Selesai')
            ->values();

        return view('panel.dashboard', [
            'antreanMasuk' => $antreanMasuk,
            'antreanKeluar' => $antreanKeluar,
            'panel' => $panel,
            'stats' => [
                ['label' => 'Surat Masuk', 'value' => $suratMasuk, 'tone' => 'slate'],
                ['label' => 'Menunggu ACC', 'value' => $perluAcc, 'tone' => 'amber'],
                ['label' => 'Surat Keluar Saya', 'value' => $suratKeluarSaya, 'tone' => 'emerald'],
            ],
            'jumlahAcc' => $antreanMasuk->count() + SuratKeluar::query()
                ->tap($terlihat)
                ->where('penandatangan_id', $user->id)
                ->whereNull('signed_at')
                ->where('status', '!=', 'Selesai')
                ->count(),
            'agendaHariIni' => \App\Models\Splaner::query()
                ->where('user_id', $user->id)
                ->whereDate('start_time', now()->toDateString())
                ->orderBy('start_time')
                ->get(),
            'notifikasi' => $user->notifications()->limit(5)->get(),
            'terbaru' => SuratMasuk::query()
                ->with('statusSurat')
                ->tap($terlihat)
                ->where('tujuan_user_id', $user->id)
                ->latest()
                ->limit(5)
                ->get(),
        ]);
    }
}
