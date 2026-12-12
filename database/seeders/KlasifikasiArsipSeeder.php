<?php

namespace Database\Seeders;

use App\Models\JadwalRetensiArsip;
use App\Models\KlasifikasiArsip;
use Illuminate\Database\Seeder;

class KlasifikasiArsipSeeder extends Seeder
{
    public function run(): void
    {
        $data = [
            [
                'kode' => 'KU',
                'nama' => 'Keuangan',
                'keterangan' => 'Arsip yang berkaitan dengan administrasi keuangan instansi.',
                'retensi_aktif' => 2,
                'retensi_inaktif' => 5,
                'keterangan_penyusutan' => 'Musnah',
            ],
            [
                'kode' => 'HM',
                'nama' => 'Kehumasan',
                'keterangan' => 'Arsip yang berkaitan dengan hubungan masyarakat dan publikasi.',
                'retensi_aktif' => 2,
                'retensi_inaktif' => 3,
                'keterangan_penyusutan' => 'Dinilai Kembali',
            ],
            [
                'kode' => 'KP',
                'nama' => 'Kepegawaian',
                'keterangan' => 'Arsip yang berkaitan dengan manajemen sumber daya manusia.',
                'retensi_aktif' => 5,
                'retensi_inaktif' => 10,
                'keterangan_penyusutan' => 'Permanen',
            ],
            [
                'kode' => 'HK',
                'nama' => 'Hukum',
                'keterangan' => 'Arsip yang berkaitan dengan peraturan dan produk hukum.',
                'retensi_aktif' => 2,
                'retensi_inaktif' => 10,
                'keterangan_penyusutan' => 'Permanen',
            ],
        ];

        foreach ($data as $item) {
            $klasifikasi = KlasifikasiArsip::updateOrCreate(
                ['kode' => $item['kode']],
                [
                    'nama' => $item['nama'],
                    'keterangan' => $item['keterangan'],
                ]
            );

            JadwalRetensiArsip::updateOrCreate(
                ['klasifikasi_arsip_id' => $klasifikasi->id],
                [
                    'retensi_aktif' => $item['retensi_aktif'],
                    'retensi_inaktif' => $item['retensi_inaktif'],
                    'keterangan_penyusutan' => $item['keterangan_penyusutan'],
                ]
            );
        }
    }
}
