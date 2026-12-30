<?php

namespace Tests\Support;

use App\Models\Unit;
use App\Models\User;
use App\Models\StatusSurat;
use Database\Seeders\PermissionSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

/**
 * Struktur organisasi minimal untuk menguji alur persuratan & disposisi:
 *
 *   Direksi
 *   |- Bagian A
 *   |  |- Sub Bagian 1          (kasubbagA + staffA)
 *   |  '- Kesekretariatan       (sekretaris / admin)
 *   '- Bagian B
 *      '- Sub Bagian 2          (kasubbagB + staffB)
 *
 * Semua akun memakai peran yang benar-benar ada di PermissionSeeder, dan
 * semua memiliki unit sehingga DisposisiRoutingService memakai pohon unit
 * (bukan fallback "tanpa unit").
 */
trait BuildsOfficeOrg
{
    protected User $sekretaris;

    protected User $direktur;

    protected User $kabagA;

    protected User $kasubbagA;

    protected User $staffA;

    protected User $kabagB;

    protected User $kasubbagB;

    protected User $staffB;

    protected Unit $unitDireksi;

    protected Unit $unitDeptA;

    protected Unit $unitSubA;

    protected Unit $unitKesek;

    protected Unit $unitDeptB;

    protected Unit $unitSubB;

    protected \App\Models\KlasifikasiArsip $klasifikasiUji;

    protected function setUpOffice(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        Notification::fake();
        Queue::fake();

        $this->seed(PermissionSeeder::class);

        foreach ([['Draft', 1], ['Review', 2], ['Signed', 3], ['Sent', 4], ['Archived', 5]] as [$nama, $urutan]) {
            StatusSurat::firstOrCreate(['nama' => $nama], ['urutan' => $urutan]);
        }

        $this->klasifikasiUji = \App\Models\KlasifikasiArsip::create([
            'kode' => 'UJI-01',
            'nama' => 'Klasifikasi Uji',
            'keterangan' => 'Klasifikasi fixture',
            'level' => 1,
            'nilai_guna' => 'hukum',
            'retensi_aktif' => 2,
            'retensi_inaktif' => 3,
            'nasib_akhir' => 'Musnah',
        ]);

        $this->unitDireksi = Unit::create([
            'name' => 'Direksi',
            'code' => 'UJI-DIR',
            'type' => Unit::TYPE_DIREKSI,
            'parent_id' => null,
            'level' => Unit::LEVEL_DIREKSI,
        ]);

        $this->unitDeptA = Unit::create([
            'name' => 'Bagian A',
            'code' => 'UJI-DEPT-A',
            'type' => Unit::TYPE_DEPARTEMENT,
            'parent_id' => $this->unitDireksi->id,
            'level' => Unit::LEVEL_DEPARTEMENT,
        ]);

        $this->unitSubA = Unit::create([
            'name' => 'Sub Bagian 1',
            'code' => 'UJI-SUB-A',
            'type' => Unit::TYPE_SUB_DEPARTEMENT,
            'parent_id' => $this->unitDeptA->id,
            'level' => Unit::LEVEL_SUB_DEPARTEMENT,
        ]);

        $this->unitKesek = Unit::create([
            'name' => 'Kesekretariatan dan Kearsipan',
            'code' => 'UJI-SEK',
            'type' => Unit::TYPE_SUB_DEPARTEMENT,
            'parent_id' => $this->unitDeptA->id,
            'level' => Unit::LEVEL_SUB_DEPARTEMENT,
        ]);

        $this->unitDeptB = Unit::create([
            'name' => 'Bagian B',
            'code' => 'UJI-DEPT-B',
            'type' => Unit::TYPE_DEPARTEMENT,
            'parent_id' => $this->unitDireksi->id,
            'level' => Unit::LEVEL_DEPARTEMENT,
        ]);

        $this->unitSubB = Unit::create([
            'name' => 'Sub Bagian 2',
            'code' => 'UJI-SUB-B',
            'type' => Unit::TYPE_SUB_DEPARTEMENT,
            'parent_id' => $this->unitDeptB->id,
            'level' => Unit::LEVEL_SUB_DEPARTEMENT,
        ]);

        // "Sekretaris / Admin": aplikasi ini memberi peran `admin` kepada akun
        // sekretaris (lihat UserSeeder), sekaligus peran itu yang memiliki izin
        // panel lengkap.
        $this->sekretaris = $this->buatAkun('Sekretaris', 'uji.sekretaris', 'admin', $this->unitKesek->id);
        $this->direktur = $this->buatAkun('Direktur Utama', 'uji.direktur', 'direktur', $this->unitDireksi->id);
        $this->kabagA = $this->buatAkun('Kepala Bagian A', 'uji.kabag.a', 'kepala_bagian', $this->unitDeptA->id);
        $this->kasubbagA = $this->buatAkun('Kepala Sub Bagian 1', 'uji.kasubbag.a', 'kepala_sub_bagian', $this->unitSubA->id);
        $this->staffA = $this->buatAkun('Staf Sub Bagian 1', 'uji.staff.a', 'staff', $this->unitSubA->id);
        $this->kabagB = $this->buatAkun('Kepala Bagian B', 'uji.kabag.b', 'kepala_bagian', $this->unitDeptB->id);
        $this->kasubbagB = $this->buatAkun('Kepala Sub Bagian 2', 'uji.kasubbag.b', 'kepala_sub_bagian', $this->unitSubB->id);
        $this->staffB = $this->buatAkun('Staf Sub Bagian 2', 'uji.staff.b', 'staff', $this->unitSubB->id);

        // Penandatangan hanya perlu "punya kunci" agar ResourceController tidak
        // menjalankan pembuatan RSA 2048 di setiap test. Test ini tidak menandatangani.
        foreach ([$this->direktur, $this->kabagA, $this->kabagB] as $user) {
            $user->forceFill([
                'signature_private_key' => 'kunci-uji-privat',
                'signature_public_key' => 'kunci-uji-publik',
            ])->save();
        }
    }

    protected function buatAkun(string $nama, string $username, string $role, ?int $unitId = null): User
    {
        $user = User::factory()->create([
            'name' => $nama,
            'username' => $username,
            'email' => $username.'@uji.test',
            'unit_id' => $unitId,
        ]);

        $user->assignRole($role);

        return $user;
    }

    protected function buatPdf(string $nama = 'lampiran.pdf'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent(
            $nama,
            "%PDF-1.4\n1 0 obj<</Type/Catalog>>endobj\ntrailer<</Root 1 0 R>>\n%%EOF"
        );
    }
}
