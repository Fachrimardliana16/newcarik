<?php

namespace Database\Seeders;

use App\Models\ManualBook;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ManualBookSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $guides = [
            [
                'title' => '1. Pendahuluan & Dashboard',
                'order' => 10,
                'content' => '
                    <h3>Pendahuluan & Dashboard</h3>
                    <h4>Deskripsi</h4>
                    <p>Halaman awal yang menyambut pengguna dan menampilkan ringkasan informasi sistem mengenai proses persuratan.</p>
                    <h4>Fitur</h4>
                    <ul>
                        <li>Statistik jumlah surat masuk, surat keluar, dan nota dinas.</li>
                        <li>Daftar tugas/disposisi yang memerlukan perhatian (pending/in-progress).</li>
                    </ul>
                    <h4>Alur</h4>
                    <ol>
                        <li>Pengguna berhasil login ke dalam sistem.</li>
                        <li>Sistem otomatis menampilkan dashboard yang disesuaikan dengan hak akses (role) masing-masing pengguna.</li>
                    </ol>
                ',
            ],
            [
                'title' => '2. Manajemen Surat Masuk',
                'order' => 20,
                'content' => '
                    <h3>Surat Masuk</h3>
                    <h4>Deskripsi</h4>
                    <p>Menu untuk mencatat, mengelola, dan mendistribusikan seluruh surat yang masuk dari pihak eksternal ke instansi.</p>
                    <h4>Fitur</h4>
                    <ul>
                        <li>Pencatatan detail surat (Nomor Surat, Pengirim, Perihal, dll).</li>
                        <li>Unggah file dokumen scan fisik (PDF/Image).</li>
                        <li>Tracking riwayat pergerakan status surat.</li>
                    </ul>
                    <h4>Alur</h4>
                    <ol>
                        <li>Operator/Sekretariat menginput data surat beserta file dokumen melalui menu <strong>Surat Masuk</strong>.</li>
                        <li>Operator memverifikasi kesesuaian data input dengan fisik surat.</li>
                        <li>Surat diteruskan ke Pimpinan (Direktur/Kepala) untuk selanjutnya diberikan instruksi disposisi.</li>
                    </ol>
                ',
            ],
            [
                'title' => '3. Manajemen Surat Keluar',
                'order' => 30,
                'content' => '
                    <h3>Surat Keluar</h3>
                    <h4>Deskripsi</h4>
                    <p>Menu untuk memfasilitasi proses pembuatan draf, penandatanganan secara elektronik, dan pengarsipan surat resmi instansi.</p>
                    <h4>Fitur</h4>
                    <ul>
                        <li>Pembuatan surat menggunakan template format otomatis.</li>
                        <li>Penandatanganan Elektronik (TTE) berbasis QR Code yang valid.</li>
                        <li>Pengarsipan dokumen surat keluar.</li>
                    </ul>
                    <h4>Alur</h4>
                    <ol>
                        <li>Pengguna membuat draf surat keluar baru dan memilih template yang tersedia.</li>
                        <li>Pengguna mengisi informasi tujuan dan variabel isi surat.</li>
                        <li>Draf surat diajukan untuk proses review dan persetujuan.</li>
                        <li>Pejabat yang berwenang menyetujui surat dan sistem membubuhkan TTE.</li>
                        <li>Surat resmi diterbitkan, mendapat nomor surat otomatis, dan siap diunduh/dikirimkan.</li>
                    </ol>
                ',
            ],
            [
                'title' => '4. Nota Dinas',
                'order' => 40,
                'content' => '
                    <h3>Nota Dinas</h3>
                    <h4>Deskripsi</h4>
                    <p>Menu untuk membuat dan mengelola komunikasi tertulis secara internal antar bagian, divisi, atau unit kerja di dalam instansi.</p>
                    <h4>Fitur</h4>
                    <ul>
                        <li>Pembuatan nota dinas internal dengan berbagai tujuan.</li>
                        <li>Sistem persetujuan (approval) atasan secara terstruktur.</li>
                        <li>Manajemen kategori nota dinas (khusus Admin).</li>
                    </ul>
                    <h4>Alur</h4>
                    <ol>
                        <li>Staff/Pejabat membuat draf nota dinas, memilih kategori, mengisi perihal, dan menentukan pejabat tujuan.</li>
                        <li>Draf nota dinas diajukan (dikirim) ke pejabat tujuan.</li>
                        <li>Pejabat tujuan (misal: Direktur/Kabag) memeriksa isi nota dinas dan melakukan aksi <strong>Setujui</strong> atau <strong>Tolak</strong>.</li>
                        <li>Jika disetujui, nota dinas akan disahkan dan mendapatkan penomoran internal otomatis secara sistem.</li>
                    </ol>
                ',
            ],
            [
                'title' => '5. Alur Disposisi',
                'order' => 50,
                'content' => '
                    <h3>Disposisi</h3>
                    <h4>Deskripsi</h4>
                    <p>Menu untuk mengelola alur distribusi instruksi, arahan, atau tugas dari pimpinan ke unit kerja bawahan secara real-time.</p>
                    <h4>Fitur</h4>
                    <ul>
                        <li>Penerusan surat ke bawahan (Teruskan).</li>
                        <li>Konfirmasi penerimaan instruksi (Terima).</li>
                        <li>Pelaporan status penyelesaian (Selesai).</li>
                    </ul>
                    <h4>Alur</h4>
                    <ol>
                        <li>Pimpinan menerima surat/nota dinas, lalu membuat disposisi ke staf bawahan dengan menyertakan instruksi/catatan khusus.</li>
                        <li>Penerima disposisi mendapatkan notifikasi dan diwajibkan mengklik tombol <strong>Terima</strong> sebagai tanda telah membaca instruksi.</li>
                        <li>Penerima melaksanakan instruksi yang diberikan.</li>
                        <li>Setelah tugas tuntas, penerima menandai status disposisi menjadi <strong>Selesai</strong>.</li>
                    </ol>
                ',
            ],
            [
                'title' => '6. Layanan Publik (Tracking & Verifikasi)',
                'order' => 60,
                'content' => '
                    <h3>Layanan Publik</h3>
                    <h4>Deskripsi</h4>
                    <p>Fasilitas mandiri bagi masyarakat atau pihak eksternal untuk melacak posisi surat mereka dan memverifikasi keaslian dokumen resmi yang diterbitkan.</p>
                    <h4>Fitur</h4>
                    <ul>
                        <li>Pencarian real-time status surat menggunakan Nomor Registrasi.</li>
                        <li>Pemindaian (Scan) QR Code untuk verifikasi keaslian TTE dokumen.</li>
                    </ul>
                    <h4>Alur</h4>
                    <ol>
                        <li>Pengguna eksternal mengakses Halaman Depan (Landing Page) portal instansi.</li>
                        <li>Untuk melacak surat, pengguna memasukkan Nomor Registrasi ke dalam kolom pencarian untuk melihat riwayat surat.</li>
                        <li>Untuk memverifikasi keaslian surat, pengguna mengklik menu <strong>Verifikasi QR</strong> atau memindai QR Code di dokumen fisik langsung menggunakan kamera smartphone.</li>
                    </ol>
                ',
            ],
            [
                'title' => '7. Pengaturan Akun & Instansi',
                'order' => 70,
                'content' => '
                    <h3>Pengaturan</h3>
                    <h4>Deskripsi</h4>
                    <p>Menu untuk mengelola informasi profil individu pengguna serta pengaturan identitas instansi secara global.</p>
                    <h4>Fitur</h4>
                    <ul>
                        <li>Pembaruan profil mandiri (Password, Foto Profil).</li>
                        <li>Pengaturan Instansi/Company Settings (Nama, Logo, Alamat, Tema).</li>
                    </ul>
                    <h4>Alur</h4>
                    <ol>
                        <li>Setiap pengguna dapat mengklik menu profil di sudut kanan atas layar untuk memperbarui kata sandi dan mengunggah foto profil baru.</li>
                        <li>Khusus pengguna dengan role Admin/Superadmin, dapat mengakses menu <strong>Company Settings</strong> untuk menyesuaikan logo, nama instansi, alamat kop surat, dan mengubah warna tema aplikasi.</li>
                    </ol>
                ',
            ],
        ];

        foreach ($guides as $guide) {
            ManualBook::updateOrCreate(
                ['slug' => Str::slug($guide['title'])],
                [
                    'title' => $guide['title'],
                    'content' => $guide['content'],
                    'order' => $guide['order'],
                    'is_active' => true,
                ]
            );
        }
    }
}
