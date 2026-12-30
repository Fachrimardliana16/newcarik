<?php

namespace Database\Seeders;

use App\Models\Splaner;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Data dummy kalender untuk Desember tahun ini dan Januari tahun depan.
 *
 * Dibuat untuk setiap pengguna supaya kalender tetap terisi apa pun akun
 * yang dipakai untuk mencoba aplikasi. Aman dijalankan ulang: baris yang
 * sama (pengguna + judul + waktu mulai) diperbarui, bukan diduplikasi.
 */
class DummyKalenderSeeder extends Seeder
{
    public function run(): void
    {
        $tahunIni = now()->year;
        $tahunDepan = $tahunIni + 1;

        $agenda = [
            // ================= Desember =================
            [$tahunIni, 12, 2, '09:00', '10:30', 'Rapat Koordinasi Bulanan', 'Ruang Rapat Lt. 2', 'Selesai', 'Koordinasi program kerja dan evaluasi capaian bulanan seluruh bagian.'],
            [$tahunIni, 12, 5, '08:00', '09:00', 'Apel Pagi Pegawai', 'Lapangan Kantor', 'Selesai', 'Pembinaan rutin dan penyampaian informasi kedinasan.'],
            [$tahunIni, 12, 9, '10:00', '12:00', 'Evaluasi Kinerja Triwulan IV', 'Ruang Rapat Utama', 'Selesai', 'Evaluasi capaian kinerja triwulan IV dan rencana tindak lanjut.'],
            [$tahunIni, 12, 12, '13:00', '15:00', 'Sosialisasi SOP Persuratan Digital', 'Aula Kantor', 'Selesai', 'Sosialisasi standar operasional prosedur persuratan digital bagi pegawai.'],
            [$tahunIni, 12, 16, '09:30', '11:00', 'Rapat Anggaran Tahun Depan', 'Ruang Direksi', 'Selesai', 'Pembahasan rencana anggaran dan program kerja tahun depan.'],
            [$tahunIni, 12, 21, '08:30', '10:00', 'Pemeriksaan Berkala Arsip', 'Ruang Arsip', 'Selesai', 'Pemeriksaan kondisi fisik arsip dan pengecekan daftar retensi.'],
            [$tahunIni, 12, 24, '09:00', '10:00', 'Persiapan Laporan Akhir Tahun', 'Ruang Kerja', 'Selesai', 'Penyusunan bahan laporan akhir tahun.'],
            [$tahunIni, 12, 29, '14:00', '15:30', 'Rapat Evaluasi Akhir Tahun', 'Ruang Rapat Lt. 2', 'Selesai', 'Evaluasi pelaksanaan kegiatan sepanjang tahun.'],
            [$tahunIni, 12, 30, '09:00', '11:00', 'Rapat Koordinasi Penutupan Tahun', 'Ruang Rapat Utama', 'Dijadwalkan', 'Koordinasi penutupan tahun dan penyelesaian administrasi.'],
            [$tahunIni, 12, 31, '08:00', '10:00', 'Rapat Persiapan Awal Tahun', 'Ruang Rapat Lt. 2', 'Dijadwalkan', 'Persiapan kegiatan dan target kerja awal tahun depan.'],

            // ================= Januari tahun depan =================
            [$tahunDepan, 1, 4, '08:00', '09:30', 'Apel Awal Tahun & Pembinaan', 'Lapangan Kantor', 'Dijadwalkan', 'Apel perdana tahun baru dan pembinaan pegawai.'],
            [$tahunDepan, 1, 8, '09:00', '11:00', 'Rapat Koordinasi Triwulan I', 'Ruang Rapat Utama', 'Dijadwalkan', 'Penyusunan rencana kerja triwulan I.'],
            [$tahunDepan, 1, 12, '10:00', '12:00', 'Verifikasi Laporan Keuangan Tahunan', 'Ruang Keuangan', 'Dijadwalkan', 'Verifikasi laporan keuangan tahun sebelumnya bersama tim pemeriksa.'],
            [$tahunDepan, 1, 15, '13:30', '15:00', 'Pelatihan Tata Naskah Dinas', 'Aula Kantor', 'Dijadwalkan', 'Pelatihan penulisan naskah dinas sesuai pedoman terbaru.'],
            [$tahunDepan, 1, 19, '09:00', '10:30', 'Rapat Proyek Peningkatan Layanan', 'Ruang Rapat Lt. 2', 'Dijadwalkan', 'Pembahasan progres proyek peningkatan layanan.'],
            [$tahunDepan, 1, 22, '08:00', '09:00', 'Apel Pagi Pegawai', 'Lapangan Kantor', 'Dijadwalkan', 'Pembinaan rutin dan penyampaian informasi kedinasan.'],
            [$tahunDepan, 1, 26, '10:00', '11:30', 'Review Kinerja Bulanan', 'Ruang Direksi', 'Dijadwalkan', 'Review capaian kinerja bulan Januari.'],
            [$tahunDepan, 1, 29, '14:00', '16:00', 'Rapat Evaluasi Kegiatan Januari', 'Ruang Rapat Utama', 'Dijadwalkan', 'Evaluasi pelaksanaan kegiatan bulan Januari.'],
            [$tahunDepan, 1, 31, '09:00', '10:00', 'Persiapan Kegiatan Februari', 'Ruang Kerja', 'Dijadwalkan', 'Persiapan agenda dan kegiatan bulan berikutnya.'],
        ];

        $baris = 0;

        User::query()->select(['id'])->chunkById(50, function ($users) use ($agenda, &$baris) {
            foreach ($users as $user) {
                foreach ($agenda as [$tahun, $bulan, $hari, $mulai, $selesai, $judul, $lokasi, $status, $keterangan]) {
                    $start = Carbon::create($tahun, $bulan, $hari, (int) substr($mulai, 0, 2), (int) substr($mulai, 3, 2));
                    $end = Carbon::create($tahun, $bulan, $hari, (int) substr($selesai, 0, 2), (int) substr($selesai, 3, 2));

                    Splaner::updateOrCreate(
                        [
                            'user_id' => $user->id,
                            'title' => $judul,
                            'start_time' => $start,
                        ],
                        [
                            'end_time' => $end,
                            'location' => $lokasi,
                            'description' => $keterangan,
                            'status' => $status,
                            'created_by' => $user->id,
                            'updated_by' => $user->id,
                        ]
                    );

                    $baris++;
                }
            }
        });

        $this->command?->info("Agenda dummy Desember {$tahunIni} & Januari {$tahunDepan}: {$baris} baris.");
    }
}
