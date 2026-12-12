<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

/**
 * Pulihkan basis data dari berkas backup yang dibuat BackupController.
 *
 * Aman secara urutan: berkas diverifikasi dulu, salinan database saat ini
 * disimpan sebagai .sebelum-restore, baru ditukar. Perintah menolak berjalan
 * tanpa --force agar tidak menimpa data secara tidak sengaja.
 */
class RestoreBackup extends Command
{
    protected $signature = 'carik:restore
                            {berkas? : Nama berkas di storage/app/backups}
                            {--database= : Berkas SQLite tujuan (untuk pengujian)}
                            {--force : Jalankan tanpa konfirmasi}';

    protected $description = 'Pulihkan database dari backup (zip berisi database.sqlite)';

    public function handle(): int
    {
        $dir = storage_path('app/backups');
        $nama = $this->argument('berkas') ?: $this->berkasTerbaru($dir);

        if (! $nama) {
            $this->error('Tidak ada berkas backup di '.$dir);

            return self::FAILURE;
        }

        $zipPath = $dir.DIRECTORY_SEPARATOR.$nama;

        if (! File::exists($zipPath)) {
            $this->error('Berkas tidak ditemukan: '.$zipPath);

            return self::FAILURE;
        }

        $zip = new \ZipArchive();

        if ($zip->open($zipPath) !== true) {
            $this->error('Zip tidak bisa dibuka.');

            return self::FAILURE;
        }

        $entri = $zip->getFromName('database.sqlite');

        if ($entri === false || strlen($entri) < 1024) {
            $zip->close();
            $this->error('Zip tidak memuat database.sqlite yang sah.');

            return self::FAILURE;
        }

        if (! $this->option('force') && ! $this->confirm("Timpa database aktif dengan {$nama}?", false)) {
            $zip->close();
            $this->warn('Dibatalkan.');

            return self::SUCCESS;
        }

        $db = $this->option('database') ?: config('database.connections.'.config('database.default').'.database');
        $cadangan = $db.'.sebelum-restore-'.now()->format('Ymd-His');

        // 1) simpan keadaan sekarang
        File::copy($db, $cadangan);

        // 2) tulis isi backup ke database aktif
        $tmp = $db.'.restore-tmp';
        File::put($tmp, $entri);
        $zip->close();

        // 3) Tulis isi backup KE DALAM berkas database yang sudah ada.
        //    Rename/delete ditolak Windows selama server masih memegang berkas;
        //    menimpa isinya bekerja tanpa melepas koneksi proses lain.
        DB::purge();
        DB::disconnect();

        $handle = fopen($db, 'wb');

        if ($handle === false) {
            $this->error('Tidak bisa membuka berkas database untuk ditulis.');

            return self::FAILURE;
        }

        fwrite($handle, $entri);
        fflush($handle);
        fclose($handle);

        File::delete($tmp);

        $jumlah = 0;

        try {
            $jumlah = DB::table('users')->count();
        } catch (\Throwable) {
            $this->error('Database terpulihkan tetapi tidak bisa dibaca. Salinan lama: '.$cadangan);

            return self::FAILURE;
        }

        $this->info("Database dipulihkan dari {$nama} ({$jumlah} pengguna).");
        $this->line('Salinan keadaan sebelum restore: '.$cadangan);

        return self::SUCCESS;
    }

    private function berkasTerbaru(string $dir): ?string
    {
        if (! File::isDirectory($dir)) {
            return null;
        }

        $files = collect(File::files($dir))
            ->filter(fn ($f) => str_starts_with($f->getFilename(), 'backup-'))
            ->sortByDesc(fn ($f) => $f->getMTime());

        return $files->first()?->getFilename();
    }
}
