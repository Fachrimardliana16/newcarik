<?php

namespace App\Services;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class QrCodeService
{
    /**
     * Generate branded QR Code
     *
     * @param  string  $data  Content to be encoded
     * @param  string|null  $filename  Output filename (optional)
     * @return string|bool Path to generated file or content
     */
    public static function generate(string $data, ?string $filename = null, bool $asBase64 = false)
    {
        // The QR modules are always black. The brand colour is applied around
        // the code (label/frame), because tinting the modules drops the contrast
        // ratio scanners need and some readers start failing to decode.
        $r = 0;
        $g = 0;
        $b = 0;

        $logoPath = SettingsService::get('logo_light');

        // SVG is used unconditionally: it is dependency-free, stays vector when
        // embedded in a PDF, and needs neither Imagick nor GD.
        $format = 'svg';

        // Initialize QR Generator
        $qr = QrCode::format($format)
            ->size(300)
            ->color($r, $g, $b) // Brand color
            ->style('square') // Ensure square blocks
            ->margin(1)
            ->errorCorrection('H'); // High error correction

        // Generate base QR
        $content = $qr->generate($data);

        // Inject Logo if exists
        if ($logoPath && Storage::disk('public')->exists($logoPath)) {
            $fullLogoPath = Storage::disk('public')->path($logoPath);
            $content = self::injectLogoIntoSVG($content, $fullLogoPath);
        }

        if ($asBase64) {
            $mime = 'image/svg+xml';

            return 'data:'.$mime.';base64,'.base64_encode($content);
        }

        // If filename provided, save to storage
        if ($filename) {
            Storage::disk('public')->put($filename, $content);

            return $filename;
        }

        return $content;
    }

    /**
     * Inject logo into SVG string
     */
    private static function injectLogoIntoSVG(string $svgContent, string $logoPath): string
    {
        // 1. Get Logo Data
        if (! file_exists($logoPath)) {
            return $svgContent;
        }

        $logoData = file_get_contents($logoPath);
        $ext = strtolower(pathinfo($logoPath, PATHINFO_EXTENSION));
        $mime = match ($ext) {
            'png' => 'image/png',
            'jpg', 'jpeg' => 'image/jpeg',
            'gif' => 'image/gif',
            'svg' => 'image/svg+xml',
            default => 'application/octet-stream'
        };
        $base64Logo = 'data:'.$mime.';base64,'.base64_encode($logoData);

        // 2. Calculate Position (Assumes 300x300 QR as set above)
        // Parse current width/height from SVG if possible, or assume 300.
        // Simple-qrcode usually sets viewbox 0 0 size size.
        // Let's assume size 300.
        $size = 300;
        $logoSize = $size * 0.22; // 22% size
        $x = ($size - $logoSize) / 2;
        $y = ($size - $logoSize) / 2;

        // 3. Create Image Tag and Background Rect
        // Note: 'href' attribute for SVG image (modern), 'xlink:href' for older compatibility if needed.
        // usage: <image x="..." y="..." width="..." height="..." href="..." />

        $bgSize = $logoSize; // Background same size or slightly larger if needed
        $bgX = $x;
        $bgY = $y;

        // Use a white rect to clear the QR codes behind the logo
        $rectTag = sprintf(
            '<rect x="%s" y="%s" width="%s" height="%s" fill="white" />',
            $bgX, $bgY, $bgSize, $bgSize
        );

        $imageTag = sprintf(
            '<image x="%s" y="%s" width="%s" height="%s" href="%s" preserveAspectRatio="xMidYMid meet" />',
            $x, $y, $logoSize, $logoSize, $base64Logo
        );

        // 4. Inject before closing tag
        return str_replace('</svg>', $rectTag.$imageTag.'</svg>', $svgContent);
    }

    /**
     * The public URL a QR code encodes.
     *
     * The path segment is encoded by hand. route() leaves '/' alone, so a code
     * containing a slash used to produce /validate/QR/2026/001 — which resolves
     * to no route at all, meaning a genuine letter could not be verified from
     * its own QR. Codes are typed free-form in the resource, so a slash is
     * possible.
     *
     * The base comes from the route's URI rather than route() with a blank
     * placeholder, because a required parameter cannot be blanked.
     */
    public static function getValidationUrl(string $code): string
    {
        $route = Route::getRoutes()->getByName('val.document');
        $pattern = $route?->uri() ?? 'validate/{code}';

        $base = str_replace('{code}', '', $pattern);

        return rtrim(url('/'.trim($base, '/')), '/').'/'.rawurlencode($code);
    }
}
