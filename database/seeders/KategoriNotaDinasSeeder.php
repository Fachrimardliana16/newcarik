<?php

namespace Database\Seeders;

use App\Models\KategoriNotaDinas;
use Illuminate\Database\Seeder;

class KategoriNotaDinasSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categories = [
            ['name' => 'Pengajuan Dana', 'description' => 'Pengajuan anggaran atau biaya operasional.'],
            ['name' => 'Pengajuan Kegiatan', 'description' => 'Proposal atau permohonan izin penyelenggaraan acara.'],
            ['name' => 'Pengajuan Cuti', 'description' => 'Permohonan cuti karyawan.'],
            ['name' => 'Laporan', 'description' => 'Laporan pertanggungjawaban kegiatan atau keuangan.'],
            ['name' => 'Pemberitahuan', 'description' => 'Edaran atau informasi internal antar divisi.'],
            ['name' => 'Lainnya', 'description' => 'Kategori surat menyurat internal lainnya.'],
        ];

        foreach ($categories as $cat) {
            KategoriNotaDinas::firstOrCreate(['name' => $cat['name']], $cat);
        }
    }
}
