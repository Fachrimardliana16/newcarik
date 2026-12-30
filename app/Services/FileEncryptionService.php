<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;

class FileEncryptionService
{
    /**
     * Marker prefixed to the plaintext before encryption, so decrypt() knows a
     * gzip layer is underneath.
     *
     * This replaces the per-table is_compressed column. Compression is applied
     * by store() for every caller, but only arsip_digitals ever recorded the
     * flag — so a gzipped PDF uploaded through any other form came back from
     * /download-secure as raw gzip bytes under the original .pdf name, and the
     * service returned null for it once the flag was consulted. A flag that only
     * one table carries is not a contract; bytes that describe themselves are.
     */
    private const GZIP_MAGIC = "\x1f\x8b\x08";

    /**
     * Encrypt and store an uploaded file.
     *
     * The original bytes are preserved. An earlier version re-encoded JPEG/PNG to
     * WebP "for size", which meant the file a user downloaded years later was not
     * the file they uploaded — an archive that quietly mutates its own contents is
     * not an archive. Compression is now applied as a separate, reversible layer
     * (gzip on already-compressible types only) and reversed on download.
     */
    public static function encryptAndStore(UploadedFile $file, string $directory): string
    {
        return self::store($file, $directory)['path'];
    }

    /**
     * Store a file and report what it was, so the caller can record the original
     * name, size and MIME type.
     *
     * Without this metadata an archive row can only echo back the encrypted
     * filename — a random hash — so a download is "arsip2f9a1c.pdf" instead of
     * the actual document name, and nothing can tell how big the original was.
     *
     * @return array{path: string, original_name: string, original_size: int, mime_type: string, compressed: bool}
     */
    public static function store(UploadedFile $file, string $directory): array
    {
        return self::storeContent(
            file_get_contents($file->getRealPath()),
            $file->getClientOriginalName(),
            $file->getMimeType(),
            $directory,
            $file->hashName(),
        );
    }

    /**
     * Store raw bytes (e.g. mail-merged DOCX) with the same encryption contract.
     */
    public static function storeContent(string $content, string $originalName, ?string $mimeType, string $directory, ?string $filename = null): array
    {
        $mimeType = $mimeType ?: 'application/octet-stream';
        $originalSize = strlen($content);

        // Compress only what actually compresses. Images (JPEG/PNG/WebP/GIF) are
        // already deflate-coded, so gzip makes them slightly larger; PDFs and
        // office documents are mostly whitespace and usually halve.
        $compressed = false;

        if (self::isCompressible($mimeType)) {
            $gzipped = gzencode($content, 6);

            // Only keep it if it actually saved something. A 0.5% win is not
            // worth making every download pay decompression.
            if ($gzipped !== false && strlen($gzipped) < $originalSize * 0.95) {
                $content = self::GZIP_MAGIC.$gzipped;
                $compressed = true;
            }
        }

        $filename = $filename ?: hash('sha256', $content).'.bin';

        $encryptedContent = Crypt::encrypt($content);
        $path = $directory.'/'.$filename;

        Storage::put($path, $encryptedContent);

        return [
            'path' => $path,
            'original_name' => $originalName,
            'original_size' => $originalSize,
            'mime_type' => $mimeType,
            'compressed' => $compressed,
        ];
    }

    /**
 * Metadata about the file stored most recently in this request.
 *
 * Filament's saveUploadedFileUsing can only return a path, so the rest of what
 * store() learned (the real filename, size, MIME type, whether it was gzipped)
 * is parked here for the create page to pick up. It is request-scoped and is
 * read once, so a stale value can never be attached to a later record.
 *
 * @var array{path: string, original_name: string, original_size: int, mime_type: string, compressed: bool}|null
 */
private static ?array $lastStored = null;

    /**
     * @param  array{path: string, original_name: string, original_size: int, mime_type: string, compressed: bool}  $stored
     */
    public static function rememberLastStored(array $stored): void
    {
        self::$lastStored = $stored;
    }

    /**
     * Read and clear the parked metadata.
     *
     * @return array{path: string, original_name: string, original_size: int, mime_type: string, compressed: bool}|null
     */
    public static function takeLastStored(): ?array
    {
        $stored = self::$lastStored;
        self::$lastStored = null;

        return $stored;
    }

    /**
     * Types where gzip is worth the round trip.
     */
    private static function isCompressible(string $mimeType): bool
    {
        if (str_starts_with($mimeType, 'image/')) {
            return false;
        }

        $compressible = [
            'application/pdf',
            'application/msword',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/vnd.ms-excel',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'application/vnd.ms-powerpoint',
            'application/vnd.openxmlformats-officedocument.presentationml.presentation',
            'application/json',
            'application/xml',
            'text/plain',
            'text/csv',
            'text/html',
        ];

        return in_array($mimeType, $compressible, true) || str_starts_with($mimeType, 'text/');
    }

    /**
     * Decrypt a stored file and return its content.
     *
     * Returns null when the file is missing or is not valid ciphertext. The
     * previous implementation returned the raw stored bytes on a decrypt
     * failure, which meant a file that never got encrypted (or whose
     * APP_KEY was rotated) was served to the browser completely unprotected.
     *
     * The gzip layer is detected from the marker inside the decrypted bytes, so
     * this works for every table whether or not it records is_compressed. The
     * $compressed argument is kept for callers that pass it and for blobs written
     * before the marker existed; it only forces a decompress attempt.
     */
    public static function decrypt(string $path, bool $compressed = false): ?string
    {
        if (! Storage::exists($path)) {
            return null;
        }

        $encryptedContent = Storage::get($path);

        try {
            $content = Crypt::decrypt($encryptedContent);
        } catch (\Throwable $e) {
            return null;
        }

        if (str_starts_with($content, self::GZIP_MAGIC)) {
            // gzdecode returns false on a corrupt stream rather than throwing, so
            // a truncated archive fails loudly here instead of shipping garbage.
            $decompressed = @gzdecode(substr($content, strlen(self::GZIP_MAGIC)));

            return $decompressed === false ? null : $decompressed;
        }

        if (! $compressed) {
            return $content;
        }

        // Pre-marker blobs: gzip was written with no marker, so the only way to
        // know is to try. A non-gzip payload decodes to false and is returned
        // untouched.
        $decompressed = @gzdecode($content);

        return $decompressed === false ? $content : $decompressed;
    }

    /**
     * Get a decrypted response for a file.
     *
     * Served as an attachment with a neutral content type. Serving decrypted
     * documents inline let any HTML/SVG/JS payload in storage execute on the
     * app's own origin (stored XSS).
     */
    public static function decryptedResponse(string $path, string $filename, bool $compressed = false, ?string $mimeType = null)
    {
        $decryptedContent = self::decrypt($path, $compressed);

        if ($decryptedContent === null || $decryptedContent === '') {
            abort(404);
        }

        return response($decryptedContent)
            ->header('Content-Type', $mimeType ?? 'application/octet-stream')
            ->header('Content-Disposition', 'attachment; filename="'.$filename.'"')
            ->header('X-Content-Type-Options', 'nosniff')
            ->header('Cache-Control', 'no-store, private');
    }
}
