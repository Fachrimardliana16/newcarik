<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\SuratKeluar;
use App\Models\SuratMasuk;
use App\Support\ApprovalChain;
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

        $suratMasuk = SuratMasuk::query()
            ->when(! $user->hasAnyRole(...ApprovalChain::ACTORS[ApprovalChain::REVIEW]),
                fn ($q) => $q->where('tujuan_user_id', $user->id))
            ->count();

        $perluAcc = SuratMasuk::query()
            ->whereHas('statusSurat', fn ($q) => $q->whereRaw('lower(nama) = ?', ['review']))
            ->where('tujuan_user_id', $user->id)
            ->count();

        $suratKeluarSaya = SuratKeluar::query()->where('created_by', $user->id)->count();

        // Antrean "Menunggu ACC": ditampilkan langsung di dasbor, bukan sebagai
        // menu terpisah, supaya petugas melihat pekerjaannya begitu masuk.
        $antreanMasuk = SuratMasuk::query()
            ->with(['statusSurat', 'creator'])
            ->where('tujuan_user_id', $user->id)
            ->whereHas('statusSurat', fn ($q) => $q->whereNotIn('nama', ['Draft', 'Archived']))
            ->latest()
            ->get()
            ->filter(fn (SuratMasuk $x) => ApprovalChain::canAdvance($x, $user))
            ->values();

        $antreanKeluar = SuratKeluar::query()
            ->with(['statusSurat', 'creator', 'penandatangan'])
            ->where('penandatangan_id', $user->id)
            ->whereNotNull('penandatangan_id')
            ->whereNull('signed_at')
            ->latest()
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
            'jumlahAcc' => \App\Models\SuratMasuk::query()
                ->where('tujuan_user_id', $user->id)
                ->whereHas('statusSurat', fn ($q) => $q->whereNotIn('nama', ['Draft', 'Archived']))
                ->get()
                ->filter(fn ($s) => \App\Support\ApprovalChain::canAdvance($s, $user))
                ->count()
                + \App\Models\SuratKeluar::query()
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
                ->where('tujuan_user_id', $user->id)
                ->latest()
                ->limit(5)
                ->get(),
        ]);
    }
}
