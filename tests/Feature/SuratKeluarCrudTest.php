<?php

namespace Tests\Feature;

use App\Models\KlasifikasiArsip;
use App\Models\StatusSurat;
use App\Models\SuratKeluar;
use App\Models\TemplateSurat;
use App\Models\User;
use Database\Seeders\ANRISeeder;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SuratKeluarCrudTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected StatusSurat $statusDraft;

    protected TemplateSurat $template;

    protected KlasifikasiArsip $klasifikasi;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermissionSeeder::class);
        $this->seed(UserSeeder::class);
        $this->seed(ANRISeeder::class);

        $this->admin = User::where('username', 'admin')->first();
        $this->statusDraft = StatusSurat::where('nama', 'Draft')->first();
        $this->template = TemplateSurat::factory()->create();
        $this->klasifikasi = KlasifikasiArsip::factory()->create();
    }

    /** @test */
    public function test_admin_can_create_surat_keluar()
    {
        $this->actingAs($this->admin);

        $surat = SuratKeluar::create([
            'nomor_surat' => 'SK/TEST/001',
            'tanggal_surat' => now()->format('Y-m-d'),
            'tujuan' => 'Pihak Ketiga',
            'perihal' => 'Test Perihal Keluar',
            'sifat' => 'Biasa',
            'status' => 'Draft',
            'isi_surat' => 'Isi surat keluar test',
            'penandatangan_id' => $this->admin->id,
            'template_id' => $this->template->id,
            'klasifikasi_arsip_id' => $this->klasifikasi->id,
            'status_surat_id' => $this->statusDraft->id,
        ]);

        $this->assertDatabaseHas('surat_keluars', [
            'nomor_surat' => 'SK/TEST/001',
            'tujuan' => 'Pihak Ketiga',
        ]);
    }

    /** @test */
    public function test_surat_keluar_status_transition()
    {
        $this->actingAs($this->admin);

        $surat = SuratKeluar::factory()->create([
            'status' => 'Draft',
        ]);

        // Draft -> Review
        $surat->update(['status' => 'Review']);
        $this->assertEquals('Review', $surat->fresh()->status);

        // Review -> Signed (needs signature)
        $surat->update(['status' => 'Signed']);
        $this->assertEquals('Signed', $surat->fresh()->status);
    }

    /** @test */
    public function test_surat_keluar_generates_qr_code_on_create()
    {
        $this->actingAs($this->admin);

        $surat = SuratKeluar::factory()->create([
            'nomor_surat' => 'SK/QR/001',
            'status' => 'Draft',
        ]);

        // QR code is auto-generated on create via observer
        $this->assertNotNull($surat->qr_code);
        $this->assertIsString($surat->qr_code);
    }

    /** @test */
    public function test_surat_keluar_soft_deletes()
    {
        $surat = SuratKeluar::factory()->create([
            'nomor_surat' => 'SK/SOFT/001',
        ]);

        $surat->delete();

        $this->assertSoftDeleted('surat_keluars', [
            'id' => $surat->id,
        ]);
    }
}
