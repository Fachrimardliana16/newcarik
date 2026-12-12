<?php

namespace Database\Seeders;

use App\Models\JadwalRetensiArsip;
use App\Models\KategoriNotaDinas;
use App\Models\KlasifikasiArsip;
use Illuminate\Database\Seeder;

/**
 * Master kategori & jadwal retensi arsip sesuai aturan hukum.
 *
 * Rujukan:
 *  - UU No. 43 Tahun 2009 tentang Kearsipan, Pasal 48 ayat (1): pencipta arsip
 *    wajib memiliki Jadwal Retensi Arsip (JRA).
 *  - Perka ANRI No. 13 Tahun 2014, Pasal 5 ayat (3): pola retensi ditentukan
 *    oleh nilai guna arsip —
 *      · 2 tahun  → nilai guna administrasi
 *      · 5 tahun  → nilai guna hukum, informasi, dan teknologi
 *      · 10 tahun → pertanggungjawaban keuangan, catatan keuangan,
 *                   bukti pembukuan, dan data pendukung administrasi keuangan
 *    Retensi dipecah menjadi masa AKTIF (di unit pengolah) dan INAKTIF
 *    (di unit kearsipan), lalu diberi nasib akhir: Musnah / Dinilai Kembali /
 *    Permanen.
 *  - Pedoman Penyusutan Arsip BUMN/BUMD (ANRI): arsip beretensi ≥ 10 tahun
 *    yang akan dimusnahkan memerlukan pertimbangan Kepala ANRI.
 */
class MasterKategoriSeeder extends Seeder
{
    /**
     * Pola retensi baku per nilai guna.
     *
     * @var array<string, array{aktif: int, inaktif: int, total: int, dasar: string}>
     */
    public const POLA = [
        'administrasi' => [
            'aktif' => 1, 'inaktif' => 1, 'total' => 2,
            'dasar' => 'Perka ANRI 13/2014 Pasal 5 ayat (3) huruf a — nilai guna administrasi',
        ],
        'hukum' => [
            'aktif' => 2, 'inaktif' => 3, 'total' => 5,
            'dasar' => 'Perka ANRI 13/2014 Pasal 5 ayat (3) huruf b — nilai guna hukum, informasi, teknologi',
        ],
        'keuangan' => [
            'aktif' => 2, 'inaktif' => 8, 'total' => 10,
            'dasar' => 'Perka ANRI 13/2014 Pasal 5 ayat (3) huruf c — pertanggungjawaban keuangan',
        ],
        'permanen' => [
            'aktif' => 5, 'inaktif' => 0, 'total' => 0,
            'dasar' => 'Perka ANRI 13/2014 — bernilai guna kesejarahan, dipermanenkan',
        ],
    ];

    /**
     * Klasifikasi arsip beserta nilai guna & nasib akhirnya.
     *
     * @var array<int, array{kode: string, nama: string, nilai: string, nasib: string, ket?: string}>
     */
    public const KLASIFIKASI = [
        // ---- Persuratan (nilai guna hukum → 5 tahun)
        ['kode' => 'SM', 'nama' => 'Surat Masuk', 'nilai' => 'hukum', 'nasib' => 'Musnah',
         'ket' => 'Surat masuk yang telah didisposisi dan selesai ditindaklanjuti'],
        ['kode' => 'SK', 'nama' => 'Surat Keluar', 'nilai' => 'hukum', 'nasib' => 'Musnah',
         'ket' => 'Naskah dinas keluar beserta lampirannya'],
        ['kode' => 'ND', 'nama' => 'Nota Dinas', 'nilai' => 'hukum', 'nasib' => 'Musnah',
         'ket' => 'Nota dinas antar unit'],
        ['kode' => 'TM', 'nama' => 'Tembusan dan Distribusi', 'nilai' => 'administrasi', 'nasib' => 'Musnah'],

        // ---- Keuangan (10 tahun)
        ['kode' => 'DPB', 'nama' => 'Daftar Permintaan Barang (DPB)', 'nilai' => 'keuangan', 'nasib' => 'Musnah',
         'ket' => 'Bukti permintaan pengadaan barang, bagian dari bukti pembukuan'],
        ['kode' => 'BPU', 'nama' => 'Bukti Permintaan Uang (BPU)', 'nilai' => 'keuangan', 'nasib' => 'Musnah',
         'ket' => 'Bukti pengeluaran/permintaan uang, bagian dari bukti pembukuan'],

        // ---- Laporan & rapat
        ['kode' => 'LK', 'nama' => 'Laporan Kerja', 'nilai' => 'hukum', 'nasib' => 'Musnah',
         'ket' => 'Laporan pelaksanaan tugas dan kegiatan unit'],
        ['kode' => 'NR', 'nama' => 'Notulensi Rapat', 'nilai' => 'hukum', 'nasib' => 'Musnah',
         'ket' => 'Notula rapat beserta daftar hadir dan dokumentasi'],
        ['kode' => 'BT', 'nama' => 'Buku Tamu', 'nilai' => 'administrasi', 'nasib' => 'Musnah'],

        // ---- Kebijakan (permanen)
        ['kode' => 'KEP', 'nama' => 'Surat Keputusan / Kebijakan', 'nilai' => 'permanen', 'nasib' => 'Permanen',
         'ket' => 'Keputusan pimpinan bernilai kesejarahan dan pertanggungjawaban'],
        ['kode' => 'ADM', 'nama' => 'Dokumen Administrasi Umum', 'nilai' => 'administrasi', 'nasib' => 'Dinilai Kembali'],
    ];

    /**
     * Kategori nota dinas (permintaan #5).
     *
     * @var array<int, array{kode: string, name: string, nilai: string, klas: string, ket: string}>
     */
    public const KATEGORI_NOTA = [
        ['kode' => 'DPB', 'name' => 'Daftar Permintaan Barang', 'nilai' => 'keuangan', 'klas' => 'DPB',
         'ket' => 'Permintaan pengadaan/pemenuhan barang, dapat diajukan individu maupun bagian'],
        ['kode' => 'BPU', 'name' => 'Bukti Permintaan Uang', 'nilai' => 'keuangan', 'klas' => 'BPU',
         'ket' => 'Permintaan pencairan/pengeluaran uang beserta rinciannya'],
        ['kode' => 'LAP', 'name' => 'Laporan Kerja', 'nilai' => 'hukum', 'klas' => 'LK',
         'ket' => 'Laporan pelaksanaan pekerjaan individu atau bagian'],
        ['kode' => 'NDM', 'name' => 'Nota Dinas Umum', 'nilai' => 'hukum', 'klas' => 'ND',
         'ket' => 'Nota dinas selain DPB/BPU/Laporan Kerja'],
    ];

    public function run(): void
    {
        foreach (self::KLASIFIKASI as $k) {
            $pola = self::POLA[$k['nilai']];

            $klasifikasi = KlasifikasiArsip::firstOrCreate(
                ['kode' => $k['kode']],
                [
                    'nama' => $k['nama'],
                    'level' => 1,
                    'keterangan' => $k['ket'] ?? null,
                    'nilai_guna' => $k['nilai'],
                    'retensi_aktif' => $pola['aktif'],
                    'retensi_inaktif' => $pola['inaktif'],
                    'nasib_akhir' => $k['nasib'],
                    'dasar_hukum' => $pola['dasar'],
                ]
            );

            // Tahap lama mungkin dibuat dengan kolom kosong — lengkapi tanpa
            // menimpa data yang sudah diisi manual oleh admin.
            $klasifikasi->fill([
                'nilai_guna' => $klasifikasi->nilai_guna ?: $k['nilai'],
                'retensi_aktif' => $klasifikasi->retensi_aktif ?? $pola['aktif'],
                'retensi_inaktif' => $klasifikasi->retensi_inaktif ?? $pola['inaktif'],
                'nasib_akhir' => $klasifikasi->nasib_akhir ?: $k['nasib'],
                'dasar_hukum' => $klasifikasi->dasar_hukum ?: $pola['dasar'],
            ])->saveQuietly();

            JadwalRetensiArsip::updateOrCreate(
                ['klasifikasi_arsip_id' => $klasifikasi->id],
                [
                    'retensi_aktif' => $pola['aktif'],
                    'retensi_inaktif' => $pola['inaktif'],
                    'keterangan_penyusutan' => $k['nasib'],
                    'dasar_hukum' => $pola['dasar'],
                ]
            );
        }

        // Klasifikasi yang dibuat admin belakangan juga harus punya JRA.
        foreach (KlasifikasiArsip::all() as $k) {
            if (JadwalRetensiArsip::where('klasifikasi_arsip_id', $k->id)->exists()) {
                continue;
            }

            $pola = self::POLA[$k->nilai_guna ?? 'administrasi'] ?? self::POLA['administrasi'];

            JadwalRetensiArsip::create([
                'klasifikasi_arsip_id' => $k->id,
                'retensi_aktif' => $k->retensi_aktif ?? $pola['aktif'],
                'retensi_inaktif' => $k->retensi_inaktif ?? $pola['inaktif'],
                'keterangan_penyusutan' => $k->nasib_akhir ?? 'Musnah',
                'dasar_hukum' => $k->dasar_hukum ?? $pola['dasar'],
            ]);
        }

        foreach (self::KATEGORI_NOTA as $n) {
            KategoriNotaDinas::updateOrCreate(
                ['kode' => $n['kode']],
                [
                    'name' => $n['name'],
                    'description' => $n['ket'],
                    'nilai_guna' => $n['nilai'],
                    'klasifikasi_kode' => $n['klas'],
                    'aktif' => true,
                ]
            );
        }
    }
}
