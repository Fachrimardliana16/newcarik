<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

/**
 * Backup manual.
 *
 * Tidak memakai `spatie/laravel-backup` untuk basis data SQLite: paket itu
 * memanggil CLI `sqlite3` yang tidak ada di Windows sehingga setiap percobaan
 * gagal dengan "'sqlite3' is not recognized". Di sini database disalin lewat
 * VACUUM INTO (salinan konsisten tanpa menghentikan aplikasi) lalu dibungkus zip
 * bersama berkas arsip publik.
 */
class BackupController
{
    private function dir(): string
    {
        return storage_path('app/backups');
    }

    public function index(Request $request)
    {
        abort_unless($request->user()->hasAnyRole(['super_admin', 'admin']), 403);

        $files = File::isDirectory($this->dir())
            ? collect(File::files($this->dir()))
                ->map(fn ($f) => [
                    'nama' => $f->getFilename(),
                    'ukuran' => round($f->getSize() / 1048576, 2).' MB',
                    'waktu' => date('d M Y H:i', $f->getMTime()),
                ])
                ->sortByDesc('waktu')
                ->take(10)
                ->values()
            : collect();

        return view('panel.sistem.backup', [
            'panel' => request()->attributes->get('carik.panel', 'admin'),
            'files' => $files,
            'dir' => $this->dir(),
        ]);
    }

    public function run(Request $request): RedirectResponse
    {
        abort_unless($request->user()->hasAnyRole(['super_admin', 'admin']), 403);

        @set_time_limit(300);

        $stamp = now()->format('Ymd-His');
        File::ensureDirectoryExists($this->dir());

        $snapshot = $this->dir().DIRECTORY_SEPARATOR."db-{$stamp}.sqlite";
        $zipPath = $this->dir().DIRECTORY_SEPARATOR."backup-{$stamp}.zip";

        try {
            // VACUUM INTO menolak path relatif: kirim absolut, dan pastikan
            // direktorinya ada sebelum SQLite mencoba membuka berkas.
            File::ensureDirectoryExists(dirname($snapshot));
            DB::statement('VACUUM INTO ?', [str_replace('\\', '/', $snapshot)]);

            $zip = new \ZipArchive();

            if ($zip->open($zipPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
                return back()->withErrors(['backup' => 'Tidak bisa membuat berkas zip.']);
            }

            $zip->addFile($snapshot, 'database.sqlite');

            $berkas = 0;
            $publik = storage_path('app/public');

            if (File::isDirectory($publik)) {
                foreach (File::allFiles($publik) as $file) {
                    $zip->addFile($file->getPathname(), 'storage/'.$file->getRelativePathname());
                    $berkas++;
                }
            }

            $zip->close();
            File::delete($snapshot);
        } catch (\Throwable $e) {
            File::delete($snapshot);
            \Illuminate\Support\Facades\Log::error('Backup gagal', ['exception' => $e::class]);

            return back()->withErrors(['backup' => 'Backup gagal. Periksa izin folder penyimpanan dan log aplikasi.']);
        }

        File::deleteDirectory(storage_path('app/backup-temp'));

        $ukuran = round(File::size($zipPath) / 1048576, 2);

        return back()->with('status', "Backup dibuat: ".basename($zipPath)." ({$ukuran} MB, {$berkas} berkas arsip).");
    }

    /**
     * Simpan hanya N backup terbaru.
     */
    public function clean(Request $request): RedirectResponse
    {
        abort_unless($request->user()->hasAnyRole(['super_admin', 'admin']), 403);

        if (! File::isDirectory($this->dir())) {
            return back()->with('status', 'Belum ada backup yang tersimpan.');
        }

        $files = collect(File::files($this->dir()))->sortByDesc(fn ($f) => $f->getMTime());
        $hapus = $files->slice(5);

        foreach ($hapus as $file) {
            File::delete($file->getPathname());
        }

        return back()->with('status', "{$hapus->count()} backup lama dihapus, 5 terbaru dipertahankan.");
    }
}
