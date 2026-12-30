<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\File;
use Illuminate\View\View;

/**
 * Penampil exception log (super admin).
 *
 * Dibaca per-baris dari ekor berkas (bukan seluruh file: log bisa ratusan MB),
 * dipaginasi, dan bisa dibersihkan dari halaman ini.
 */
class ExceptionController extends Controller
{
    private const PER_PAGE = 20;

    /** Berapa byte dari ekor berkas yang dibaca. */
    private const TAIL_BYTES = 400000;

    public function index(Request $request): View
    {
        abort_unless($request->user()->hasRole('super_admin'), 403);

        $path = storage_path('logs/laravel.log');
        $tingkat = $request->string('tingkat')->toString();
        $cari = trim($request->string('q')->toString());

        $semua = File::exists($path) ? $this->entries($tingkat, $cari) : collect();

        $page = max(1, (int) $request->query('page', 1));
        $items = $semua->forPage($page, self::PER_PAGE)->values();

        $paginator = new LengthAwarePaginator(
            $items,
            $semua->count(),
            self::PER_PAGE,
            $page,
            ['path' => $request->url(), 'query' => $request->query()],
        );

        return view('panel.superadmin.exception', [
            'panel' => 'superadmin',
            'entries' => $paginator,
            'tingkat' => $tingkat,
            'cari' => $cari,
            'info' => [
                'Berkas' => 'storage/logs/laravel.log',
                'Ukuran' => File::exists($path) ? $this->human(File::size($path)) : 'tidak ada',
                'Diubah' => File::exists($path) ? date('d M Y H:i', File::lastModified($path)) : '—',
                'Total entri' => (string) $semua->count(),
            ],
            'hitungan' => $this->countByLevel(),
        ]);
    }

    /**
     * Kosongkan berkas log.
     */
    public function clear(Request $request)
    {
        abort_unless($request->user()->hasRole('super_admin'), 403);

        $path = storage_path('logs/laravel.log');

        if (File::exists($path)) {
            File::put($path, '');
        }

        return back()->with('status', 'Berkas log dikosongkan.');
    }

    /**
     * Baca ekor berkas lalu pecah per entri.
     *
     * @return \Illuminate\Support\Collection<int, array{waktu:string,level:string,pesan:string}>
     */
    private function entries(string $tingkat, string $cari): \Illuminate\Support\Collection
    {
        $path = storage_path('logs/laravel.log');
        $size = File::size($path);

        $handle = fopen($path, 'r');

        if ($handle === false) {
            return collect();
        }

        if ($size > self::TAIL_BYTES) {
            fseek($handle, -self::TAIL_BYTES, SEEK_END);
            fgets($handle); // buang baris pertama yang mungkin terpotong
        }

        $isi = stream_get_contents($handle) ?: '';
        fclose($handle);

        // Header entri: [YYYY-MM-DD HH:MM:SS] env.LEVEL: pesan
        preg_match_all(
            '/^\[(?<waktu>[^\]]+)\]\s+\w+\.(?<level>[A-Z]+):\s+(?<pesan>[^\n]*)/m',
            $isi,
            $m,
            PREG_SET_ORDER,
        );

        $rows = collect($m)->map(fn ($r) => [
            'waktu' => $r['waktu'],
            'level' => strtoupper($r['level']),
            'pesan' => $this->ringkas($r['pesan']),
        ]);

        if ($tingkat !== '') {
            $rows = $rows->filter(fn ($r) => strcasecmp($r['level'], $tingkat) === 0);
        }

        if ($cari !== '') {
            $rows = $rows->filter(fn ($r) => mb_stripos($r['pesan'], $cari) !== false);
        }

        return $rows->reverse()->values();
    }

    /**
     * Ambil pesan intinya saja: buang JSON konteks dan jejak tumpukan.
     */
    private function ringkas(string $pesan): string
    {
        $pesan = preg_replace('/\s*\{.*$/', '', $pesan) ?? $pesan;
        $pesan = preg_replace('/\s*Stack trace:.*$/s', '', $pesan) ?? $pesan;

        return mb_substr(trim($pesan), 0, 300);
    }

    /**
     * @return array<string, int>
     */
    private function countByLevel(): array
    {
        $path = storage_path('logs/laravel.log');

        if (! File::exists($path)) {
            return [];
        }

        $hitung = [];
        $handle = @fopen($path, 'r');

        if ($handle === false) {
            return [];
        }

        // Baca per baris: berkas log bisa ratusan MB dan tidak boleh dimuat
        // seluruhnya ke memori hanya untuk menghitung level.
        while (($baris = fgets($handle)) !== false) {
            if (preg_match('/\]\s+\w+\.([A-Z]+):/', $baris, $m)) {
                $level = $m[1];
                $hitung[$level] = ($hitung[$level] ?? 0) + 1;
            }
        }

        fclose($handle);

        return $hitung;
    }

    private function human(int $bytes): string
    {
        return $bytes >= 1048576
            ? round($bytes / 1048576, 2).' MB'
            : round($bytes / 1024, 1).' KB';
    }
}
