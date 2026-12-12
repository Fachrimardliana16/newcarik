<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\SuratKeluar;
use App\Models\SuratMasuk;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Dua halaman sistem yang dulu ada di panel Filament.
 *
 * Isinya sengaja informatif dan tidak memicu perubahan apa pun — halaman
 * "optimalisasi" hanya melaporkan kondisi, bukan tombol yang mengubah data.
 */
class SystemController extends Controller
{
    /**
     * Ringkasan status sistem: versi, cache, disk, antrean, backup terakhir.
     */
    public function optimize(): View
    {
        $diskTotal = @disk_total_space(base_path()) ?: 0;
        $diskFree = @disk_free_space(base_path()) ?: 0;

        return view('panel.sistem.optimalisasi', [
            'panel' => request()->attributes->get('carik.panel', 'admin'),
            'info' => [
                'PHP' => PHP_VERSION,
                'Laravel' => app()->version(),
                'Database' => config('database.default'),
                'Cache' => config('cache.default'),
                'Antrean' => config('queue.default'),
                'Zona waktu' => config('app.timezone'),
                'Mode debug' => config('app.debug') ? 'AKTIF (matikan saat produksi)' : 'nonaktif',
                'Disk terpakai' => $diskTotal > 0
                    ? round((($diskTotal - $diskFree) / $diskTotal) * 100, 1).'%'
                    : 'tidak diketahui',
                'Ruang bebas' => $diskFree > 0 ? round($diskFree / 1073741824, 1).' GB' : 'tidak diketahui',
            ],
            'jumlah' => [
                'Surat masuk' => SuratMasuk::count(),
                'Surat keluar' => SuratKeluar::count(),
                'Belum ditandatangani' => SuratKeluar::whereNull('signed_at')->count(),
            ],
        ]);
    }

    /**
     * Dokumentasi endpoint API yang dipakai integrasi.
     */
    public function api(Request $request): View
    {
        $panel = $request->attributes->get('carik.panel', 'admin');

        return view('panel.sistem.api', [
            'panel' => $panel,
            'endpoints' => [
                [
                    'method' => 'GET',
                    'url' => url('/validate') . '/{kode-qr}',
                    'note' => 'Verifikasi publik dokumen lewat kode QR (tanpa login, dibatasi 10 permintaan/menit).',
                ],
                [
                    'method' => 'GET',
                    'url' => url('/' . $panel . '/notifikasi/data'),
                    'note' => 'Daftar notifikasi pengguna dalam JSON (butuh sesi login).',
                ],
                [
                    'method' => 'GET',
                    'url' => url('/' . $panel . '/ekspor/surat-masuk'),
                    'note' => 'Ekspor CSV surat masuk yang boleh dilihat pengguna.',
                ],
                [
                    'method' => 'GET',
                    'url' => url('/' . $panel . '/ekspor/surat-keluar'),
                    'note' => 'Ekspor CSV surat keluar yang boleh dilihat pengguna.',
                ],
                [
                    'method' => 'GET',
                    'url' => url('/' . $panel . '/ekspor/rekap-arsip'),
                    'note' => 'Rekap arsip per klasifikasi (CSV).',
                ],
                [
                    'method' => 'GET',
                    'url' => url('/' . $panel . '/api/naskah'),
                    'note' => 'JSON metadata naskah (masuk & keluar) yang boleh dilihat pemanggil, maksimal 200 baris per jenis.',
                ],
                [
                    'method' => 'GET',
                    'url' => url('/' . $panel . '/api/rekap-arsip'),
                    'note' => 'JSON rekap arsip per klasifikasi + total arsip.',
                ],
            ],
        ]);
    }
}
