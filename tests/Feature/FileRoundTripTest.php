<?php

namespace Tests\Feature;

use App\Models\ArsipDigital;
use App\Models\SuratMasuk;
use App\Models\User;
use App\Services\FileEncryptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * An archive is only worth anything if what comes back out is what went in.
 *
 * store() gzips PDFs before encrypting, and the encryption key now lives behind
 * a reversible compression layer that only arsip_digitals recorded. Every other
 * upload path had no place to write the flag, so a compressed PDF fetched through
 * /download-secure arrived as raw gzip bytes under a .pdf filename. These tests
 * go through the real HTTP route rather than calling the service directly, so
 * that gap cannot reopen unnoticed.
 */
class FileRoundTripTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(config('filesystems.default'));

        // User resolves a Filament Shield role on create.
        foreach (['admin', 'super_admin', 'direktur', 'kepala_bagian', 'kepala_sub_bagian', 'staff'] as $role) {
            \Spatie\Permission\Models\Role::findOrCreate($role, 'web');
        }

        $this->owner = User::factory()->create();
        $this->owner->assignRole('super_admin');
    }

    /**
     * A whitespace-heavy PDF, which is exactly the payload the compression layer
     * is supposed to catch. UploadedFile::fake()->create() writes an empty file,
     * and an empty decrypted payload is treated as "not available".
     */
    private function compressiblePdf(string $name = 'nota.pdf', string $marker = 'RAHASIA'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent(
            $name,
            "%PDF-1.7\n".str_repeat("        \n", 500)."1 0 obj\n<< /T ($marker) >>\nendobj\n%%EOF\n"
        );
    }

    public function test_a_compressed_pdf_downloads_byte_identical_for_surat_masuk(): void
    {
        $original = $this->compressiblePdf('nota.pdf', 'RAHASIA')->getContent();

        $stored = FileEncryptionService::store($this->compressiblePdf('nota.pdf', 'RAHASIA'), 'surat-masuk');
        $this->assertTrue($stored['compressed'], 'precondition: this payload must actually be gzipped');

        $surat = SuratMasuk::factory()->create([
            'created_by' => $this->owner->id,
            'tujuan_user_id' => null,
            'file_path' => $stored['path'],
        ]);

        $response = $this->actingAs($this->owner)
            ->get(route('file.download', ['path' => $surat->file_path]));

        $response->assertOk();

        // surat_masuks has no is_compressed column at all, so the download path
        // cannot be relying on a flag — it has to sniff the payload.
        $this->assertSame($original, $response->getContent());
    }

    public function test_a_compressed_pdf_previews_as_a_pdf_not_as_gzip(): void
    {
        $stored = FileEncryptionService::store($this->compressiblePdf(), 'surat-masuk');

        $surat = SuratMasuk::factory()->create([
            'created_by' => $this->owner->id,
            'tujuan_user_id' => null,
            'file_path' => $stored['path'],
        ]);

        $this->actingAs($this->owner)
            ->get(route('file.preview', ['path' => $surat->file_path]))
            ->assertOk()
            ->assertSee('<iframe', false);

        $response = $this->actingAs($this->owner)
            ->get(route('file.preview.raw', ['path' => $surat->file_path]));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $response->getContent());
    }

    public function test_an_image_downloads_byte_identical(): void
    {
        $file = UploadedFile::fake()->image('scan.jpg', 40, 40);
        $original = $file->getContent();

        $stored = FileEncryptionService::store($file, 'surat-masuk');
        $this->assertFalse($stored['compressed'], 'precondition: images are already compressed');

        $surat = SuratMasuk::factory()->create([
            'created_by' => $this->owner->id,
            'tujuan_user_id' => null,
            'file_path' => $stored['path'],
        ]);

        $response = $this->actingAs($this->owner)
            ->get(route('file.download', ['path' => $surat->file_path]));

        $response->assertOk();
        $this->assertSame($original, $response->getContent());
    }

    public function test_a_download_never_leaks_the_ciphertext(): void
    {
        $stored = FileEncryptionService::store($this->compressiblePdf('rahasia.pdf', 'RAHASIA'), 'surat-masuk');

        $surat = SuratMasuk::factory()->create([
            'created_by' => $this->owner->id,
            'tujuan_user_id' => null,
            'file_path' => $stored['path'],
        ]);

        $response = $this->actingAs($this->owner)
            ->get(route('file.download', ['path' => $surat->file_path]));

        $body = $response->getContent();

        $this->assertStringNotContainsString('RAHASIA', Storage::get($stored['path']));
        $this->assertStringContainsString('RAHASIA', $body);
    }

    public function test_arsip_digital_records_the_original_metadata(): void
    {
        $upload = $this->compressiblePdf('Laporan Keuangan 2026.pdf', 'ANGKA');

        // Tanpa panel Filament: metadata berkas dicatat lewat jalur yang sama
        // dengan yang dipakai panel sekarang — simpan file, ambil metadata yang
        // dititipkan store(), lalu tulis ke record.
        $stored = FileEncryptionService::store($upload, 'arsip');
        FileEncryptionService::rememberLastStored($stored);

        $meta = FileEncryptionService::takeLastStored();

        $arsip = ArsipDigital::create([
            'judul' => 'Laporan Keuangan',
            'nomor_arsip' => 'AR/2026/001',
            'kategori' => 'Laporan',
            'deskripsi' => 'Laporan tahunan',
            'tanggal_arsip' => now()->toDateString(),
            'file_path' => $stored['path'],
            'original_name' => $meta['original_name'],
            'original_size' => $meta['original_size'],
            'mime_type' => $meta['mime_type'],
            'is_compressed' => $meta['compressed'],
            'uploaded_by' => $this->owner->id,
        ]);

        // Nama terenkripsi adalah hash acak; empat kolom ini satu-satunya jejak
        // tentang apa isi berkasnya.
        $this->assertSame('Laporan Keuangan 2026.pdf', $arsip->original_name);
        $this->assertSame(strlen($upload->getContent()), $arsip->original_size);
        $this->assertSame('application/pdf', $arsip->mime_type);
        $this->assertTrue((bool) $arsip->is_compressed);

        $this->assertSame(
            $upload->getContent(),
            FileEncryptionService::decrypt($arsip->file_path, (bool) $arsip->is_compressed)
        );
    }

    public function test_the_stored_metadata_does_not_leak_into_a_second_record(): void
    {
        // rememberLastStored() is request-scoped static state. If takeLastStored()
        // ever stopped clearing it, the next record would inherit the previous
        // file's name and size.
        $first = FileEncryptionService::store($this->compressiblePdf('satu.pdf'), 'arsip');
        FileEncryptionService::rememberLastStored($first);

        $taken = FileEncryptionService::takeLastStored();
        $this->assertSame('satu.pdf', $taken['original_name']);
        $this->assertNull(FileEncryptionService::takeLastStored());
    }
}
