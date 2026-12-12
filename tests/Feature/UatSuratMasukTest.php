<?php

namespace Tests\Feature;

use App\Models\StatusSurat;
use App\Models\SuratMasuk;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * UAT Surat Masuk lewat HTTP: Sekretaris mencatat, Pimpinan meng-ACC,
 * berkas lampiran, validasi, dan isolasi antar pengguna.
 */
class UatSuratMasukTest extends TestCase
{
    use RefreshDatabase;

    private User $sekretaris;
    private User $kabag;
    private User $staf;
    private User $direktur;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');

        $this->seed(PermissionSeeder::class);

        // Sekretaris kini memakai peran admin (satu peran, banyak menu).
        $this->sekretaris = $this->buat('sekretaris', 'admin');
        $this->kabag = $this->buat('kabagx', 'kepala_bagian');
        $this->staf = $this->buat('stafx', 'staff');
        $this->direktur = $this->buat('direktx', 'direktur');

        StatusSurat::firstOrCreate(['nama' => 'Draft', 'urutan' => 1]);
        StatusSurat::firstOrCreate(['nama' => 'Review', 'urutan' => 2]);
        StatusSurat::firstOrCreate(['nama' => 'Signed', 'urutan' => 3]);
    }

    private function buat(string $username, string $role): User
    {
        $u = User::factory()->create(['username' => $username]);
        $u->assignRole($role);

        return $u;
    }

    private function pdf(string $nama = 'surat.pdf'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($nama, "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF");
    }

    public function test_sekretaris_menyimpan_surat_dengan_lampiran(): void
    {
        $this->actingAs($this->sekretaris)
            ->post(route('panel.app.resource.store', 'surat-masuk'), [
                'nomor_surat' => 'UAT/001',
                'tanggal_surat' => '2026-12-12',
                'pengirim' => 'Dinas Pendidikan',
                'perihal' => 'Undangan Rapat',
                'sifat' => 'Segera',
                'isi_ringkas' => 'Rapat koordinasi',
                'file' => $this->pdf(),
            ])
            ->assertRedirect();

        $s = SuratMasuk::where('nomor_surat', 'UAT/001')->firstOrFail();

        $this->assertNotEmpty($s->nomor_agenda, 'nomor_agenda harus terisi otomatis');
        $this->assertNotEmpty($s->tanggal_diterima, 'tanggal_diterima harus terisi otomatis');
        $this->assertNotEmpty($s->file_path, 'lampiran harus tersimpan');
        $this->assertSame($this->sekretaris->id, $s->created_by);
        $this->assertNotNull($s->status_surat_id, 'tahap awal harus terisi');
        $this->assertSame('Review', StatusSurat::find($s->status_surat_id)->nama);
    }

    public function test_lampiran_bukan_pdf_ditolak(): void
    {
        $palsu = UploadedFile::fake()->createWithContent('surat.pdf', 'ini bukan pdf');

        $this->actingAs($this->sekretaris)
            ->post(route('panel.app.resource.store', 'surat-masuk'), [
                'nomor_surat' => 'UAT/BAD',
                'tanggal_surat' => '2026-12-12',
                'pengirim' => 'Uji',
                'perihal' => 'Uji',
                'sifat' => 'Biasa',
                'file' => $palsu,
            ]);

        $this->assertNull(SuratMasuk::where('nomor_surat', 'UAT/BAD')->first(),
            'berkas non-PDF tidak boleh tersimpan');
    }

    public function test_field_wajib_kosong_ditolak(): void
    {
        $this->actingAs($this->sekretaris)
            ->post(route('panel.app.resource.store', 'surat-masuk'), [])
            ->assertSessionHasErrors(['nomor_surat', 'tanggal_surat', 'pengirim', 'perihal', 'sifat']);

        $this->assertSame(0, SuratMasuk::count());
    }

    public function test_pimpinan_dapat_meng_acc_tahap(): void
    {
        $s = SuratMasuk::create([
            'nomor_surat' => 'UAT/ACC', 'nomor_agenda' => 'AG-1',
            'tanggal_surat' => now(), 'tanggal_diterima' => now(),
            'pengirim' => 'Uji', 'perihal' => 'Uji', 'sifat' => 'Biasa',
            'status_surat_id' => StatusSurat::where('nama', 'Review')->value('id'),
            'tujuan_user_id' => $this->kabag->id,
            'created_by' => $this->sekretaris->id,
        ]);

        // Surat masuk dicatat sekretaris (pintu direksi); penyetuju berikutnya
        // pada bagan adalah direktur, bukan kepala bagian.
        $this->actingAs($this->direktur)
            ->post(route('panel.app.approval.advance', $s->id))
            ->assertRedirect();

        $this->assertNotSame(
            StatusSurat::where('nama', 'Review')->value('id'),
            $s->fresh()->status_surat_id,
            'tahap harus maju setelah ACC'
        );
    }

    public function test_staf_lain_tidak_boleh_meng_acc(): void
    {
        $s = SuratMasuk::create([
            'nomor_surat' => 'UAT/NOACC', 'nomor_agenda' => 'AG-2',
            'tanggal_surat' => now(), 'tanggal_diterima' => now(),
            'pengirim' => 'Uji', 'perihal' => 'Uji', 'sifat' => 'Biasa',
            'status_surat_id' => StatusSurat::where('nama', 'Review')->value('id'),
            'tujuan_user_id' => $this->kabag->id,
            'created_by' => $this->sekretaris->id,
        ]);

        $awal = $s->status_surat_id;

        $this->actingAs($this->staf)
            ->post(route('panel.app.approval.advance', $s->id))
            ->assertForbidden();

        $this->assertSame($awal, $s->fresh()->status_surat_id);
    }

    public function test_daftar_terbatas_pada_naskah_milik_pengguna(): void
    {
        SuratMasuk::create([
            'nomor_surat' => 'UAT/RAHASIA', 'nomor_agenda' => 'AG-3',
            'tanggal_surat' => now(), 'tanggal_diterima' => now(),
            'pengirim' => 'Uji', 'perihal' => 'Rahasia Unit Lain', 'sifat' => 'Biasa',
            'status_surat_id' => StatusSurat::where('nama', 'Review')->value('id'),
            'tujuan_user_id' => $this->kabag->id,
            'created_by' => $this->sekretaris->id,
        ]);

        $html = $this->actingAs($this->staf)
            ->get(route('panel.app.resource.index', 'surat-masuk'))
            ->assertOk()
            ->getContent();

        $this->assertStringNotContainsString('Rahasia Unit Lain', $html,
            'staf tidak boleh melihat naskah yang bukan untuknya');
    }

    public function test_pencarian_menemukan_surat(): void
    {
        SuratMasuk::create([
            'nomor_surat' => 'UAT/CARI-999', 'nomor_agenda' => 'AG-4',
            'tanggal_surat' => now(), 'tanggal_diterima' => now(),
            'pengirim' => 'Uji', 'perihal' => 'Cari Saya', 'sifat' => 'Biasa',
            'status_surat_id' => 2, 'tujuan_user_id' => $this->staf->id,
            'created_by' => $this->sekretaris->id,
        ]);

        $this->actingAs($this->staf)
            ->get(route('panel.app.resource.index', ['surat-masuk', 'q' => 'CARI-999']))
            ->assertOk()
            ->assertSee('UAT/CARI-999');
    }
}
