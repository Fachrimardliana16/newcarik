<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\FileController;
use App\Http\Controllers\Panel\ApprovalController;
use App\Http\Controllers\Panel\ApprovalInboxController;
use App\Http\Controllers\Panel\BackupController;
use App\Http\Controllers\Panel\BukuTamuController;
use App\Http\Controllers\Panel\CalendarController;
use App\Http\Controllers\Panel\DashboardController;
use App\Http\Controllers\Panel\ArsipkanController;
use App\Http\Controllers\Panel\ArsipWorkflowController;
use App\Http\Controllers\Panel\DisposisiController;
use App\Http\Controllers\Panel\ExceptionController;
use App\Http\Controllers\Panel\NotificationController;
use App\Http\Controllers\Panel\ManualBookController;
use App\Http\Controllers\Panel\NotaDinasController;
use App\Http\Controllers\Panel\NotulensiController;
use App\Http\Controllers\Panel\NotulensiRapatController;
use App\Http\Controllers\Panel\UndanganController;
use App\Http\Controllers\Panel\ProfileController;
use App\Http\Controllers\Panel\RegistrasiSuratKeluarController;
use App\Http\Controllers\Panel\RegistrasiSuratMasukController;
use App\Http\Controllers\Panel\ExportController;
use App\Http\Controllers\Panel\RoleController;
use App\Http\Controllers\Panel\SettingsController;
use App\Http\Controllers\Panel\SyncController;
use App\Http\Controllers\Panel\SystemController;
use App\Http\Controllers\Panel\ResourceController;
use App\Http\Controllers\SuratKeluarController as SuratKeluarPrintController;
use App\Http\Controllers\PublicAgendaController;
use App\Http\Controllers\ValidationController;
use App\Livewire\BukuTamuForm;
use App\Livewire\LandingPage;
use App\Livewire\PublicSuratMasuk;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Publik
|--------------------------------------------------------------------------
*/
Route::get('/', LandingPage::class)->name('home');
Route::get('/input-surat-masuk', PublicSuratMasuk::class)
    ->middleware('throttle:public-form')->name('public.surat-masuk');
Route::get('/buku-tamu', BukuTamuForm::class)
    ->middleware('throttle:public-form')->name('public.buku-tamu');
Route::view('/offline', 'offline')->name('offline');

// Daftar hadir & verifikasi notulensi — dibuka tanpa login memakai token/QR.
Route::get('/rapat/{token}/hadir', [NotulensiRapatController::class, 'daftarHadir'])
    ->middleware('throttle:60,1')->name('rapat.hadir');
Route::post('/rapat/{token}/hadir', [NotulensiRapatController::class, 'simpanHadir'])
    ->middleware('throttle:20,1')->name('rapat.hadir.simpan');
Route::get('/rapat/verifikasi/{qr}', [NotulensiRapatController::class, 'verifikasi'])
    ->middleware('throttle:qr-verify')->name('rapat.verifikasi');

Route::get('/validate/{code}', [ValidationController::class, 'validateDocument'])
    ->middleware('throttle:qr-verify')->name('val.document');
Route::get('/validasi-nota/{code}', [ValidationController::class, 'validateNota'])
    ->middleware('throttle:qr-verify')->name('val.nota');

// Agenda yang dibagikan: tanpa login, tetapi wajib signed URL.
Route::get('/agenda/{splaner}', [PublicAgendaController::class, 'show'])
    ->middleware(['signed', 'throttle:60,1'])->name('agenda.publik');

/*
|--------------------------------------------------------------------------
| Auth (Livewire, tanpa Filament)
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
});
Route::post('/logout', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');

/*
|--------------------------------------------------------------------------
| Panel
|--------------------------------------------------------------------------
| Panel ditentukan oleh awalan URL. Middleware `panel:<id>` memeriksa
| User::canAccessPanel() — aturan yang sama seperti sebelumnya, hanya tidak
| lagi bergantung pada kelas Panel milik Filament.
*/
foreach (['app', 'admin', 'superadmin'] as $panel) {
    Route::prefix($panel)->name("panel.{$panel}.")
        ->middleware(['auth', "panel:{$panel}"])
        ->group(function () use ($panel) {
            Route::get('/', DashboardController::class)->name('dashboard');

            // Profil (semua panel)
            Route::get('profil', [ProfileController::class, 'edit'])->name('profil');
            Route::put('profil', [ProfileController::class, 'update'])->name('profil.update');
            Route::put('profil/sandi', [ProfileController::class, 'password'])->name('profil.password');

            // Matriks peran & izin + exception log (HANYA super admin)
            Route::middleware('can:viewAny,App\Models\Role')->group(function () {
            Route::get('manajemen/peran', [RoleController::class, 'index'])->name('peran.index');
            Route::get('manajemen/peran/{role}/atur', [RoleController::class, 'edit'])->name('peran.edit');
            Route::put('manajemen/peran/{role}', [RoleController::class, 'update'])->name('peran.update');
            Route::put('manajemen/peran/{role}/panel', [RoleController::class, 'panels'])->name('peran.panel');
            Route::get('manajemen/exception', [ExceptionController::class, 'index'])->name('exception');
            Route::delete('manajemen/exception', [ExceptionController::class, 'clear'])->name('exception.clear');
            });

            // Undangan -> agenda kalender (sekretaris/direktur).
            Route::get('surat-masuk/{record}/jadwalkan', [UndanganController::class, 'form'])->name('surat-masuk.jadwalkan.form');
            Route::post('surat-masuk/{record}/jadwalkan', [UndanganController::class, 'simpan'])->name('surat-masuk.jadwalkan');

            // Notulensi daring: undang, dokumentasi, TTE
            Route::post('notulensi/{record}/undang', [NotulensiRapatController::class, 'undang'])->name('notulensi.undang');
            Route::post('notulensi/{record}/dokumentasi', [NotulensiRapatController::class, 'unggahDokumentasi'])->name('notulensi.dokumentasi');
            Route::post('notulensi/{record}/tte', [NotulensiRapatController::class, 'tandatangani'])->name('notulensi.tte');
            Route::get('notulensi/{record}/hadir/data', [NotulensiRapatController::class, 'dataHadir'])->name('notulensi.hadir.data');

            // Alur notulensi
            Route::post('notulensi/{record}/ajukan', [NotulensiController::class, 'submit'])->name('notulensi.submit');
            Route::post('notulensi/{record}/setujui', [NotulensiController::class, 'approve'])->name('notulensi.approve');
            Route::post('notulensi/{record}/tolak', [NotulensiController::class, 'reject'])->name('notulensi.reject');
            Route::post('notulensi/{record}/teruskan', [NotulensiController::class, 'forward'])->name('notulensi.forward');

            // Menunggu ACC saya
            Route::get('acc-saya', [ApprovalInboxController::class, 'index'])->name('acc-saya');

            // Kalender agenda
            Route::get('kalender', CalendarController::class)->name('kalender');

            // Notifikasi
            Route::get('notifikasi', [NotificationController::class, 'page'])->name('notifikasi');
            Route::get('notifikasi/data', [NotificationController::class, 'index'])->name('notifikasi.data');
            Route::post('notifikasi/read-all', [NotificationController::class, 'readAll'])->name('notifikasi.read-all');
            Route::post('notifikasi/read/{id}', [NotificationController::class, 'read'])->name('notifikasi.read');

            // Buku tamu: impor CSV, template, verifikasi massal
            Route::get('buku-tamu/impor', [BukuTamuController::class, 'form'])->name('buku-tamu.impor');
            Route::get('buku-tamu/template', [BukuTamuController::class, 'template'])->name('buku-tamu.template');
            Route::post('buku-tamu/impor', [BukuTamuController::class, 'import'])->name('buku-tamu.import');
            Route::post('buku-tamu/verifikasi-massal', [BukuTamuController::class, 'bulkStatus'])->name('buku-tamu.bulk');

            // Backup manual — hanya pengelola sistem. Sebelumnya terbuka untuk
            // semua pengguna panel, termasuk staf.
            Route::middleware('can:view_any_user')->group(function () {
                Route::get('sistem/backup', [BackupController::class, 'index'])->name('sistem.backup');
                Route::post('sistem/backup/jalankan', [BackupController::class, 'run'])->name('sistem.backup.run');
                Route::post('sistem/backup/bersihkan', [BackupController::class, 'clean'])->name('sistem.backup.clean');
            });

            // Sinkronisasi API (JSON)
            Route::middleware('throttle:60,1')->group(function () {
                Route::get('api/naskah', [SyncController::class, 'index'])->name('api.naskah');
                Route::get('api/rekap-arsip', [SyncController::class, 'rekap'])->name('api.rekap');
            });

            // Halaman sistem — hanya pengelola sistem.
            Route::middleware('can:view_any_user')->group(function () {
                Route::get('sistem/optimalisasi', [SystemController::class, 'optimize'])->name('sistem.optimalisasi');
                Route::get('sistem/api', [SystemController::class, 'api'])->name('sistem.api');
            });

            // Pengaturan perusahaan (admin & super admin).
            Route::get('pengaturan', [SettingsController::class, 'edit'])->name('settings.edit');
            Route::put('pengaturan', [SettingsController::class, 'update'])->name('settings.update');

            // Ekspor CSV.
            Route::get('ekspor/surat-keluar', [ExportController::class, 'suratKeluar'])->name('export.surat-keluar');
            Route::get('ekspor/agenda', [ExportController::class, 'splaner'])->name('export.splaner');
            Route::get('ekspor/rekap-arsip', [ExportController::class, 'rekapArsip'])->name('export.rekap-arsip');

            // ACC bertingkat & tanda tangan elektronik.
            Route::post('acc/surat-masuk/{record}', [ApprovalController::class, 'advance'])->name('approval.advance');
            Route::post('acc/surat-keluar/{record}/sign', [ApprovalController::class, 'sign'])->name('approval.sign');
            Route::post('acc/surat-keluar/{record}/return', [ApprovalController::class, 'return'])->name('approval.return');

            // Registrasi Surat Keluar internal menjadi Surat Masuk (referensi lampiran sama).
            Route::post('surat-keluar/{record}/registrasi', [RegistrasiSuratKeluarController::class, 'store'])->name('surat-keluar.registrasi');
            // Verifikasi & registrasi surat masuk publik (antrean TU/Sekretaris).
            Route::post('surat-masuk/{record}/registrasi', [RegistrasiSuratMasukController::class, 'store'])->name('surat-masuk.registrasi');
            // Verifikasi & kirim surat keluar.
            Route::post('acc/surat-keluar/{record}/verifikasi', [ApprovalController::class, 'verify'])->name('approval.verify');
            Route::post('acc/surat-keluar/{record}/kirim', [ApprovalController::class, 'kirim'])->name('approval.kirim');

            // Konfirmasi baca & tindak lanjut disposisi.
            Route::post('disposisi/{record}/baca', [DisposisiController::class, 'baca'])->name('disposisi.baca');
            Route::post('disposisi/{record}/selesai', [DisposisiController::class, 'selesai'])->name('disposisi.selesai');

            // Pengembalian Surat Masuk (revisi/penolakan).
            Route::post('surat-masuk/{record}/kembalikan', [ApprovalController::class, 'returnMasuk'])->name('approval.return-masuk');

            // Alur nota dinas: ajukan, setujui/tolak.
            Route::post('nota-dinas/{record}/ajukan', [NotaDinasController::class, 'submit'])->name('nota-dinas.submit');
            Route::post('nota-dinas/{record}/setujui', [NotaDinasController::class, 'approve'])->name('nota-dinas.approve');
            Route::post('nota-dinas/{record}/tolak', [NotaDinasController::class, 'reject'])->name('nota-dinas.reject');

            // Manual book / panduan pengguna (dibuka dari dropdown profil).
            Route::get('panduan', [ManualBookController::class, 'index'])->name('manual-book');

            // Arsipkan manual naskah yang sudah legal/final.
            Route::post('{resource}/{record}/arsipkan', [ArsipkanController::class, 'store'])
                ->whereIn('resource', ['surat-masuk', 'surat-keluar'])
                ->name('arsipkan');

            // Alur penyusutan & peminjaman arsip.
            Route::post('arsip/{record}/pindah-inaktif', [ArsipWorkflowController::class, 'pindahInaktif'])->name('arsip.pindah-inaktif');
            Route::post('arsip/{record}/usul-musnah', [ArsipWorkflowController::class, 'usulMusnah'])->name('arsip.usul-musnah');
            Route::post('arsip/{record}/musnahkan', [ArsipWorkflowController::class, 'musnahkan'])->name('arsip.musnahkan');
            Route::post('arsip/{record}/serahkan', [ArsipWorkflowController::class, 'serahkan'])->name('arsip.serahkan');
            Route::post('arsip/{record}/pinjam', [ArsipWorkflowController::class, 'pinjam'])->name('arsip.pinjam');
            Route::post('arsip-peminjaman/{record}/kembalikan', [ArsipWorkflowController::class, 'kembalikan'])->name('arsip.kembalikan');
            Route::get('arsip/{record}/ekspor-paket', [ArsipWorkflowController::class, 'eksporPaket'])->name('arsip.ekspor-paket');

            // Daftar + form generik. Satu controller menangani semua resource;
            // kolom dan field-nya didefinisikan di config/panel.php.
            Route::get('{resource}', [ResourceController::class, 'index'])->name('resource.index');
            Route::get('{resource}/create', [ResourceController::class, 'create'])->name('resource.create');
            Route::post('{resource}', [ResourceController::class, 'store'])->name('resource.store');
            Route::get('{resource}/{record}', [ResourceController::class, 'show'])->name('resource.show');
            Route::get('{resource}/{record}/edit', [ResourceController::class, 'edit'])->name('resource.edit');
            Route::put('{resource}/{record}', [ResourceController::class, 'update'])->name('resource.update');
            Route::delete('{resource}/{record}', [ResourceController::class, 'destroy'])->name('resource.destroy');
        });
}

/*
|--------------------------------------------------------------------------
| Berkas & cetak
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->group(function () {
    Route::get('/download-secure', [FileController::class, 'download'])->name('file.download');
    Route::get('/preview-secure', [FileController::class, 'preview'])->name('file.preview');
    Route::get('/preview-secure/raw', [FileController::class, 'previewRaw'])->name('file.preview.raw');
    Route::get('surat-keluar/{record}/print', [SuratKeluarPrintController::class, 'print'])->name('surat-keluar.print');
});
