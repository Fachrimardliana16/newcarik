<?php

namespace Tests\Unit\Services;

use App\Services\FileEncryptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FileEncryptionServiceTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function test_it_can_encrypt_and_decrypt_a_file()
    {
        Storage::fake(config('filesystems.default'));

        $file = UploadedFile::fake()->create('test.pdf', 100, 'application/pdf');
        $directory = 'test-encryption';

        $encryptedPath = FileEncryptionService::encryptAndStore($file, $directory);

        $this->assertNotNull($encryptedPath);
        $this->assertStringContainsString($directory, $encryptedPath);
        $this->assertTrue(Storage::exists($encryptedPath));

        // Stored content must be encrypted (not plaintext PDF header)
        $stored = Storage::get($encryptedPath);
        $this->assertStringNotContainsString('%PDF', $stored);

        // Decrypt and verify content
        $decryptedContent = FileEncryptionService::decrypt($encryptedPath);
        $this->assertNotNull($decryptedContent);
        $this->assertEquals($file->getContent(), $decryptedContent);
    }

    /** @test */
    public function test_it_stores_images_byte_for_byte_instead_of_reencoding_them()
    {
        Storage::fake(config('filesystems.default'));

        $file = UploadedFile::fake()->image('test.jpg', 100, 100);
        $original = $file->getContent();

        $encryptedPath = FileEncryptionService::encryptAndStore($file, 'test-images');

        // It used to re-encode JPEG/PNG to WebP "for size", which meant the file
        // downloaded years later was not the file that was uploaded. The stored
        // name therefore keeps the upload's own extension and the bytes come back
        // identical — an archive that mutates its contents is not an archive.
        $this->assertStringEndsWith('.jpg', $encryptedPath);
        $this->assertSame($original, FileEncryptionService::decrypt($encryptedPath));
    }

    /** @test */
    public function test_a_compressible_file_roundtrips_byte_identically()
    {
        Storage::fake(config('filesystems.default'));

        // Real PDF-shaped bytes with the whitespace gzip is meant to exploit.
        $original = "%PDF-1.7\n".str_repeat("        \n", 500)."1 0 obj\n<<>>\nendobj\n";

        $file = UploadedFile::fake()->createWithContent('big.pdf', $original);

        $stored = FileEncryptionService::store($file, 'test-compress');

        $this->assertTrue($stored['compressed'], 'this payload should be worth gzipping');

        // gzip is transparent: the caller has to reverse it to get the original.
        $this->assertSame($original, FileEncryptionService::decrypt($stored['path'], $stored['compressed']));
        $this->assertSame($original, FileEncryptionService::decrypt($stored['path'], true));
    }

    /** @test */
    public function test_it_reports_the_original_metadata_of_a_stored_file()
    {
        Storage::fake(config('filesystems.default'));

        $file = UploadedFile::fake()->createWithContent('Laporan 노력.pdf', "%PDF-1.7\n".str_repeat("x\n", 400));

        $stored = FileEncryptionService::store($file, 'test-meta');

        // The encrypted filename is a random hash, so the row can only show the
        // real document name and size from these fields.
        $this->assertSame('Laporan 노력.pdf', $stored['original_name']);
        $this->assertSame(strlen($file->getContent()), $stored['original_size']);
        $this->assertSame('application/pdf', $stored['mime_type']);
    }

    /** @test */
    public function test_a_non_compressible_file_is_not_gzipped()
    {
        Storage::fake(config('filesystems.default'));

        $file = UploadedFile::fake()->image('test.png', 100, 100);
        $stored = FileEncryptionService::store($file, 'test-nogzip');

        // Images are already deflate-coded; gzipping them makes them bigger, so
        // the flag must stay off and download must not pay decompression.
        $this->assertFalse($stored['compressed']);
        $this->assertSame($file->getContent(), FileEncryptionService::decrypt($stored['path'], false));
    }

    /** @test */
    public function test_it_returns_null_for_nonexistent_file()
    {
        Storage::fake(config('filesystems.default'));

        $result = FileEncryptionService::decrypt('nonexistent/path/file.pdf');
        $this->assertNull($result);
    }

    /** @test */
    public function test_it_generates_unique_filenames()
    {
        Storage::fake(config('filesystems.default'));

        $file1 = UploadedFile::fake()->create('test.pdf', 100, 'application/pdf');
        $file2 = UploadedFile::fake()->create('test.pdf', 100, 'application/pdf');

        $path1 = FileEncryptionService::encryptAndStore($file1, 'test-dir');
        $path2 = FileEncryptionService::encryptAndStore($file2, 'test-dir');

        $this->assertNotEquals($path1, $path2);
    }

    /** @test */
    public function test_it_handles_different_mime_types()
    {
        Storage::fake(config('filesystems.default'));

        // Non-image types: plain create; images: real image bytes for GD
        $pdf = UploadedFile::fake()->create('test.pdf', 100, 'application/pdf');
        $txt = UploadedFile::fake()->create('test.txt', 100, 'text/plain');
        $jpg = UploadedFile::fake()->image('photo.jpg', 100, 100);
        $png = UploadedFile::fake()->image('photo.png', 50, 50, 'image/png');

        foreach ([$pdf, $txt, $jpg, $png] as $file) {
            $path = FileEncryptionService::encryptAndStore($file, 'mime-test');

            $this->assertNotNull($path);
            $this->assertTrue(Storage::exists($path));
        }
    }

    /** @test */
    public function test_it_returns_null_when_decryption_fails()
    {
        Storage::fake(config('filesystems.default'));

        // Store raw (non-encrypted) content
        Storage::put('raw/file.pdf', 'raw content');

        $result = FileEncryptionService::decrypt('raw/file.pdf');

        // A decrypt failure means the payload is not valid ciphertext — it may be
        // an unencrypted upload, or a file encrypted under a rotated APP_KEY.
        // Returning the stored bytes would hand an unprotected document to the
        // browser, so the service reports "not available" instead.
        $this->assertNull($result);
    }

    /** @test */
    public function test_it_returns_null_for_a_missing_file()
    {
        Storage::fake(config('filesystems.default'));

        $this->assertNull(FileEncryptionService::decrypt('does/not/exist.pdf'));
    }
}
