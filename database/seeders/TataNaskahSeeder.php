<?php

namespace Database\Seeders;

use App\Models\JenisNaskah;
use App\Models\KecepatanNaskah;
use App\Models\KodeMasalah;
use App\Models\TingkatKeamanan;
use Illuminate\Database\Seeder;

/**
 * Isi awal master tata naskah dinas.
 *
 * Nilai di sini sama dengan aturan yang berlaku, tetapi setelah di-seed
 * seluruhnya dapat diubah lewat panel admin — bukan lagi konstanta kode.
 */
class TataNaskahSeeder extends Seeder
{
    /** @var array<int, array<string, mixed>> */
    private const KODE_MASALAH = [
        ['kode' => 'HK/000', 'nama' => 'Hukum / Umum', 'kelompok' => 'fasilitatif', 'urutan' => 1,
         'keterangan' => 'Peraturan, keputusan, perjanjian, surat kuasa'],
        ['kode' => 'PR/050', 'nama' => 'Perencanaan', 'kelompok' => 'fasilitatif', 'urutan' => 2,
         'keterangan' => 'Rencana kerja, program, evaluasi kinerja'],
        ['kode' => 'OT/060', 'nama' => 'Organisasi & Tata Laksana', 'kelompok' => 'fasilitatif', 'urutan' => 3,
         'keterangan' => 'Struktur, uraian tugas, SOP, ketatalaksanaan'],
        ['kode' => 'PL/020', 'nama' => 'Perlengkapan / Aset', 'kelompok' => 'fasilitatif', 'urutan' => 4,
         'keterangan' => 'Pengadaan, inventaris, pemeliharaan aset'],
        ['kode' => 'HM/480', 'nama' => 'Hubungan Masyarakat', 'kelompok' => 'fasilitatif', 'urutan' => 5,
         'keterangan' => 'Publikasi, dokumentasi, hubungan eksternal'],
        ['kode' => 'PW/700', 'nama' => 'Pengawasan', 'kelompok' => 'fasilitatif', 'urutan' => 6,
         'keterangan' => 'Audit, pemeriksaan, pengawasan internal'],
        ['kode' => 'KP/800', 'nama' => 'Kepegawaian', 'kelompok' => 'fasilitatif', 'urutan' => 7,
         'keterangan' => 'Kepegawaian, mutasi, cuti, penilaian kinerja'],
        ['kode' => 'KU/900', 'nama' => 'Keuangan', 'kelompok' => 'fasilitatif', 'urutan' => 8,
         'keterangan' => 'Anggaran, pembukuan, pertanggungjawaban keuangan'],
    ];

    private const KEAMANAN = [
        ['kode' => 'SR', 'nama' => 'Sangat Rahasia', 'bobot' => 4,
         'akibat' => 'Fatal bagi negara/instansi bila terbuka'],
        ['kode' => 'R', 'nama' => 'Rahasia', 'bobot' => 3,
         'akibat' => 'Merugikan/menghambat instansi bila terbuka'],
        ['kode' => 'TK', 'nama' => 'Terbatas / Konfidensial', 'bobot' => 2,
         'akibat' => 'Khusus pejabat/unit berwenang'],
        ['kode' => 'B', 'nama' => 'Biasa / Terbuka', 'bobot' => 1,
         'akibat' => 'Umum/publik'],
    ];

    private const KECEPATAN = [
        ['kode' => 'AMAT_SEGERA', 'nama' => 'Amat Segera / Kilat', 'jam' => 24, 'urutan' => 1,
         'keterangan' => 'Maksimal 24 jam (hari yang sama)'],
        ['kode' => 'SEGERA', 'nama' => 'Segera', 'jam' => 48, 'urutan' => 2,
         'keterangan' => 'Maksimal 2 × 24 jam'],
        ['kode' => 'BIASA', 'nama' => 'Biasa', 'jam' => 120, 'urutan' => 3,
         'keterangan' => 'Antrean normal (maksimal 5 hari kerja)'],
    ];

    private const JENIS = [
        // Arahan
        ['kode' => 'peraturan', 'nama' => 'Peraturan', 'kelompok' => 'Arahan', 'urutan' => 1],
        ['kode' => 'sk', 'nama' => 'Surat Keputusan', 'kelompok' => 'Arahan', 'urutan' => 2],
        ['kode' => 'pedoman', 'nama' => 'Pedoman', 'kelompok' => 'Arahan', 'urutan' => 3],
        ['kode' => 'instruksi', 'nama' => 'Instruksi', 'kelompok' => 'Arahan', 'urutan' => 4],
        ['kode' => 'sop', 'nama' => 'SOP', 'kelompok' => 'Arahan', 'urutan' => 5],
        ['kode' => 'surat-edaran', 'nama' => 'Surat Edaran', 'kelompok' => 'Arahan', 'urutan' => 6],

        // Korespondensi internal
        ['kode' => 'nota-dinas', 'nama' => 'Nota Dinas', 'kelompok' => 'Korespondensi Internal', 'urutan' => 7],
        ['kode' => 'memorandum', 'nama' => 'Memorandum', 'kelompok' => 'Korespondensi Internal', 'urutan' => 8],
        ['kode' => 'disposisi', 'nama' => 'Disposisi', 'kelompok' => 'Korespondensi Internal', 'urutan' => 9],

        // Korespondensi eksternal
        ['kode' => 'surat-dinas', 'nama' => 'Surat Dinas', 'kelompok' => 'Korespondensi Eksternal', 'urutan' => 10],
        ['kode' => 'undangan', 'nama' => 'Undangan', 'kelompok' => 'Korespondensi Eksternal', 'urutan' => 11],

        // Khusus
        ['kode' => 'mou', 'nama' => 'Perjanjian / MoU', 'kelompok' => 'Khusus', 'urutan' => 12],
        ['kode' => 'surat-kuasa', 'nama' => 'Surat Kuasa', 'kelompok' => 'Khusus', 'urutan' => 13],
        ['kode' => 'berita-acara', 'nama' => 'Berita Acara', 'kelompok' => 'Khusus', 'urutan' => 14],
        ['kode' => 'surat-keterangan', 'nama' => 'Surat Keterangan', 'kelompok' => 'Khusus', 'urutan' => 15],
        ['kode' => 'laporan', 'nama' => 'Laporan', 'kelompok' => 'Khusus', 'urutan' => 16],
        ['kode' => 'telaahan-staf', 'nama' => 'Telaahan Staf', 'kelompok' => 'Khusus', 'urutan' => 17],
    ];

    public function run(): void
    {
        foreach (self::KODE_MASALAH as $k) {
            KodeMasalah::updateOrCreate(['kode' => $k['kode']], $k + ['aktif' => true]);
        }

        foreach (self::KEAMANAN as $k) {
            TingkatKeamanan::updateOrCreate(['kode' => $k['kode']], $k + ['aktif' => true]);
        }

        foreach (self::KECEPATAN as $k) {
            KecepatanNaskah::updateOrCreate(['kode' => $k['kode']], $k + ['aktif' => true]);
        }

        foreach (self::JENIS as $k) {
            JenisNaskah::updateOrCreate(['kode' => $k['kode']], $k + ['aktif' => true]);
        }
    }
}
