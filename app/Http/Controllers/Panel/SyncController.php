<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\Arsip;
use App\Models\KlasifikasiArsip;
use App\Models\SuratKeluar;
use App\Models\SuratMasuk;
use App\Support\DocumentVisibility;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Sinkronisasi API nyata.
 *
 * Endpoint JSON untuk integrasi antar-instansi: mengirim ringkasan naskah yang
 * boleh dilihat pemanggil, dalam bentuk metadata (bukan berkas). Semua hasil
 * melewati DocumentVisibility, jadi token milik satu unit tidak membuka unit lain.
 */
class SyncController extends Controller
{
    /**
     * Metadata naskah untuk integrasi.
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $masuk = SuratMasuk::query()
            ->with('statusSurat')
            ->tap(fn ($q) => DocumentVisibility::scope($q, $user))
            ->latest()
            ->limit(200)
            ->get()
            ->map(fn (SuratMasuk $r) => [
                'jenis' => 'masuk',
                'nomor' => $r->nomor_surat,
                'tanggal' => $r->tanggal_surat?->format('Y-m-d'),
                'pengirim' => $r->pengirim,
                'perihal' => $r->perihal,
                'tahap' => $r->statusSurat->nama ?? null,
                'kode_qr' => null,
                'diperbarui' => $r->updated_at?->toIso8601String(),
            ]);

        $keluar = SuratKeluar::query()
            ->with('statusSurat')
            ->tap(fn ($q) => DocumentVisibility::scope($q, $user))
            ->latest()
            ->limit(200)
            ->get()
            ->map(fn (SuratKeluar $r) => [
                'jenis' => 'keluar',
                'nomor' => $r->nomor_surat,
                'tanggal' => $r->tanggal_surat?->format('Y-m-d'),
                'tujuan' => $r->tujuan,
                'perihal' => $r->perihal,
                'tahap' => $r->statusSurat->nama ?? null,
                'kode_qr' => $r->qr_code,
                'diperbarui' => $r->updated_at?->toIso8601String(),
            ]);

        return response()->json([
            'instansi' => \App\Services\SettingsService::getCompanyName(),
            'dibuat' => now()->toIso8601String(),
            'jumlah' => $masuk->count() + $keluar->count(),
            'data' => $masuk->concat($keluar)->values(),
        ]);
    }

    /**
     * Ringkasan arsip per klasifikasi (untuk pelaporan ANRI).
     */
    public function rekap(Request $request): JsonResponse
    {
        $rows = KlasifikasiArsip::query()
            ->withCount('suratMasuks', 'suratKeluars')
            ->get()
            ->map(fn (KlasifikasiArsip $k) => [
                'kode' => $k->kode,
                'klasifikasi' => $k->nama,
                'retensi_aktif' => $k->retensi_aktif,
                'retensi_inaktif' => $k->retensi_inaktif,
                'surat_masuk' => $k->surat_masuks_count,
                'surat_keluar' => $k->surat_keluars_count,
            ]);

        return response()->json([
            'dibuat' => now()->toIso8601String(),
            'total_arsip' => Arsip::count(),
            'klasifikasi' => $rows,
        ]);
    }
}
