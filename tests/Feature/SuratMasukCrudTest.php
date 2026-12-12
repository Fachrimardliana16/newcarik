<?php

namespace Tests\Feature;

use App\Models\KlasifikasiArsip;
use App\Models\StatusSurat;
use App\Models\SuratMasuk;
use App\Models\User;
use Database\Seeders\ANRISeeder;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SuratMasukCrudTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected StatusSurat $statusDraft;

    protected KlasifikasiArsip $klasifikasi;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermissionSeeder::class);
        $this->seed(UserSeeder::class);
        $this->seed(ANRISeeder::class);

        $this->admin = User::where('username', 'admin')->first();
        $this->statusDraft = StatusSurat::where('nama', 'Draft')->first();
        $this->klasifikasi = KlasifikasiArsip::factory()->create();

        $this->app['auth']->forgetGuards();
        $this->actingAs($this->admin);
    }

    /** @test */
    public function test_admin_can_create_surat_masuk()
    {
        $data = [
            'nomor_surat' => 'SM/TEST/001',
            'nomor_agenda' => 'AG/TEST/001',
            'tanggal_surat' => now()->format('Y-m-d'),
            'tanggal_diterima' => now()->format('Y-m-d'),
            'pengirim' => 'Kementerian Test',
            'perihal' => 'Test Perihal',
            'sifat' => 'Biasa',
            'status' => 'Pending',
            'isi_ringkas' => 'Ringkasan test',
            'status_surat_id' => $this->statusDraft->id,
            'klasifikasi_arsip_id' => $this->klasifikasi->id,
            'tujuan_user_id' => $this->admin->id,
        ];

        $surat = SuratMasuk::create($data);

        $this->assertDatabaseHas('surat_masuks', [
            'nomor_surat' => 'SM/TEST/001',
            'pengirim' => 'Kementerian Test',
        ]);
    }

    /** @test */
    public function test_admin_can_view_surat_masuk_list()
    {
        SuratMasuk::factory()->count(3)->create();

        $response = $this->get(route('panel.admin.resource.index', 'surat-masuk'));

        $response->assertStatus(200);
    }

    /** @test */
    public function test_admin_can_update_surat_masuk()
    {
        $surat = SuratMasuk::factory()->create([
            'nomor_surat' => 'SM/OLD/001',
            'status' => 'Pending',
            'tujuan_user_id' => $this->admin->id,
        ]);

        $surat->update([
            'perihal' => 'Updated Perihal',
            'status' => 'Didisposisi',
        ]);

        $this->assertDatabaseHas('surat_masuks', [
            'id' => $surat->id,
            'perihal' => 'Updated Perihal',
            'status' => 'Didisposisi',
        ]);
    }

    /** @test */
    public function test_admin_can_delete_surat_masuk()
    {
        $surat = SuratMasuk::factory()->create([
            'nomor_surat' => 'SM/DELETE/001',
            'tujuan_user_id' => $this->admin->id,
        ]);

        $surat->delete();

        $this->assertSoftDeleted('surat_masuks', [
            'id' => $surat->id,
        ]);
    }

    /** @test */
    public function test_surat_masuk_soft_deletes()
    {
        $surat = SuratMasuk::factory()->create([
            'nomor_surat' => 'SM/SOFT/001',
            'tujuan_user_id' => $this->admin->id,
        ]);

        $surat->delete();

        $this->assertSoftDeleted('surat_masuks', [
            'id' => $surat->id,
        ]);
    }
}
