<?php

namespace App\Support;

/**
 * Skema klasifikasi naskah dinas — rujukan tata naskah dinas instansi.
 *
 * Empat sumbu yang berdiri sendiri dan TIDAK boleh dicampur:
 *
 *  1. KODE MASALAH (fungsi) — primer → sekunder → tersier.
 *     Fasilitatif adalah penunjang; substantif adalah tugas pokok instansi.
 *     Surat masuk dan surat keluar memakai skema yang SAMA.
 *
 *  2. TINGKAT KEAMANAN — SR / R / T-K / B. Menentukan siapa boleh membaca.
 *
 *  3. KECEPATAN PENYAMPAIAN — Amat Segera (24 jam), Segera (2×24 jam),
 *     Biasa (5 hari kerja). Menentukan tenggat penanganan.
 *
 *  4. JENIS NASKAH DINAS — arahan, korespondensi (internal/eksternal), khusus.
 *
 * Perlakuan:
 *  - Surat keluar: kode klasifikasi dicantumkan pada nomor surat
 *    (contoh 800.1.2/145/2026) plus label keamanan/urgensi.
 *  - Surat masuk: nomor asli pengirim DIPERTAHANKAN, lalu diberi kode
 *    klasifikasi instansi penerima pada disposisi/agenda.
 */
class SkemaKlasifikasi
{
    /**
     * Kode masalah fasilitatif (penunjang).
     *
     * @var array<string, array{kode: string, nama: string, keterangan: string}>
     */
    public const FUNGSI = [
        'HK' => ['kode' => 'HK/000', 'nama' => 'Hukum / Umum', 'keterangan' => 'Peraturan, keputusan, perjanjian, surat kuasa'],
        'PR' => ['kode' => 'PR/050', 'nama' => 'Perencanaan', 'keterangan' => 'Rencana kerja, program, evaluasi kinerja'],
        'OT' => ['kode' => 'OT/060', 'nama' => 'Organisasi & Tata Laksana', 'keterangan' => 'Struktur, uraian tugas, SOP, ketatalaksanaan'],
        'PL' => ['kode' => 'PL/020', 'nama' => 'Perlengkapan / Aset', 'keterangan' => 'Pengadaan, inventaris, pemeliharaan aset'],
        'HM' => ['kode' => 'HM/480', 'nama' => 'Hubungan Masyarakat', 'keterangan' => 'Publikasi, dokumentasi, hubungan eksternal'],
        'PW' => ['kode' => 'PW/700', 'nama' => 'Pengawasan', 'keterangan' => 'Audit, pemeriksaan, pengawasan internal'],
        'KP' => ['kode' => 'KP/800', 'nama' => 'Kepegawaian', 'keterangan' => 'Kepegawaian, mutasi, cuti, penilaian kinerja'],
        'KU' => ['kode' => 'KU/900', 'nama' => 'Keuangan', 'keterangan' => 'Anggaran, pembukuan, pertanggungjawaban keuangan'],
    ];

    /**
     * Tingkat keamanan.
     *
     * @var array<string, array{kode: string, nama: string, akibat: string, bobot: int}>
     */
    public const KEAMANAN = [
        'SR' => ['kode' => 'SR', 'nama' => 'Sangat Rahasia', 'bobot' => 4,
                 'akibat' => 'Fatal bagi negara/instansi bila terbuka'],
        'R' => ['kode' => 'R', 'nama' => 'Rahasia', 'bobot' => 3,
                'akibat' => 'Merugikan/menghambat instansi bila terbuka'],
        'TK' => ['kode' => 'TK', 'nama' => 'Terbatas / Konfidensial', 'bobot' => 2,
                 'akibat' => 'Khusus pejabat/unit berwenang'],
        'B' => ['kode' => 'B', 'nama' => 'Biasa / Terbuka', 'bobot' => 1,
                'akibat' => 'Umum/publik'],
    ];

    /**
     * Kecepatan penyampaian beserta tenggatnya (jam).
     *
     * @var array<string, array{kode: string, nama: string, jam: int, keterangan: string}>
     */
    public const KECEPATAN = [
        'AMAT_SEGERA' => ['kode' => 'Amat Segera', 'nama' => 'Amat Segera / Kilat', 'jam' => 24,
                          'keterangan' => 'Maksimal 24 jam (hari yang sama)'],
        'SEGERA' => ['kode' => 'Segera', 'nama' => 'Segera', 'jam' => 48,
                     'keterangan' => 'Maksimal 2 × 24 jam'],
        'BIASA' => ['kode' => 'Biasa', 'nama' => 'Biasa', 'jam' => 120,
                    'keterangan' => 'Antrean normal (maksimal 5 hari kerja)'],
    ];

    /**
     * Jenis naskah dinas.
     *
     * @var array<string, array{nama: string, kelompok: string, keterangan: string}>
     */
    public const JENIS_NASKAH = [
        // Arahan — mengikat/mengatur.
        'peraturan' => ['nama' => 'Peraturan', 'kelompok' => 'Arahan', 'keterangan' => 'Aturan mengikat'],
        'sk' => ['nama' => 'Surat Keputusan', 'kelompok' => 'Arahan', 'keterangan' => 'Keputusan pimpinan'],
        'pedoman' => ['nama' => 'Pedoman', 'kelompok' => 'Arahan', 'keterangan' => 'Petunjuk pelaksanaan'],
        'instruksi' => ['nama' => 'Instruksi', 'kelompok' => 'Arahan', 'keterangan' => 'Perintah pelaksanaan'],
        'sop' => ['nama' => 'SOP', 'kelompok' => 'Arahan', 'keterangan' => 'Prosedur tetap'],
        'surat-edaran' => ['nama' => 'Surat Edaran', 'kelompok' => 'Arahan', 'keterangan' => 'Pemberitahuan massal'],

        // Korespondensi internal.
        'nota-dinas' => ['nama' => 'Nota Dinas', 'kelompok' => 'Korespondensi Internal', 'keterangan' => 'Antar unit dalam instansi'],
        'memorandum' => ['nama' => 'Memorandum', 'kelompok' => 'Korespondensi Internal', 'keterangan' => 'Catatan internal'],
        'disposisi' => ['nama' => 'Disposisi', 'kelompok' => 'Korespondensi Internal', 'keterangan' => 'Lempar tugas antar pejabat'],

        // Korespondensi eksternal.
        'surat-dinas' => ['nama' => 'Surat Dinas', 'kelompok' => 'Korespondensi Eksternal', 'keterangan' => 'Kepada pihak luar'],
        'undangan' => ['nama' => 'Undangan', 'kelompok' => 'Korespondensi Eksternal', 'keterangan' => 'Memanggil/mengundang kegiatan'],

        // Khusus.
        'mou' => ['nama' => 'Perjanjian / MoU', 'kelompok' => 'Khusus', 'keterangan' => 'Kerja sama'],
        'surat-kuasa' => ['nama' => 'Surat Kuasa', 'kelompok' => 'Khusus', 'keterangan' => 'Pelimpahan wewenang'],
        'berita-acara' => ['nama' => 'Berita Acara', 'kelompok' => 'Khusus', 'keterangan' => 'Rekaman kejadian'],
        'surat-keterangan' => ['nama' => 'Surat Keterangan', 'kelompok' => 'Khusus', 'keterangan' => 'Menerangkan suatu hal'],
        'laporan' => ['nama' => 'Laporan', 'kelompok' => 'Khusus', 'keterangan' => 'Hasil pekerjaan'],
        'telaahan-staf' => ['nama' => 'Telaahan Staf', 'kelompok' => 'Khusus', 'keterangan' => 'Kajian untuk keputusan'],
    ];

    /**
     * Susun nomor surat keluar dengan kode klasifikasi.
     *
     * Bentuk: KODE/NOMOR/TAHUN — mis. 800.1.2/145/2026
     */
    public static function nomorSuratKeluar(string $kodeFungsi, string|int $nomorUrut, ?int $tahun = null): string
    {
        $tahun ??= (int) now()->year;

        return $kodeFungsi.'/'.$nomorUrut.'/'.$tahun;
    }

    /**
     * Pecah nomor surat kembali menjadi kode, nomor urut, dan tahun.
     *
     * @return array{kode: string, nomor: string, tahun: string}|null
     */
    public static function pecahNomor(string $nomor): ?array
    {
        if (! preg_match('#^(.+?)/([0-9A-Za-z\.\-]+)/(\d{4})$#', trim($nomor), $m)) {
            return null;
        }

        return ['kode' => $m[1], 'nomor' => $m[2], 'tahun' => $m[3]];
    }

    /**
     * Tenggat penanganan berdasarkan kecepatan penyampaian.
     */
    public static function tenggat(string $kecepatan, ?\Illuminate\Support\Carbon $dari = null): ?\Illuminate\Support\Carbon
    {
        $jam = self::jamKecepatan($kecepatan);

        return $jam === null ? null : ($dari ?? now())->copy()->addHours($jam);
    }

    /**
     * Pilihan untuk formulir — DIBACA DARI TABEL MASTER.
     *
     * Konstanta di atas hanya dipakai sebagai cadangan bila tabel master belum
     * terisi (mis. saat migrasi baru berjalan), supaya formulir tidak kosong.
     *
     * @return array<string, string>
     */
    public static function opsiFungsi(): array
    {
        $baris = \App\Models\KodeMasalah::query()
            ->where('aktif', true)->orderBy('urutan')->pluck('kode', 'kode');

        return $baris->isNotEmpty()
            ? \App\Models\KodeMasalah::query()->where('aktif', true)->orderBy('urutan')
                ->get()->mapWithKeys(fn ($r) => [$r->kode => $r->label])->all()
            : collect(self::FUNGSI)->mapWithKeys(fn ($f) => [$f['kode'] => $f['kode'].' — '.$f['nama']])->all();
    }

    /** @return array<string, string> */
    public static function opsiKeamanan(): array
    {
        $ada = \App\Models\TingkatKeamanan::query()->where('aktif', true)->exists();

        return $ada
            ? \App\Models\TingkatKeamanan::query()->where('aktif', true)->orderByDesc('bobot')
                ->get()->mapWithKeys(fn ($r) => [$r->kode => $r->label])->all()
            : collect(self::KEAMANAN)->mapWithKeys(fn ($k) => [$k['kode'] => $k['kode'].' — '.$k['nama']])->all();
    }

    /** @return array<string, string> */
    public static function opsiKecepatan(): array
    {
        $ada = \App\Models\KecepatanNaskah::query()->where('aktif', true)->exists();

        return $ada
            ? \App\Models\KecepatanNaskah::query()->where('aktif', true)->orderBy('urutan')
                ->get()->mapWithKeys(fn ($r) => [$r->kode => $r->label])->all()
            : collect(self::KECEPATAN)->mapWithKeys(fn ($k) => [$k['nama'] => $k['nama'].' — '.$k['keterangan']])->all();
    }

    /** @return array<string, string> */
    public static function opsiJenisNaskah(): array
    {
        $ada = \App\Models\JenisNaskah::query()->where('aktif', true)->exists();

        return $ada
            ? \App\Models\JenisNaskah::query()->where('aktif', true)->orderBy('urutan')
                ->get()->mapWithKeys(fn ($r) => [$r['kode'] => $r->label])->all()
            : collect(self::JENIS_NASKAH)->mapWithKeys(fn ($j) => [$j['nama'] => $j['nama'].' ('.$j['kelompok'].')'])->all();
    }

    /**
     * Tenggat dari tabel master kecepatan (jam), dengan cadangan konstanta.
     */
    public static function jamKecepatan(string $kode): ?int
    {
        $jam = \App\Models\KecepatanNaskah::query()->where('kode', $kode)->value('jam');

        return $jam ?? (self::KECEPATAN[$kode]['jam'] ?? null);
    }
}
