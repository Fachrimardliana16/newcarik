<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use App\Support\StatusNaskah;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/**
 * Satu controller untuk SEMUA daftar + form panel.
 *
 * Bentuknya ditentukan config/panel.php, sementara izin dan pembatasan
 * baris-per-record ditangani Policy yang sudah ada.
 */
class ResourceController extends Controller
{
    public function index(Request $request, string $resource): View|RedirectResponse
    {
        [$panel, $def, $model] = $this->resolve($request, $resource);

        if (($def['hidden_menu'] ?? false) === true && $resource === 'splaner') {
            return redirect()->route("panel.{$panel}.kalender");
        }

        Gate::authorize('viewAny', $model);

        // Batasi baris sesuai aturan visibilitas yang sama dengan Policy &
        // unduhan berkas. Tanpa ini setiap pengguna melihat seluruh naskah
        // unit lain (IDOR pada level daftar).
        $query = $def['model']::query();

        if (! \App\Support\DocumentVisibility::seesEverything($request->user())) {
            $uid = $request->user()->id;

            match (true) {
                $model instanceof \App\Models\SuratMasuk,
                $model instanceof \App\Models\SuratKeluar
                    => \App\Support\DocumentVisibility::scope($query, $request->user()),

                // Disposisi: hanya yang dikirim kepada saya atau saya kirim sendiri.
                // Tanpa ini setiap pengguna membaca instruksi internal orang lain.
                $model instanceof \App\Models\Disposisi
                    => $query->where(fn ($q) => $q->where('kepada_user_id', $uid)
                        ->orWhere('dari_user_id', $uid)),

                $model instanceof \App\Models\NotaDinas
                    => $query->where(fn ($q) => $q->where('created_by', $uid)
                        ->orWhere('tujuan_user_id', $uid)),

                default => null,
            };
        }

        $base = clone $query;
        $statCards = [];
        $ikon = fn (string $slug) => \App\Support\PanelMenu::icon($slug);

        if ($resource === 'surat-masuk') {
            $sudahStatus = ['Didisposisi', 'Diproses', 'Selesai'];

            $statCards = [
                ['label' => 'Surat Masuk Bulan Ini', 'hint' => 'Naskah diterima bulan ini', 'icon' => $ikon('surat-masuk'), 'value' => (clone $base)
                    ->whereYear('tanggal_diterima', now()->year)
                    ->whereMonth('tanggal_diterima', now()->month)->count(), 'tone' => 'blue'],
                ['label' => 'Sudah Disposisi', 'hint' => 'Sudah ditindaklanjuti', 'icon' => $ikon('disposisi'), 'value' => (clone $base)
                    ->where(fn ($q) => $q->whereHas('disposisis')->orWhereIn('status', $sudahStatus))
                    ->count(), 'tone' => 'emerald'],
                ['label' => 'Belum Disposisi', 'hint' => 'Perlu ditindaklanjuti', 'icon' => $ikon('status-surat'), 'value' => (clone $base)
                    ->whereDoesntHave('disposisis')
                    ->whereNotIn('status', $sudahStatus)
                    ->count(), 'tone' => 'amber'],
            ];
        } elseif ($resource === 'surat-keluar') {
            $statCards = [
                ['label' => 'Surat Keluar Bulan Ini', 'hint' => 'Naskah dibuat bulan ini', 'icon' => $ikon('surat-keluar'), 'value' => (clone $base)
                    ->whereYear('tanggal_surat', now()->year)
                    ->whereMonth('tanggal_surat', now()->month)->count(), 'tone' => 'blue'],
                ['label' => 'Menunggu TTD', 'hint' => 'Perlu ditandatangani', 'icon' => $ikon('user-delegation'), 'value' => (clone $base)
                    ->where('status', 'Menunggu TTD')->count(), 'tone' => 'amber'],
                ['label' => 'Selesai', 'hint' => 'Sudah ditandatangani', 'icon' => $ikon('template-surat'), 'value' => (clone $base)
                    ->where('status', 'Selesai')->count(), 'tone' => 'emerald'],
            ];
        } elseif ($resource === 'nota-dinas') {
            $statCards = [
                ['label' => 'Nota Dinas Bulan Ini', 'hint' => 'Nota dibuat bulan ini', 'icon' => $ikon('nota-dinas'), 'value' => (clone $base)
                    ->whereYear('tanggal', now()->year)
                    ->whereMonth('tanggal', now()->month)->count(), 'tone' => 'blue'],
                ['label' => 'Draft', 'hint' => 'Belum diajukan', 'icon' => $ikon('kategori-nota-dinas'), 'value' => (clone $base)
                    ->where('status', 'Draft')->count(), 'tone' => 'amber'],
                ['label' => 'Disetujui', 'hint' => 'Sudah disahkan', 'icon' => $ikon('template-surat'), 'value' => (clone $base)
                    ->where('status', 'Disetujui')->count(), 'tone' => 'emerald'],
            ];
        } elseif ($resource === 'disposisi') {
            $statCards = [
                ['label' => 'Disposisi Bulan Ini', 'hint' => 'Instruksi bulan ini', 'icon' => $ikon('disposisi'), 'value' => (clone $base)
                    ->whereYear('created_at', now()->year)
                    ->whereMonth('created_at', now()->month)->count(), 'tone' => 'blue'],
                ['label' => 'Belum Selesai', 'hint' => 'Masih berjalan', 'icon' => $ikon('status-surat'), 'value' => (clone $base)
                    ->whereNotIn('status', ['Selesai', 'Dikembalikan'])->count(), 'tone' => 'amber'],
                ['label' => 'Selesai', 'hint' => 'Sudah ditindaklanjuti', 'icon' => $ikon('template-surat'), 'value' => (clone $base)
                    ->where('status', 'Selesai')->count(), 'tone' => 'emerald'],
            ];
        } elseif ($resource === 'notulensi') {
            $statCards = [
                ['label' => 'Notulensi Bulan Ini', 'hint' => 'Rapat tercatat bulan ini', 'icon' => $ikon('notulensi'), 'value' => (clone $base)
                    ->whereYear('tanggal', now()->year)
                    ->whereMonth('tanggal', now()->month)->count(), 'tone' => 'blue'],
                ['label' => 'Menunggu Persetujuan', 'hint' => 'Perlu ditinjau pimpinan', 'icon' => $ikon('status-surat'), 'value' => (clone $base)
                    ->where('status', 'Pending Approval')->count(), 'tone' => 'amber'],
                ['label' => 'Disetujui / Diteruskan', 'hint' => 'Sudah disahkan', 'icon' => $ikon('disposisi'), 'value' => (clone $base)
                    ->whereIn('status', ['Approved', 'Forwarded'])->count(), 'tone' => 'emerald'],
            ];
        } elseif ($resource === 'arsip-digital') {
            $statCards = [
                ['label' => 'Total Arsip Digital', 'hint' => 'Seluruh berkas digital', 'icon' => $ikon('arsip-digital'), 'value' => (clone $base)->count(), 'tone' => 'blue'],
                ['label' => 'Ditambahkan Bulan Ini', 'hint' => 'Arsip baru bulan ini', 'icon' => $ikon('kalender'), 'value' => (clone $base)
                    ->whereYear('tanggal_arsip', now()->year)
                    ->whereMonth('tanggal_arsip', now()->month)->count(), 'tone' => 'slate'],
                ['label' => 'Status Aktif', 'hint' => 'Masih dalam masa aktif', 'icon' => $ikon('arsip'), 'value' => (clone $base)
                    ->where('status_arsip', 'Aktif')->count(), 'tone' => 'emerald'],
            ];
        } elseif ($resource === 'buku-tamu') {
            $statCards = [
                ['label' => 'Tamu Hari Ini', 'hint' => 'Kunjungan hari ini', 'icon' => $ikon('buku-tamu'), 'value' => (clone $base)
                    ->whereDate('waktu_kunjungan', today())->count(), 'tone' => 'blue'],
                ['label' => 'Menunggu', 'hint' => 'Belum diverifikasi', 'icon' => $ikon('status-surat'), 'value' => (clone $base)
                    ->where('status', 'Menunggu')->count(), 'tone' => 'amber'],
                ['label' => 'Selesai', 'hint' => 'Kunjungan selesai', 'icon' => $ikon('disposisi'), 'value' => (clone $base)
                    ->where('status', 'Selesai')->count(), 'tone' => 'emerald'],
            ];
        }

        // Opsi filter sesuai jenis resource.
        $tabelFilter = $model->getTable();
        $filterStatus = [];
        $statusLabel = 'Status';
        if (Schema::hasColumn($tabelFilter, 'status_surat_id')) {
            $filterStatus = \App\Models\StatusSurat::orderBy('urutan')->pluck('nama')->all();
            $statusLabel = 'Tahap';
        } elseif ($resource === 'notulensi') {
            $filterStatus = ['Draft', 'Pending Approval', 'Approved', 'Rejected', 'Forwarded'];
        } elseif ($resource === 'buku-tamu') {
            $filterStatus = ['Menunggu', 'Diterima', 'Selesai', 'Ditolak'];
        } elseif (Schema::hasColumn($tabelFilter, 'status_arsip')) {
            $filterStatus = ['Aktif', 'Inaktif', 'Usul Musnah', 'Musnah', 'Permanen'];
        }
        $filterKategori = $resource === 'arsip-digital'
            ? ['Surat Masuk', 'Surat Keluar', 'Nota Dinas', 'Laporan', 'Dokumentasi', 'Peraturan', 'Sertifikat', 'Data Digital', 'Lainnya']
            : [];
        $filterSifatArsip = in_array($resource, ['arsip-digital', 'arsip'], true)
            ? ['Biasa', 'Terbatas', 'Rahasia', 'Sangat Rahasia']
            : [];
        $filterKlasifikasi = in_array($resource, ['arsip-digital', 'arsip'], true)
            ? \App\Models\KlasifikasiArsip::orderBy('kode')->get()->mapWithKeys(fn ($k) => [$k->id => $k->kode.' — '.$k->nama])->all()
            : [];

        $relations = collect(array_keys($def['columns']))
            ->filter(fn ($c) => str_contains($c, '.'))
            ->map(fn ($c) => explode('.', $c)[0])
            ->unique()->values()->all();

        if ($relations !== []) {
            $query->with($relations);
        }

        $search = trim((string) $request->query('q', ''));

        if ($search !== '') {
            $kolom = collect($def['columns'])
                ->filter(fn ($c) => ! is_array($c) || ($c[1] ?? 'text') === 'text')
                ->keys()->take(5)->all();

            $query->where(function ($q) use ($kolom, $search) {
                foreach ($kolom as $k) {
                    if (str_contains($k, '.')) {
                        continue;
                    }
                    $q->orWhere($k, 'like', '%'.$search.'%');
                }
            });
        }

        $tabelQuery = $model->getTable();
        if (($status = $request->query('status')) !== null && $status !== '') {
            if (Schema::hasColumn($tabelQuery, 'status_surat_id')) {
                $query->whereHas('statusSurat', fn ($q) => $q->where('nama', $status));
            } elseif (in_array($resource, ['notulensi', 'buku-tamu'], true) && Schema::hasColumn($tabelQuery, 'status')) {
                $query->where('status', $status);
            } elseif (Schema::hasColumn($tabelQuery, 'status_arsip')) {
                $query->where('status_arsip', $status);
            }
        }

        if ($request->filled('kategori') && Schema::hasColumn($tabelQuery, 'kategori')) {
            $query->where('kategori', $request->query('kategori'));
        }
        if ($request->filled('sifat_arsip') && Schema::hasColumn($tabelQuery, 'sifat_arsip')) {
            $query->where('sifat_arsip', $request->query('sifat_arsip'));
        }
        if ($request->filled('klasifikasi_arsip_id') && Schema::hasColumn($tabelQuery, 'klasifikasi_arsip_id')) {
            $query->where('klasifikasi_arsip_id', $request->input('klasifikasi_arsip_id'));
        }

        if ($resource === 'surat-masuk' && in_array($request->query('disposisi'), ['sudah', 'belum'], true)) {
            $sudahStatus = ['Didisposisi', 'Diproses', 'Selesai'];

            if ($request->query('disposisi') === 'sudah') {
                $query->where(fn ($q) => $q->whereHas('disposisis')->orWhereIn('status', $sudahStatus));
            } else {
                $query->whereDoesntHave('disposisis')->whereNotIn('status', $sudahStatus);
            }
        }

        if (in_array($request->query('sifat'), ['Biasa', 'Segera', 'Sangat Segera', 'Rahasia'], true)
            && Schema::hasColumn($model->getTable(), 'sifat')) {
            $query->where('sifat', $request->query('sifat'));
        }

        foreach (['dari' => '>=', 'sampai' => '<='] as $param => $op) {
            $tanggal = $request->query($param);

            if (! $tanggal) {
                continue;
            }

            $kolomTanggal = collect(['tanggal_surat', 'tanggal', 'tanggal_arsip', 'tanggal_cipta', 'waktu_kunjungan', 'start_time', 'created_at'])
                ->first(fn ($c) => Schema::hasColumn($model->getTable(), $c));

            if ($kolomTanggal) {
                $query->whereDate($kolomTanggal, $op, $tanggal);
            }
        }

        $perPage = (int) $request->query('per_page', 20);
        if (! in_array($perPage, [10, 25, 50, 100], true)) {
            $perPage = 20;
        }

        return view('panel.resources.index', [
            'panel' => $panel,
            'resource' => $resource,
            'def' => $def,
            'rows' => $query->latest()->paginate($perPage)->withQueryString(),
            'search' => $search,
            'perPage' => $perPage,
            'statCards' => $statCards,
            'filterStatus' => $filterStatus,
            'statusLabel' => $statusLabel,
            'filterKategori' => $filterKategori,
            'filterSifatArsip' => $filterSifatArsip,
            'filterKlasifikasi' => $filterKlasifikasi,
        ]);
    }

    public function create(Request $request, string $resource): View
    {
        [$panel, $def, $model] = $this->resolve($request, $resource);

        Gate::authorize('create', $model);

        return view('panel.resources.form', [
            'panel' => $panel,
            'resource' => $resource,
            'def' => $def,
            'record' => null,
            'opsi' => $this->opsi($def),
            'templateFields' => \App\Models\TemplateSurat::query()
                ->get()->mapWithKeys(fn ($t) => [$t->id => $t->fields])->all(),
        ]);
    }

    public function store(Request $request, string $resource): RedirectResponse
    {
        [$panel, $def, $model] = $this->resolve($request, $resource);

        Gate::authorize('create', $model);

        $data = $request->validate($this->rules($def));
        $this->validasiBerkas($def, $request);

        $record = $def['model']::create($this->lengkapi($def, $data, $request));
        $this->afterSave($record, $def, $request);

        return redirect()
            ->route("panel.{$panel}.resource.index", $resource)
            ->with('status', $def['title'].' berhasil ditambahkan.');
    }

    public function show(Request $request, string $resource, int $record): View
    {
        [$panel, $def] = $this->resolve($request, $resource);

        $row = $def['model']::findOrFail($record);
        Gate::authorize('view', $row);

        return view('panel.resources.show', [
            'panel' => $panel, 'resource' => $resource, 'def' => $def, 'row' => $row,
        ]);
    }

    public function edit(Request $request, string $resource, int $record): View
    {
        [$panel, $def] = $this->resolve($request, $resource);

        $row = $def['model']::findOrFail($record);
        Gate::authorize('update', $row);

        return view('panel.resources.form', [
            'panel' => $panel, 'resource' => $resource, 'def' => $def, 'record' => $row,
            'opsi' => $this->opsi($def),
        ]);
    }

    public function update(Request $request, string $resource, int $record): RedirectResponse
    {
        [$panel, $def] = $this->resolve($request, $resource);

        $row = $def['model']::findOrFail($record);
        Gate::authorize('update', $row);

        $data = $request->validate($this->rules($def));
        $this->validasiBerkas($def, $request);

        $row->update($this->lengkapi($def, $data, $request, $row));
        $this->afterSave($row, $def, $request);

        return redirect()
            ->route("panel.{$panel}.resource.index", $resource)
            ->with('status', $def['title'].' berhasil diperbarui.');
    }

    public function destroy(Request $request, string $resource, int $record): RedirectResponse
    {
        [$panel, $def] = $this->resolve($request, $resource);

        $row = $def['model']::findOrFail($record);
        Gate::authorize('delete', $row);

        $row->delete();

        return redirect()
            ->route("panel.{$panel}.resource.index", $resource)
            ->with('status', $def['title'].' dihapus.');
    }

    /**
     * @return array{0: string, 1: array<string, mixed>, 2: Model}
     */
    private function resolve(Request $request, string $resource): array
    {
        $panel = (string) $request->attributes->get('carik.panel', 'app');
        $def = config("panel.panels.{$panel}.resources.{$resource}");

        abort_if($def === null, 404, 'Resource tidak dikenal pada panel ini.');

        /** @var Model $model */
        $model = app($def['model']);

        return [$panel, $def, $model];
    }

    /**
     * Aturan validasi untuk field non-file.
     *
     * @param  array<string, mixed>  $def
     * @return array<string, string>
     */
    private function rules(array $def): array
    {
        $rules = [];

        foreach ($def['fields'] ?? [] as $name => [$label, $type, $rule]) {
            if ($type === 'file' || $type === 'hidden') {
                continue;
            }

            $rules[$name] = $rule;
        }

        if (is_a($def['model'], \App\Models\SuratKeluar::class, true)) {
            $rules['template_fields'] = ['nullable', 'array'];
        }

        return $rules;
    }

    /**
     * Periksa isi berkas, bukan hanya MIME yang dikirim peramban.
     *
     * Validasi `mimes:pdf` mempercayai tipe dari klien; berkas teks yang
     * dikirim dengan header application/pdf tetap lolos. Di sini tanda tangan
     * berkas (%PDF-) benar-benar dibaca.
     */
    private function berkasSah(\Illuminate\Http\UploadedFile $file, string $aturan): bool
    {
        if (! str_contains($aturan, 'pdf')) {
            return true;
        }

        $handle = fopen($file->getRealPath(), 'rb');
        $kepala = $handle ? (string) fread($handle, 5) : '';
        $handle && fclose($handle);

        return str_starts_with($kepala, '%PDF-');
    }

    /**
     * Tolak berkas yang isinya tidak cocok dengan tipenya.
     *
     * @param  array<string, mixed>  $def
     */
    private function validasiBerkas(array $def, \Illuminate\Http\Request $request): void
    {
        foreach ($def['fields'] ?? [] as $name => [$label, $type, $rule]) {
            if ($type !== 'file' || ! $request->hasFile($name)) {
                continue;
            }

            $file = $request->file($name);

            if (! $file->isValid()) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    $name => 'Berkas gagal diunggah, coba lagi.',
                ]);
            }

            $jenis = self::jenisDiizinkan($def, $name);

            if (! \App\Support\BerkasAman::sah($file, $jenis)) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    $name => \App\Support\BerkasAman::alasan($file, $jenis),
                ]);
            }
        }
    }

    /**
     * Lengkapi data sebelum disimpan: nilai default kolom NOT NULL yang tidak
     * diisi pengguna, berkas lampiran, dan kolom audit.
     *
     * @param  array<string, mixed>  $def
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function lengkapi(array $def, array $data, Request $request, ?Model $existing = null): array
    {
        $fileKey = null;

        foreach ($def['fields'] ?? [] as $name => [$label, $type, $rule]) {
            if ($type === 'file') {
                $fileKey = $name;
            }
        }

        if ($fileKey && $request->hasFile($fileKey)) {
            $file = $request->file($fileKey);

            // Isi berkas diperiksa dari tanda tangannya, bukan dari MIME yang
            // dilaporkan klien. Tanpa ini berkas teks berlabel PDF tetap lolos.
            $jenis = self::jenisDiizinkan($def, $fileKey);
            $isArsip = is_a($def['model'], \App\Models\Arsip::class, true);

            if (! $isArsip && ! \App\Support\BerkasAman::sah($file, $jenis)) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    $fileKey => \App\Support\BerkasAman::alasan($file, $jenis),
                ]);
            }

            $stored = \App\Services\FileEncryptionService::store($file, 'dokumen/'.date('Y/m'));

            $data['file_path'] = $stored['path'];
            $data['mime_type'] = $stored['mime_type'] ?? null;
            $data['original_name'] = $stored['original_name'] ?? $file->getClientOriginalName();
            // Ukuran sebelum & sesudah kompresi, plus hash untuk memeriksa
            // keutuhan berkas saat diunduh kembali.
            $data['file_size'] = self::ukuranBerkas($stored['path']);
            $data['file_size_asli'] = $stored['original_size'] ?? null;
            $data['file_hash'] = self::hashBerkas($stored['path']);

            if (is_a($def['model'], \App\Models\ArsipDigital::class, true)) {
                $data['original_size'] = $stored['original_size'] ?? null;
                $data['is_compressed'] = (bool) ($stored['compressed'] ?? false);
            }
        }

        unset($data[$fileKey ?? '__none__']);

        // Nomor agenda & tanggal diterima wajib oleh skema tetapi boleh
        // dikosongkan pengguna: isi otomatis agar simpan tidak gagal.
        if ($existing === null
            && Schema::hasColumn($def['model']::query()->getModel()->getTable(), 'nomor_agenda')
            && empty($data['nomor_agenda'])) {
            $data['nomor_agenda'] = $this->nomorAgenda();
        }

        if ($existing === null
            && Schema::hasColumn($def['model']::query()->getModel()->getTable(), 'tanggal_diterima')
            && empty($data['tanggal_diterima'])) {
            $data['tanggal_diterima'] = now()->toDateString();
        }


        if (is_a($def['model'], \App\Models\ArsipDigital::class, true)) {
            if ($existing === null && empty($data['file_path'])) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'file' => 'Berkas digital arsip wajib diunggah.',
                ]);
            }

            if (! empty($data['nomor_arsip'])) {
                $duplikat = \App\Models\ArsipDigital::where('nomor_arsip', $data['nomor_arsip'])
                    ->when($existing, fn ($q) => $q->whereKeyNot($existing->id))
                    ->exists();

                if ($duplikat) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'nomor_arsip' => 'Nomor arsip sudah dipakai.',
                    ]);
                }
            }

            $data['tanggal_arsip'] ??= $existing?->tanggal_arsip?->toDateString() ?? now()->toDateString();
            $data['tingkat_perkembangan'] ??= $existing?->tingkat_perkembangan ?? 'Asli';
            $data['sifat_arsip'] ??= $existing?->sifat_arsip ?? 'Biasa';
            $data['status_arsip'] ??= $existing?->status_arsip ?? 'Aktif';

            if ($existing === null) {
                $data['uploaded_by'] ??= $request->user()?->id;
            } else {
                unset($data['uploaded_by']);
            }
        }

        $tabel = $def['model']::query()->getModel()->getTable();

        // ---- Klasifikasi naskah dinas (tata naskah) ----
        if (Schema::hasColumn($tabel, 'kecepatan') && ! empty($data['kecepatan'])) {
            // Tenggat penanganan diturunkan dari kecepatan penyampaian:
            // Amat Segera 24 jam, Segera 48 jam, Biasa 120 jam.
            $data['tenggat'] = \App\Support\SkemaKlasifikasi::tenggat($data['kecepatan'])
                ->toDateTimeString();
        }

        // Surat keluar: kode klasifikasi dicantumkan pada nomor surat
        // (mis. 800.1.2/145/2026). Nomor asli tetap dihormati bila pengguna
        // sudah menuliskannya lengkap.
        if (Schema::hasColumn($tabel, 'kode_fungsi')
            && ! empty($data['kode_fungsi'])
            && is_a($def['model'], \App\Models\SuratKeluar::class, true)
            && ! empty($data['nomor_surat'])
            && \App\Support\SkemaKlasifikasi::pecahNomor((string) $data['nomor_surat']) === null) {

            $tahun = now()->year;
            $urut = \App\Models\SuratKeluar::query()
                ->whereYear('tanggal_surat', $tahun)
                ->count() + 1;

            $data['nomor_surat'] = \App\Support\SkemaKlasifikasi::nomorSuratKeluar(
                $data['kode_fungsi'], $urut, $tahun
            );
        }

        // Penerima naskah wajib berada pada jalur persetujuan pengaju. Tanpa
        // ini staf dapat mengirim surat langsung ke direktur, melewati kepala
        // sub bagian dan kepala bagian.
        if (! empty($data['tujuan_user_id']) && $request->user()) {
            $tujuan = \App\Models\User::find($data['tujuan_user_id']);

            if ($tujuan && ! \App\Support\RantaiPersetujuan::bolehKirimKe($request->user(), $tujuan)) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'tujuan_user_id' => \App\Support\RantaiPersetujuan::alasanPenolakan($request->user(), $tujuan),
                ]);
            }
        }

        // Tahap awal: tanpa ini naskah tidak punya posisi di rantai ACC dan
        // tidak akan pernah muncul di "Menunggu ACC".
        $tabel = $def['model']::query()->getModel()->getTable();

        if ($existing === null && Schema::hasColumn($tabel, 'status_surat_id') && empty($data['status_surat_id'])) {
            $tahap = \App\Models\StatusSurat::query()
                ->whereRaw('lower(nama) = ?', ['review'])
                ->value('id')
                ?? \App\Models\StatusSurat::query()->orderBy('urutan')->value('id');

            // Tahap selalu diisi. Kolom teks `status` TIDAK diisi di sini:
            // tiap model punya kosakata sendiri (surat keluar 'Menunggu TTD',
            // disposisi 'Pending', notulensi 'Draft'), ditangani di blok bawah.
            $data['status_surat_id'] = $tahap;
        }

        // Kolom enum `status` pada surat keluar punya default Draft, tetapi
        // aksi TTE mensyaratkan 'Menunggu TTD' agar tombol tanda tangan muncul.
        if ($existing === null && Schema::hasColumn($tabel, 'status') && empty($data['status'])) {
            // Disposisi punya kosakata status sendiri (Pending/Diterima/Selesai);
            // jangan ditimpa default surat.
            $data['status'] = match (true) {
                is_a($def['model'], \App\Models\SuratKeluar::class, true) => ! empty($data['verifikator_id'] ?? $existing?->verifikator_id) && empty($existing?->verified_at) ? 'Menunggu Verifikasi' : 'Menunggu TTD',
                is_a($def['model'], \App\Models\Disposisi::class, true) => 'Pending',
                is_a($def['model'], \App\Models\Notulensi::class, true) => 'Draft',
                is_a($def['model'], \App\Models\NotaDinas::class, true) => 'Draft',
                is_a($def['model'], \App\Models\BukuTamu::class, true) => 'Menunggu',
                default => 'Diterima',
            };
        }

        // Disposisi: kolom wajib yang tidak diisi pengguna.
        if (is_a($def['model'], \App\Models\Disposisi::class, true)) {
            $pengirim = $existing
                ? \App\Models\User::find($existing->dari_user_id)
                : $request->user();

            if ($existing === null) {
                $data['dari_user_id'] ??= $request->user()?->id;
            } else {
                // Pengirim & step milik disposisi tidak boleh berubah saat
                // penerima memperbarui status/catatan.
                unset($data['dari_user_id'], $data['step']);
            }

            // Wewenang melimpahkan diperiksa service, bukan hanya form.
            $routing = app(\App\Services\DisposisiRoutingService::class);
            $tujuan = \App\Models\User::find($data['kepada_user_id'] ?? $existing?->kepada_user_id ?? 0);

            if ($tujuan && $pengirim && ! $routing->canRouteTo($pengirim, $tujuan)) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'kepada_user_id' => $routing->explainRejection($pengirim, $tujuan)
                        ?? 'Anda tidak berwenang melimpahkan ke pengguna ini.',
                ]);
            }

            if (! empty($data['status'])) {
                if (in_array($data['status'], ['Diterima', 'Dibaca', 'Diproses'], true)
                    && empty($data['dibaca_pada']) && empty($existing?->dibaca_pada)) {
                    $data['dibaca_pada'] = now();
                }

                if ($data['status'] === 'Selesai') {
                    $data['dibaca_pada'] ??= $existing?->dibaca_pada ?? now();
                    $data['selesai_pada'] ??= $existing?->selesai_pada ?? now();
                }
            }
        }

        $tabelModel = $def['model']::query()->getModel()->getTable();

        // Notulensi: status awal + notulis + pembuat.
        if ($existing === null && is_a($def['model'], \App\Models\Notulensi::class, true)) {
            $data['status'] ??= 'Draft';
            $data['notulis_id'] ??= $request->user()?->id;
        }

        // Arsip: kolom wajib yang tidak ada di form.
        if ($existing === null && is_a($def['model'], \App\Models\Arsip::class, true)) {
            $data['tingkat_perkembangan'] ??= 'Asli';
            $data['sifat_arsip'] ??= 'Biasa';
            $data['status_arsip'] ??= 'Aktif';
        }

        // ManualBook: slug otomatis dari judul bila kosong.
        if (is_a($def['model'], \App\Models\ManualBook::class, true)) {
            $judul = $data['title'] ?? $existing?->title ?? 'manual';
            if (empty($data['slug'])) {
                $slug = \Illuminate\Support\Str::slug((string) $judul) ?: 'manual';
            } else {
                $slug = \Illuminate\Support\Str::slug((string) $data['slug']) ?: 'manual';
            }
            $base = $slug;
            $i = 1;
            while (\App\Models\ManualBook::where('slug', $slug)->when($existing, fn ($q) => $q->whereKeyNot($existing->id))->exists()) {
                $slug = $base.'-'.$i++;
            }
            $data['slug'] = $slug;
            $data['order'] ??= 0;
            $data['is_active'] = (bool) ($data['is_active'] ?? $existing?->is_active ?? true);
        }

        // Master tata naskah: kolom aktif wajib terisi meski select dikosongkan.
        if (in_array($def['model'], [
            \App\Models\KodeMasalah::class,
            \App\Models\TingkatKeamanan::class,
            \App\Models\KecepatanNaskah::class,
            \App\Models\JenisNaskah::class,
        ], true)) {
            if (! array_key_exists('aktif', $data) || $data['aktif'] === null) {
                $data['aktif'] = $existing?->aktif ?? true;
            }
        }

        // Agenda: lengkapi pemilik, status, kategori, prioritas, dan waktu selesai.
        if (is_a($def['model'], \App\Models\Splaner::class, true)) {
            if ($existing === null && empty($data['user_id'])) {
                $data['user_id'] = $request->user()?->id;
            }
            $data['status'] ??= $existing?->status ?? 'Dijadwalkan';
            $data['kategori'] ??= $existing?->kategori ?? 'Rapat';
            $data['prioritas'] ??= $existing?->prioritas ?? 'Normal';
            if (! empty($data['start_time']) && empty($data['end_time'])) {
                $data['end_time'] = \Illuminate\Support\Carbon::parse($data['start_time'])->addHour()->toDateTimeString();
            }
        }

        // Delegasi Plh: default aktif bila tidak dipilih.
        if (is_a($def['model'], \App\Models\UserDelegation::class, true)) {
            if (! array_key_exists('is_active', $data) || $data['is_active'] === null) {
                $data['is_active'] = $existing?->is_active ?? true;
            }
        }

        // BukuTamu: waktu kunjungan & status.
        if ($existing === null && is_a($def['model'], \App\Models\BukuTamu::class, true)) {
            $data['waktu_kunjungan'] ??= now();
            $data['status'] ??= 'Menunggu';
        }

        // Surat keluar: terapkan template + variabel isian yang diganti.
        if (is_a($def['model'], \App\Models\SuratKeluar::class, true) && ! empty($data['template_id'])) {
            $template = \App\Models\TemplateSurat::find($data['template_id']);

            if ($template) {
                $inputFields = $request->input('template_fields', []);
                $inputFields = is_array($inputFields) ? $inputFields : [];
                $oldValues = $existing?->data_template ?? [];
                $values = [];

                foreach ($template->fields as $field) {
                    $k = $field['key'] ?? null;
                    if (! $k) {
                        continue;
                    }
                    $values[$k] = trim((string) ($inputFields[$k] ?? $oldValues[$k] ?? ''));
                }

                $data['data_template'] = $values;

                if (trim((string) $template->content) !== '') {
                    $isi = (string) ($data['isi_surat'] ?? $existing?->isi_surat ?? '');
                    $penandaId = $data['penandatangan_id'] ?? $existing?->penandatangan_id;
                    $penanda = $penandaId ? \App\Models\User::find($penandaId)?->name : '';
                    $tanggal = ! empty($data['tanggal_surat'])
                        ? \Illuminate\Support\Carbon::parse($data['tanggal_surat'])->translatedFormat('d F Y')
                        : '';
                    $tembusan = $data['tembusan'] ?? $existing?->tembusan ?? '';
                    if (is_array($tembusan)) {
                        $tembusan = implode(', ', $tembusan);
                    }

                    $repl = [];
                    foreach (array_merge([
                        'nomor_surat' => $data['nomor_surat'] ?? $existing?->nomor_surat ?? '',
                        'tujuan' => $data['tujuan'] ?? $existing?->tujuan ?? '',
                        'perihal' => $data['perihal'] ?? $existing?->perihal ?? '',
                        'sifat' => $data['sifat'] ?? $existing?->sifat ?? '',
                        'isi_surat' => $isi,
                        'tanggal' => $tanggal,
                        'tempat' => \App\Services\SettingsService::get('company_address', ''),
                        'penandatangan' => $penanda,
                        'tembusan' => (string) $tembusan,
                    ], $values) as $key => $val) {
                        $repl['['.$key.']'] = (string) $val;
                    }

                    $data['isi_surat'] = strtr($template->content, $repl);
                }
            }
        }

        // Penandatangan harus punya kunci TTE, kalau tidak surat tidak akan
        // pernah bisa ditandatangani dan pengguna tidak tahu sebabnya.
        if (! empty($data['penandatangan_id'])) {
            $penanda = \App\Models\User::find($data['penandatangan_id']);

            if ($penanda && empty($penanda->signature_private_key)) {
                \App\Services\DigitalSignatureService::generateKeyPair($penanda);
            }
        }

        $user = $request->user();

        foreach (['created_by', 'updated_by'] as $kolom) {
            if ($existing !== null && $kolom === 'created_by') {
                continue;
            }

            if (Schema::hasColumn($def['model']::query()->getModel()->getTable(), $kolom)) {
                $data[$kolom] = $user?->id;
            }
        }

        return $data;
    }


    /**
     * Efek samping setelah simpan: tautkan tembusan ke akun, dan hasilkan
     * dokumen DOCX mail-merge bila template surat keluar memiliki file DOCX.
     */
    private function afterSave(Model $record, array $def, Request $request): void
    {
        $tabel = $record->getTable();

        if (Schema::hasColumn($tabel, 'tembusan') && method_exists($record, 'tembusanUsers')) {
            $baru = \App\Support\TembusanSync::sync($record, $record->tembusan);

            if ($baru !== []) {
                $panel = (string) $request->attributes->get('carik.panel', 'app');
                $url = route("panel.{$panel}.resource.show", [request()->route('resource'), $record->getKey()]);
                \App\Support\Notify::send($baru, 'Tembusan Naskah',
                    "Anda ditambahkan sebagai tembusan **{$def['title']}**.", 'info', $url);
            }
        }

        if ($record instanceof \App\Models\SuratKeluar
            && $record->template
            && $record->template->file_path) {

            $plain = \App\Services\FileEncryptionService::decrypt($record->template->file_path);
            $plain = $plain === null ? '' : $plain;

            $penanda = $record->penandatangan_id ? \App\Models\User::find($record->penandatangan_id)?->name : '';
            $tanggal = $record->tanggal_surat ? \Illuminate\Support\Carbon::parse($record->tanggal_surat)->translatedFormat('d F Y') : '';
            $tembusan = is_array($record->tembusan) ? implode(', ', $record->tembusan) : (string) $record->tembusan;

            $map = array_merge([
                'nomor_surat' => (string) $record->nomor_surat,
                'tujuan' => (string) $record->tujuan,
                'perihal' => (string) $record->perihal,
                'sifat' => (string) $record->sifat,
                'isi_surat' => (string) $record->isi_surat,
                'tanggal' => $tanggal,
                'tempat' => (string) \App\Services\SettingsService::get('company_address', ''),
                'penandatangan' => (string) $penanda,
                'tembusan' => $tembusan,
            ], array_map(fn ($v) => (string) $v, $record->data_template ?? []));

            $merged = \App\Services\DocxTemplateService::merge($plain, $map);

            if ($merged !== null) {
                $stored = \App\Services\FileEncryptionService::storeContent(
                    $merged,
                    'surat-'.$record->id.'.docx',
                    'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                    'dokumen/'.date('Y/m'),
                );
                $record->forceFill(['dokumen_template_path' => $stored['path']])->saveQuietly();
            }
        }
    }

    private function nomorAgenda(): string
    {
        $urut = \App\Models\SuratMasuk::query()->whereDate('created_at', today())->count() + 1;

        return 'AG-'.now()->format('Ymd').'-'.str_pad((string) $urut, 3, '0', STR_PAD_LEFT);
    }

    /**
     * Opsi untuk field bertipe select/user.
     *
     * @param  array<string, mixed>  $def
     * @return array<string, array<int, mixed>>
     */
    /**
     * Jenis berkas yang diizinkan menurut aturan validasi field tersebut.
     *
     * @return array<int, string>
     */
    private static function jenisDiizinkan(array $def, string $fileKey): array
    {
        $rule = (string) ($def['fields'][$fileKey][2] ?? '');

        if (preg_match('/mimes:([a-z0-9,]+)/i', $rule, $m)) {
            return array_map('trim', explode(',', strtolower($m[1])));
        }

        // Arsip boleh apa saja yang wajar disimpan; tetap menolak skrip.
        return ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx', 'xls', 'xlsx', 'zip'];
    }

    /** Ukuran berkas tersimpan (setelah enkripsi/kompresi). */
    private static function ukuranBerkas(string $path): ?int
    {
        try {
            return \Illuminate\Support\Facades\Storage::exists($path)
                ? \Illuminate\Support\Facades\Storage::size($path)
                : null;
        } catch (\Throwable) {
            return null;
        }
    }

    /** SHA-256 isi berkas terkecil (terenkripsi) untuk verifikasi keutuhan. */
    private static function hashBerkas(string $path): ?string
    {
        try {
            return \Illuminate\Support\Facades\Storage::exists($path)
                ? hash('sha256', \Illuminate\Support\Facades\Storage::get($path))
                : null;
        } catch (\Throwable) {
            return null;
        }
    }

    private function opsi(array $def): array
    {
        $hasil = [];
        $pengguna = request()->user();

        foreach ($def['fields'] ?? [] as $name => $f) {
            $type = $f[1] ?? 'text';

            if ($type === 'user') {
                // Daftar penerima dibatasi ke jalur persetujuan pengguna ini.
                // Sebelumnya seluruh pegawai ditawarkan, sehingga staf bisa
                // memilih direktur dan melompati atasannya.
                if ($pengguna && $name === 'tujuan_user_id') {
                    $jalur = \App\Support\RantaiPersetujuan::pilihanPenerima($pengguna);
                    $hasil[$name] = collect($jalur)->mapWithKeys(fn ($x) => [$x['id'] => $x['label']])->all();
                } else {
                    $hasil[$name] = \App\Models\User::query()
                        ->orderBy('name')
                        ->pluck('name', 'id')
                        ->all();
                }
            } elseif ($type === 'klasifikasi') {
                $hasil[$name] = \App\Models\KlasifikasiArsip::query()
                    ->orderBy('kode')
                    ->get()
                    ->mapWithKeys(fn ($k) => [$k->id => $k->kode.' — '.$k->nama])
                    ->all();
            } elseif ($type === 'master') {
                // Nilai master diambil SAAT RUNTIME. Config tidak boleh menyentuh
                // database karena dimuat sebelum koneksi siap.
                $hasil[$name] = match ($name) {
                    'kode_fungsi' => \App\Support\SkemaKlasifikasi::opsiFungsi(),
                    'jenis_naskah' => \App\Support\SkemaKlasifikasi::opsiJenisNaskah(),
                    'keamanan' => \App\Support\SkemaKlasifikasi::opsiKeamanan(),
                    'kecepatan' => \App\Support\SkemaKlasifikasi::opsiKecepatan(),
                    default => [],
                };
            } elseif ($name === 'kategori_nota_dinas_id') {
                // Daftar kategori nota dinas (DPB/BPU/Laporan Kerja) dari master.
                $hasil[$name] = \App\Models\KategoriNotaDinas::query()
                    ->where('aktif', true)
                    ->orderBy('kode')
                    ->get()
                    ->mapWithKeys(fn ($k) => [$k->id => $k->kode.' — '.$k->name])
                    ->all();
            } elseif ($type === 'surat') {
                $hasil[$name] = \App\Models\SuratMasuk::query()
                    ->orderByDesc('created_at')
                    ->limit(200)
                    ->get()
                    ->mapWithKeys(fn ($s) => [$s->id => $s->nomor_surat.' — '.$s->perihal])
                    ->all();
            } elseif ($name === 'template_id') {
                $hasil[$name] = \App\Models\TemplateSurat::query()
                    ->where('aktif', true)
                    ->orderBy('kategori')
                    ->orderBy('name')
                    ->get()
                    ->mapWithKeys(fn ($t) => [$t->id => $t->name.' — '.$t->kategori_label])
                    ->all();
            } elseif ($type === 'select' && is_array($f[3] ?? null)) {
                $hasil[$name] = $f[3];
            }
        }

        return $hasil;
    }
}
