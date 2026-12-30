<?php

namespace Tests\Feature;

use App\Models\ArsipDigital;
use App\Models\Disposisi;
use App\Models\SuratMasuk;
use App\Models\Unit;
use App\Models\User;
use App\Services\FileEncryptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Regression tests for the /download-secure and /preview-secure IDOR.
 *
 * Both endpoints take a raw storage path, so before FileAccessService the only
 * guard was "does the file exist" plus a `..` check. Any authenticated user —
 * including the lowest role — could read another user's encrypted attachment
 * by passing an arbitrary ?path=.
 */
class SecureFileDownloadTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $intruder;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(config('filesystems.default'));

        // User uses Filament Shield's HasPanelShield, which resolves a role on
        // create, so the roles must exist before any User is built.
        foreach (['admin', 'super_admin', 'direktur', 'kepala_bagian', 'kepala_sub_bagian', 'staff'] as $role) {
            \Spatie\Permission\Models\Role::findOrCreate($role, 'web');
        }

        $this->owner = User::factory()->create();
        $this->intruder = User::factory()->create();
    }

    private function createSuratFor(User $user): SuratMasuk
    {
        $path = FileEncryptionService::encryptAndStore(
            $this->fakePdf(),
            'surat-masuk'
        );

        return SuratMasuk::factory()->create([
            'created_by' => $user->id,
            'tujuan_user_id' => null,
            'file_path' => $path,
        ]);
    }

    /**
     * A PDF-looking upload with real bytes in it. UploadedFile::fake()->create()
     * writes an empty file, and the service treats an empty decrypted payload as
     * "not available" (404).
     */
    private function fakePdf(): UploadedFile
    {
        $file = UploadedFile::fake()->createWithContent(
            'surat.pdf',
            "%PDF-1.4\n1 0 obj<</Type/Catalog>>endobj\ntrailer<</Root 1 0 R>>\n%%EOF"
        );

        return $file;
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $surat = $this->createSuratFor($this->owner);

        $this->get(route('file.download', ['path' => $surat->file_path]))
            ->assertRedirect();

        $this->get(route('file.preview', ['path' => $surat->file_path]))
            ->assertRedirect();
    }

    public function test_a_user_cannot_download_another_users_attachment(): void
    {
        $surat = $this->createSuratFor($this->owner);

        // The intruder guesses the storage path. The response is 404 rather
        // than 403 so the endpoint cannot confirm the file exists.
        $this->actingAs($this->intruder)
            ->get(route('file.download', ['path' => $surat->file_path]))
            ->assertNotFound();

        $this->actingAs($this->intruder)
            ->get(route('file.preview', ['path' => $surat->file_path]))
            ->assertNotFound();
    }

    public function test_the_owner_can_download_their_own_attachment(): void
    {
        $surat = $this->createSuratFor($this->owner);

        $response = $this->actingAs($this->owner)
            ->get(route('file.download', ['path' => $surat->file_path]));

        $response->assertOk();
        // Downloads are attachments with a neutral type, never rendered inline
        // on the app origin.
        $response->assertHeader('content-disposition', 'attachment; filename="'.$this->expectedName($surat).'"');
        $response->assertHeader('content-type', 'application/octet-stream');
    }

    public function test_a_user_with_a_disposition_can_download_the_attachment(): void
    {
        $surat = $this->createSuratFor($this->owner);

        // The model enforces the disposition hierarchy, so a factory-made
        // Disposisi has to sit in a real unit chain: give the sender a sub-unit
        // and hand off to the intruder inside that same sub-unit.
        $unit = Unit::factory()->subDepartment()->create();

        $this->owner->update(['unit_id' => $unit->id]);
        $this->intruder->update(['unit_id' => $unit->id]);

        Disposisi::factory()->create([
            'surat_masuk_id' => $surat->id,
            'dari_user_id' => $this->owner->id,
            'kepada_user_id' => $this->intruder->id,
        ]);

        $this->actingAs($this->intruder)
            ->get(route('file.download', ['path' => $surat->file_path]))
            ->assertOk();
    }

    public function test_arsip_digital_is_scoped_to_its_uploader(): void
    {
        $path = FileEncryptionService::encryptAndStore(
            $this->fakePdf(),
            'arsip'
        );

        $arsip = ArsipDigital::factory()->create([
            'uploaded_by' => $this->owner->id,
            'file_path' => $path,
        ]);

        $this->actingAs($this->intruder)
            ->get(route('file.download', ['path' => $arsip->file_path]))
            ->assertNotFound();

        $this->actingAs($this->owner)
            ->get(route('file.download', ['path' => $arsip->file_path]))
            ->assertOk();
    }

    public function test_an_unclaimed_path_is_rejected(): void
    {
        FileEncryptionService::encryptAndStore($this->fakePdf(), 'surat-masuk');

        // The file exists in storage but no record references it.
        $orphanPath = \Illuminate\Support\Facades\Storage::files('surat-masuk')[0];

        $this->actingAs($this->owner)
            ->get(route('file.download', ['path' => $orphanPath]))
            ->assertNotFound();
    }

    public function test_traversal_and_absolute_paths_are_rejected(): void
    {
        $this->actingAs($this->owner);

        // Malformed paths are refused with 403; well-formed but unknown ones with
        // 404. Either way nothing is served.
        foreach ([
            '../../.env',
            '..%2F..%2F.env',
            '/etc/passwd',
            'surat-masuk\\..\\..\\.env',
        ] as $path) {
            $this->get('/download-secure?path='.urlencode($path))->assertForbidden();
        }
    }

    public function test_preview_non_renderable_menampilkan_halaman_html_aman(): void
    {
        $path = FileEncryptionService::encryptAndStore(
            UploadedFile::fake()->createWithContent('payload.html', '<script>alert(1)</script>'),
            'surat-masuk'
        );

        $surat = SuratMasuk::factory()->create([
            'created_by' => $this->owner->id,
            'file_path' => $path,
        ]);

        $this->actingAs($this->owner)
            ->get(route('file.preview', ['path' => $surat->file_path]))
            ->assertOk()
            ->assertSee('Pratinjau tidak tersedia untuk jenis berkas ini')
            ->assertDontSee('<script>alert(1)</script>', false);

        $this->actingAs($this->owner)
            ->get(route('file.preview.raw', ['path' => $surat->file_path]))
            ->assertNotFound();
    }

    public function test_preview_html_pdf_dan_raw_mentah_terisolasi(): void
    {
        $surat = $this->createSuratFor($this->owner);

        $this->actingAs($this->owner)
            ->get(route('file.preview', ['path' => $surat->file_path]))
            ->assertOk()
            ->assertSee('<iframe', false)
            ->assertSee(route('file.preview.raw', ['path' => $surat->file_path]), false);

        $response = $this->actingAs($this->owner)
            ->get(route('file.preview.raw', ['path' => $surat->file_path]));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');
        $this->assertStringContainsString('sandbox', (string) $response->headers->get('content-security-policy'));
    }

    private function expectedName(SuratMasuk $surat): string
    {
        $extension = pathinfo($surat->file_path, PATHINFO_EXTENSION);
        $base = preg_replace('/[^A-Za-z0-9._-]/', '-', (string) $surat->nomor_surat);

        return $base.'.'.$extension;
    }
}
