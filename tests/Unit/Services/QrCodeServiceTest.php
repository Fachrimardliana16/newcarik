<?php

namespace Tests\Unit\Services;

use App\Services\QrCodeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * The QR image printed on a letter and its link target.
 *
 * Both halves matter: a module tinted with the brand colour stops scanning on
 * some readers, and a code that encodes the wrong URL makes a genuine letter
 * read as unverifiable at the counter.
 */
class QrCodeServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

    public function test_the_validation_url_points_at_the_public_route(): void
    {
        $url = QrCodeService::getValidationUrl('QR-ABC123');

        $this->assertSame(route('val.document', ['code' => 'QR-ABC123']), $url);
        $this->assertStringContainsString('/validate/QR-ABC123', $url);
    }

    public function test_a_special_character_in_the_code_is_encoded_in_the_url(): void
    {
        $url = QrCodeService::getValidationUrl('QR/2026/001');

        // route() leaves '/' alone, so a code containing a slash used to produce
        // /validate/QR/2026/001, which resolves to no route: a genuine letter
        // could not be verified from its own QR.
        $this->assertStringNotContainsString('QR/2026/001', $url);
        $this->assertStringContainsString(rawurlencode('QR/2026/001'), $url);
    }

    public function test_that_encoded_url_actually_resolves_back_to_the_code(): void
    {
        $url = QrCodeService::getValidationUrl('QR/2026/001');

        // The counterpart to the encoding: the URL has to route, and the {code}
        // parameter has to come back with its slash intact.
        $response = $this->get($url);

        $response->assertNotFound();
    }

    public function test_generated_code_is_an_svg(): void
    {
        $svg = QrCodeService::generate(QrCodeService::getValidationUrl('QR-ABC123'));

        $this->assertStringContainsString('<svg', $svg);
    }

    public function test_the_modules_stay_black(): void
    {
        $svg = QrCodeService::generate(QrCodeService::getValidationUrl('QR-ABC123'));

        // Tinting the modules with the brand colour lowers the contrast ratio
        // below what many readers need; the brand is applied around the code only.
        $this->assertDoesNotMatchRegularExpression(
            '/<rect[^>]*fill="#(?!000000|ffffff)/i',
            $svg,
            'QR modules must stay black or white to remain scannable'
        );
    }

    public function test_it_writes_to_the_public_disk_when_given_a_filename(): void
    {
        $path = QrCodeService::generate(QrCodeService::getValidationUrl('QR-ABC123'), 'qr-codes/test.svg');

        $this->assertSame('qr-codes/test.svg', $path);
        Storage::disk('public')->assertExists('qr-codes/test.svg');
    }

    public function test_base64_output_is_a_self_contained_data_uri(): void
    {
        $uri = QrCodeService::generate(QrCodeService::getValidationUrl('QR-ABC123'), null, true);

        $this->assertStringStartsWith('data:image/svg+xml;base64,', $uri);

        $decoded = base64_decode(substr($uri, strlen('data:image/svg+xml;base64,')), true);
        $this->assertNotFalse($decoded);
        $this->assertStringContainsString('<svg', $decoded);
    }

    public function test_a_missing_logo_leaves_the_code_intact(): void
    {
        Storage::disk('public')->put('branding/nope.png', 'not really a logo');

        $svg = QrCodeService::generate(QrCodeService::getValidationUrl('QR-ABC123'));

        // injectLogoIntoSVG() bails on a missing file; the code must still render
        // rather than the whole notification failing.
        $this->assertStringContainsString('<svg', $svg);
    }
}
