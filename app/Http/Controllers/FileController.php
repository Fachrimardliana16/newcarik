<?php

namespace App\Http\Controllers;

use App\Services\FileAccessService;
use App\Services\FileEncryptionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class FileController extends Controller
{
    /**
     * Only these MIME types may be rendered in the browser. Everything else is
     * downloaded. Serving decrypted user content inline lets an attacker who
     * can upload a file execute HTML/SVG/JS on the app's own origin.
     */
    private const INLINE_MIME_TYPES = [
        'application/pdf',
        'image/jpeg',
        'image/png',
        'image/webp',
        'image/gif',
    ];

    public function __construct(
        private readonly FileAccessService $fileAccess,
    ) {
    }

    /**
     * Download a decrypted file as an attachment.
     */
    public function download(Request $request)
    {
        [$record, $path] = $this->authorizePath($request);

        $isMerged = $record instanceof \App\Models\SuratKeluar
            && $record->dokumen_template_path === $path;
        $name = $isMerged
            ? (preg_replace('/[^A-Za-z0-9._-]/', '-', 'surat-'.($record->nomor_surat ?: $record->id)).'.docx')
            : $this->safeDownloadName($record, $path);
        $mime = $isMerged
            ? 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
            : ($record->mime_type ?? null);

        return FileEncryptionService::decryptedResponse(
            $path,
            $name,
            (bool) ($record->is_compressed ?? false),
            // Serve the real MIME type rather than a neutral blob. A browser that
            // receives application/octet-stream opens a PDF in a text editor and
            // tells the user the file is corrupt; the original type is safe here
            // because the response is an attachment, never rendered on our origin.
            $mime,
        );
    }

    /**
     * Preview a decrypted file in the browser.
     *
     * Same authorization as download(), but limited to inert MIME types and
     * served with a sandboxing CSP so the document cannot reach back into the
     * app origin.
     */
    public function preview(Request $request)
    {
        [$record, $path] = $this->authorizePath($request);

        $content = FileEncryptionService::decrypt($path, (bool) ($record->is_compressed ?? false));

        if ($content === null || $content === '') {
            abort(404);
        }

        $mimeType = $this->previewMimeType($path, $record->mime_type ?? null);
        $originalName = (string) ($record->original_name ?? '');
        $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        $mimeRecord = strtolower((string) ($record->mime_type ?? ''));

        $jenis = 'other';
        $rawUrl = null;
        $docxHtml = null;

        if (str_contains($mimeRecord, 'wordprocessingml') || $ext === 'docx') {
            $jenis = 'docx';
            $docxHtml = \App\Services\DocxTemplateService::toHtml($content);
        } elseif ($mimeType === 'application/pdf') {
            $jenis = 'pdf';
            $rawUrl = route('file.preview.raw', ['path' => $path]);
        } elseif (in_array($mimeType, self::INLINE_MIME_TYPES, true)) {
            $jenis = 'image';
            $rawUrl = route('file.preview.raw', ['path' => $path]);
        }

        return response()->view('file-preview', [
            'nama' => $this->safeDownloadName($record, $path),
            'mime' => $mimeRecord ?: $mimeType,
            'ukuran' => strlen($content),
            'jenis' => $jenis,
            'rawUrl' => $rawUrl,
            'docxHtml' => $docxHtml,
            'downloadUrl' => route('file.download', ['path' => $path]),
        ]);
    }

    /**
     * Isi mentah berkas untuk ditanam di halaman pratinjau HTML (PDF/gambar).
     * Tetap dibatasi MIME aman + header sandbox.
     */
    public function previewRaw(Request $request)
    {
        [$record, $path] = $this->authorizePath($request);

        $content = FileEncryptionService::decrypt($path, (bool) ($record->is_compressed ?? false));

        if ($content === null || $content === '') {
            abort(404);
        }

        $mimeType = $this->previewMimeType($path, $record->mime_type ?? null);

        if (! in_array($mimeType, self::INLINE_MIME_TYPES, true)) {
            abort(404);
        }

        return response($content)
            ->header('Content-Type', $mimeType)
            ->header('Content-Disposition', 'inline; filename="'.$this->safeDownloadName($record, $path).'"')
            ->header('X-Content-Type-Options', 'nosniff')
            ->header('Cache-Control', 'no-store, private')
            ->header(
                'Content-Security-Policy',
                "default-src 'none'; img-src 'self' data:; object-src 'self'; sandbox"
            );
    }

    /**
     * Resolve + authorize the requested path, or abort.
     *
     * A 404 (not 403) is returned for both "no such file" and "not yours", so
     * the endpoint cannot be used to probe for other users' documents.
     *
     * @return array{0: \Illuminate\Database\Eloquent\Model, 1: string}
     */
    private function authorizePath(Request $request): array
    {
        $path = $request->query('path');

        if (! is_string($path) || $path === '') {
            abort(404);
        }

        // Storage paths in this app are always relative to the disk root.
        if (str_contains($path, '..') || str_starts_with($path, '/') || str_contains($path, '\\')) {
            abort(403, 'Invalid path');
        }

        $record = $this->fileAccess->resolveAuthorizedRecord($path, $request->user());

        if (! $record || ! Storage::exists($path)) {
            abort(404);
        }

        return [$record, $path];
    }

    /**
     * Determine a safe MIME type for inline preview.
     *
     * The stored file's MIME type is trusted first because the stored path is a
     * hash with a meaningless extension — an uploaded "foto.jpg" that was
     * gzipped and encrypted has no usable extension to sniff. But it is only ever
     * used after being checked against the inline allow-list by the caller.
     */
    private function previewMimeType(string $path, ?string $storedMimeType = null): string
    {
        if ($storedMimeType !== null && in_array($storedMimeType, self::INLINE_MIME_TYPES, true)) {
            return $storedMimeType;
        }

        $detected = Storage::mimeType($path);

        if (in_array($detected, self::INLINE_MIME_TYPES, true)) {
            return $detected;
        }

        // Storage's sniffer can be imprecise; fall back to the extension when it
        // maps to an allowed type.
        $byExtension = [
            'pdf' => 'application/pdf',
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'webp' => 'image/webp',
            'gif' => 'image/gif',
        ];

        $extension = Str::lower(pathinfo($path, PATHINFO_EXTENSION));

        return $byExtension[$extension] ?? 'application/octet-stream';
    }

    /**
     * Force a download name that is safe for the Content-Disposition header.
     *
     * The archive's own original_name is preferred when it exists: the stored
     * path is a random hash, so the extension there is meaningless and a user
     * would get "dokumen.xY9kZ" instead of "SK-Pengangkatan-2026.pdf".
     */
    private function safeDownloadName(mixed $record, string $path): string
    {
        $label = $record->original_name
            ?? $record->nomor_surat
            ?? $record->judul
            ?? $record->agenda
            ?? $record->perihal
            ?? null;

        // The stored name is what the bytes actually are; when no original name
        // was recorded (records created before the metadata columns existed) fall
        // back to the stored extension rather than the record's label.
        $extension = $record->original_name
            ? pathinfo((string) $record->original_name, PATHINFO_EXTENSION)
            : pathinfo($path, PATHINFO_EXTENSION);

        $base = $label
            ? preg_replace('/[^A-Za-z0-9._-]/', '-', (string) $label)
            : 'dokumen';

        $base = trim((string) $base, '-') ?: 'dokumen';

        return $extension ? $base.'.'.$extension : $base;
    }
}
