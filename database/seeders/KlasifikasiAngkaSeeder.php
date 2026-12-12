<?php

namespace Database\Seeders;

use App\Models\JenisNaskah;
use App\Models\KodeMasalah;
use Illuminate\Database\Seeder;

/**
 * Koreksi master klasifikasi sesuai aturan angka primer.
 *
 * Sebelumnya kode ditulis bergaya huruf (HK/000, KU/900). Aturan yang benar
 * memakai KODE ANGKA murni dengan urutan primer → sekunder → tersier:
 *
 *   Fasilitatif (penunjang):
 *     000  Umum / Hukum / Perlengkapan / Perencanaan / Ortala
 *     400  Kemasyarakatan / Hubungan Masyarakat
 *     700  Pengawasan
 *     800  Kepegawaian
 *     900  Keuangan
 *
 *   Substantif (tugas pokok instansi), contoh:
 *     690  Air Minum / PDAM
 *     500  Perekonomian
 *
 * Nomor surat keluar memakai bentuk kode sekunder-tersier, mis.
 * 800.1.2/145/2026 — 800 = kepegawaian, .1 = sub-masalah, .2 = sub-sub.
 */
class KlasifikasiAngkaSeeder extends Seeder
{
    /** @var array<int, array<string, mixed>> */
    private const KODE = [
        // ---- Fasilitatif (penunjang)
        ['kode' => '000', 'nama' => 'Umum / Hukum / Perlengkapan / Perencanaan / Ortala',
         'kelompok' => 'fasilitatif', 'urutan' => 1,
         'keterangan' => 'Peraturan, keputusan, perjanjian, pengadaan aset, rencana kerja, ketatalaksanaan'],
        ['kode' => '400', 'nama' => 'Kemasyarakatan / Hubungan Masyarakat',
         'kelompok' => 'fasilitatif', 'urutan' => 2,
         'keterangan' => 'Publikasi, dokumentasi, hubungan eksternal, kegiatan kemasyarakatan'],
        ['kode' => '700', 'nama' => 'Pengawasan', 'kelompok' => 'fasilitatif', 'urutan' => 3,
         'keterangan' => 'Audit, pemeriksaan, pengawasan internal'],
        ['kode' => '800', 'nama' => 'Kepegawaian', 'kelompok' => 'fasilitatif', 'urutan' => 4,
         'keterangan' => 'Kepegawaian, mutasi, cuti, penilaian kinerja'],
        ['kode' => '900', 'nama' => 'Keuangan', 'kelompok' => 'fasilitatif', 'urutan' => 5,
         'keterangan' => 'Anggaran, pembukuan, pertanggungjawaban keuangan'],

        // ---- Substantif (tugas pokok instansi)
        ['kode' => '690', 'nama' => 'Air Minum / PDAM', 'kelompok' => 'substantif', 'urutan' => 6,
         'keterangan' => 'Produksi, distribusi, pelayanan pelanggan air minum'],
        ['kode' => '500', 'nama' => 'Perekonomian', 'kelompok' => 'substantif', 'urutan' => 7,
         'keterangan' => 'Perekonomian daerah, investasi, kemitraan usaha'],
    ];

    /** Jenis naskah tambahan yang belum ada pada daftar sebelumnya. */
    private const JENIS_TAMBAHAN = [
        ['kode' => 'juklak', 'nama' => 'Juklak / Juknis', 'kelompok' => 'Arahan', 'urutan' => 7,
         'keterangan' => 'Petunjuk pelaksanaan / petunjuk teknis'],
        ['kode' => 'pks', 'nama' => 'Perjanjian Kerja Sama (PKS)', 'kelompok' => 'Khusus', 'urutan' => 18,
         'keterangan' => 'Perjanjian kerja sama dengan pihak lain'],
        ['kode' => 'surat-pengantar', 'nama' => 'Surat Pengantar', 'kelompok' => 'Khusus', 'urutan' => 19,
         'keterangan' => 'Pengantar penyampaian dokumen/barang'],
        ['kode' => 'pengumuman', 'nama' => 'Pengumuman', 'kelompok' => 'Khusus', 'urutan' => 20,
         'keterangan' => 'Pemberitahuan resmi kepada khalayak'],
    ];

    public function run(): void
    {
        // Kode lama bergaya huruf dibuang, diganti kode angka.
        foreach (['HK/000', 'PR/050', 'OT/060', 'PL/020', 'HM/480', 'PW/700', 'KP/800', 'KU/900'] as $lama) {
            KodeMasalah::where('kode', $lama)->delete();
        }

        foreach (self::KODE as $k) {
            KodeMasalah::updateOrCreate(['kode' => $k['kode']], $k + ['aktif' => true]);
        }

        foreach (self::JENIS_TAMBAHAN as $j) {
            JenisNaskah::updateOrCreate(['kode' => $j['kode']], $j + ['aktif' => true]);
        }
    }
}
