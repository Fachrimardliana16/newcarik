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
    public function index(Request $request, string $resource): View
    {
        [$panel, $def, $model] = $this->resolve($request, $resource);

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

                default => null,
            };
        }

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
                ->keys()->take(3)->all();

            $query->where(function ($q) use ($kolom, $search) {
                foreach ($kolom as $k) {
                    if (str_contains($k, '.')) {
                        continue;
                    }
                    $q->orWhere($k, 'like', '%'.$search.'%');
                }
            });
        }

        if (($status = $request->query('status')) && Schema::hasColumn($model->getTable(), 'status_surat_id')) {
            $query->whereHas('statusSurat', fn ($q) => $q->where('nama', $status));
        }

        foreach (['dari' => '>=', 'sampai' => '<='] as $param => $op) {
            $tanggal = $request->query($param);

            if (! $tanggal) {
                continue;
            }

            $kolomTanggal = collect(['tanggal_surat', 'tanggal', 'waktu_kunjungan', 'start_time', 'created_at'])
                ->first(fn ($c) => Schema::hasColumn($model->getTable(), $c));

            if ($kolomTanggal) {
                $query->whereDate($kolomTanggal, $op, $tanggal);
            }
        }

        return view('panel.resources.index', [
            'panel' => $panel,
            'resource' => $resource,
            'def' => $def,
            'rows' => $query->latest()->paginate(20)->withQueryString(),
            'search' => $search,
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
        ]);
    }

    public function store(Request $request, string $resource): RedirectResponse
    {
        [$panel, $def, $model] = $this->resolve($request, $resource);

        Gate::authorize('create', $model);

        $data = $request->validate($this->rules($def));
        $this->validasiBerkas($def, $request);

        $record = $def['model']::create($this->lengkapi($def, $data, $request));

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

        $row->update($this->lengkapi($def, $data, $request));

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

            if (! $this->berkasSah($file, (string) $rule)) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    $name => 'Isi berkas bukan PDF yang sah.',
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
    private function lengkapi(array $def, array $data, Request $request): array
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
        }

        unset($data[$fileKey ?? '__none__']);

        // Nomor agenda & tanggal diterima wajib oleh skema tetapi boleh
        // dikosongkan pengguna: isi otomatis agar simpan tidak gagal.
        if (Schema::hasColumn($def['model']::query()->getModel()->getTable(), 'nomor_agenda')
            && empty($data['nomor_agenda'])) {
            $data['nomor_agenda'] = $this->nomorAgenda();
        }

        if (Schema::hasColumn($def['model']::query()->getModel()->getTable(), 'tanggal_diterima')
            && empty($data['tanggal_diterima'])) {
            $data['tanggal_diterima'] = now()->toDateString();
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

        if (Schema::hasColumn($tabel, 'status_surat_id') && empty($data['status_surat_id'])) {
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
        if (Schema::hasColumn($tabel, 'status') && empty($data['status'])) {
            // Disposisi punya kosakata status sendiri (Pending/Diterima/Selesai);
            // jangan ditimpa default surat.
            $data['status'] = match (true) {
                is_a($def['model'], \App\Models\SuratKeluar::class, true) => 'Menunggu TTD',
                is_a($def['model'], \App\Models\Disposisi::class, true) => 'Pending',
                is_a($def['model'], \App\Models\Notulensi::class, true) => 'Draft',
                is_a($def['model'], \App\Models\BukuTamu::class, true) => 'Menunggu',
                default => 'Diterima',
            };
        }

        // Disposisi: kolom wajib yang tidak diisi pengguna.
        if (is_a($def['model'], \App\Models\Disposisi::class, true)) {
            $data['dari_user_id'] ??= $request->user()?->id;
            $data['step'] ??= 1;

            // Wewenang melimpahkan diperiksa service, bukan hanya form.
            $routing = app(\App\Services\DisposisiRoutingService::class);
            $tujuan = \App\Models\User::find($data['kepada_user_id'] ?? 0);

            if ($tujuan && ! $routing->canRouteTo($request->user(), $tujuan)) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'kepada_user_id' => $routing->explainRejection($request->user(), $tujuan)
                        ?? 'Anda tidak berwenang melimpahkan ke pengguna ini.',
                ]);
            }
        }

        $tabelModel = $def['model']::query()->getModel()->getTable();

        // Notulensi: status awal + notulis + pembuat.
        if (is_a($def['model'], \App\Models\Notulensi::class, true)) {
            $data['status'] ??= 'Draft';
            $data['notulis_id'] ??= $request->user()?->id;
        }

        // Arsip: kolom wajib yang tidak ada di form.
        if (is_a($def['model'], \App\Models\Arsip::class, true)) {
            $data['tingkat_perkembangan'] ??= 'Asli';
            $data['sifat_arsip'] ??= 'Biasa';
            $data['status_arsip'] ??= 'Aktif';
        }

        // BukuTamu: waktu kunjungan & status.
        if (is_a($def['model'], \App\Models\BukuTamu::class, true)) {
            $data['waktu_kunjungan'] ??= now();
            $data['status'] ??= 'Menunggu';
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
            if (Schema::hasColumn($def['model']::query()->getModel()->getTable(), $kolom)) {
                $data[$kolom] = $user?->id;
            }
        }

        return $data;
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
            } elseif ($type === 'select' && is_array($f[3] ?? null)) {
                $hasil[$name] = $f[3];
            }
        }

        return $hasil;
    }
}
