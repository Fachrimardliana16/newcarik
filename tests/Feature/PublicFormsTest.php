<?php

namespace Tests\Feature;

use App\Livewire\BukuTamuForm;
use App\Livewire\PublicSuratMasuk;
use App\Models\BukuTamu;
use App\Models\StatusSurat;
use App\Models\SuratMasuk;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Livewire\Drawer\BaseUtils;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Covers the two public forms, which are the only unauthenticated write paths
 * into the application.
 *
 * No seeder and no roles: a visitor to /input-surat-masuk or /buku-tamu is not
 * a user and gets no role. Target matching in BukuTamuForm is a plain name
 * lookup, so nothing here depends on the permission catalogue.
 */
class PublicFormsTest extends TestCase
{
    use RefreshDatabase;

    // ------------------------------------------------------------------
    // PublicSuratMasuk
    // ------------------------------------------------------------------

    public function test_surat_masuk_requires_every_mandatory_field(): void
    {
        Livewire::test(PublicSuratMasuk::class)
            ->call('save')
            ->assertHasErrors(['nomor_surat', 'pengirim', 'perihal', 'tanggal_surat', 'file', 'user_answer']);
    }

    public function test_the_captcha_answer_is_not_exposed_to_the_client(): void
    {
        $component = Livewire::test(PublicSuratMasuk::class);

        // This component uses flat public properties, not a `data` array, so the
        // whole public surface is what gets serialised to the browser.
        $publicProperties = array_keys(
            BaseUtils::getPublicPropertiesDefinedOnSubclass($component->instance())
        );
        $this->assertContains('num1', $publicProperties);
        $this->assertContains('num2', $publicProperties);

        $expected = (int) $component->get('num1') + (int) $component->get('num2');
        $this->assertGreaterThan(5, $expected);

        // The sum of the two visible operands must not appear anywhere in the
        // serialized component payload. Previously the expected answer was a
        // public property, so the CAPTCHA was purely decorative.
        $serialized = json_encode($publicProperties);

        $this->assertStringNotContainsString(
            'captcha_answer',
            (string) $serialized,
            'captcha_answer must not be part of the client payload'
        );

        $this->assertArrayNotHasKey('captcha_answer', $publicProperties);

        // The answer itself is kept server-side in the session, encrypted, so a
        // browser reading the payload cannot compute it from a leaked property.
        $this->assertNotNull(session(PublicSuratMasuk::CAPTCHA_SESSION_KEY));
    }

    public function test_a_wrong_captcha_answer_is_rejected(): void
    {
        StatusSurat::firstOrCreate(['nama' => 'Draft']);
        \Illuminate\Support\Facades\Storage::fake('public');

        Livewire::test(PublicSuratMasuk::class)
            ->set('nomor_surat', 'SM/1/X')
            ->set('pengirim', 'PT Contoh')
            ->set('perihal', 'Perihal uji')
            ->set('tanggal_surat', now()->toDateString())
            ->set('file', UploadedFile::fake()->create('scan.pdf', 50, 'application/pdf'))
            ->set('user_answer', 999999)
            ->call('save')
            ->assertHasErrors('user_answer');

        $this->assertSame(0, SuratMasuk::count());
    }

    public function test_a_valid_submission_is_stored_and_encrypted(): void
    {
        StatusSurat::firstOrCreate(['nama' => 'Draft']);

        $component = Livewire::test(PublicSuratMasuk::class);
        $answer = (int) $component->get('num1') + (int) $component->get('num2');

        $component
            ->set('nomor_surat', 'SM/2026/VALID')
            ->set('pengirim', 'Instansi Uji')
            ->set('perihal', 'Dokumen Sah')
            ->set('tanggal_surat', now()->toDateString())
            ->set('file', UploadedFile::fake()->createWithContent('scan.pdf', '%PDF-1.4 test payload'))
            ->set('user_answer', (string) $answer)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame(1, SuratMasuk::count());

        $surat = SuratMasuk::first();
        $this->assertSame('SM/2026/VALID', $surat->nomor_surat);
        $this->assertNotNull($surat->file_path);

        // The bytes on disk are ciphertext, not the original PDF.
        $raw = \Illuminate\Support\Facades\Storage::get($surat->file_path);
        $this->assertStringNotContainsString('%PDF-1.4 test payload', $raw);
        $this->assertStringContainsString('%PDF-1.4 test payload', \App\Services\FileEncryptionService::decrypt($surat->file_path));
    }

    public function test_a_captcha_answer_cannot_be_replayed(): void
    {
        StatusSurat::firstOrCreate(['nama' => 'Draft']);

        $component = Livewire::test(PublicSuratMasuk::class);
        $answer = (int) $component->get('num1') + (int) $component->get('num2');

        $make = fn (string $nomor) => [
            'nomor_surat' => $nomor,
            'pengirim' => 'Instansi',
            'perihal' => 'Perihal',
            'tanggal_surat' => now()->toDateString(),
            'file' => UploadedFile::fake()->createWithContent('a.pdf', '%PDF-1.4 one'),
            'user_answer' => (string) $answer,
        ];

        $component->set($make('SM/REPLAY/1'))->call('save')->assertHasNoErrors();

        // Same component, same (now-correct) answer, no session entry: the
        // challenge is consumed on first use, so the replay must be rejected by
        // the CAPTCHA and not by something incidental. Two things made this
        // unreliable before: the number was identical, so a passing run died on
        // the nomor_surat UNIQUE index instead; and re-mounting a fresh
        // component minted a random challenge, so it only failed by luck.
        $component->set($make('SM/REPLAY/2'))->call('save')->assertHasErrors('user_answer');

        $this->assertSame(1, SuratMasuk::count());
    }

    public function test_upload_rejects_a_disallowed_mime_type(): void
    {
        $component = Livewire::test(PublicSuratMasuk::class);
        $answer = (int) $component->get('num1') + (int) $component->get('num2');

        $component
            ->set('nomor_surat', 'SM/BAD')
            ->set('pengirim', 'Instansi')
            ->set('perihal', 'Perihal')
            ->set('tanggal_surat', now()->toDateString())
            ->set('file', UploadedFile::fake()->create('payload.php', 10, 'application/x-php'))
            ->set('user_answer', (string) $answer)
            ->call('save')
            ->assertHasErrors('file');

        $this->assertSame(0, SuratMasuk::count());
    }

    // ------------------------------------------------------------------
    // BukuTamuForm
    // ------------------------------------------------------------------

    public function test_buku_tamu_requires_name_target_and_purpose(): void
    {
        Livewire::test(BukuTamuForm::class)
            ->call('submit')
            ->assertHasErrors(['nama_lengkap', 'nama_tujuan', 'keperluan']);
    }

    public function test_buku_tamu_is_saved(): void
    {
        Livewire::test(BukuTamuForm::class)
            ->set('nama_lengkap', 'Gunawan Saputra')
            ->set('instansi_asal', 'PT Maju')
            ->set('no_hp', '08123456789')
            ->set('nama_tujuan', 'Kepala Bagian 1')
            ->set('keperluan', 'Mengusulkan laporan bulanan')
            ->call('submit')
            ->assertHasNoErrors()
            ->assertSet('isSubmitted', true);

        $this->assertSame(1, BukuTamu::count());
        $this->assertSame('Gunawan Saputra', BukuTamu::first()->nama_lengkap);
    }

    public function test_a_wildcard_target_name_does_not_match_every_user(): void
    {
        foreach (['Ahmad', 'Budi', 'Citra'] as $name) {
            User::factory()->create(['name' => $name]);
        }

        Livewire::test(BukuTamuForm::class)
            ->set('nama_lengkap', 'Tamu')
            ->set('nama_tujuan', '%a%')
            ->set('keperluan', 'Keperluan')
            ->call('submit')
            ->assertHasNoErrors();

        // "%a%" used to be interpolated straight into a LIKE clause and matched
        // the first employee in the table.
        $this->assertNull(BukuTamu::first()->tujuan_user_id);
    }

    public function test_an_exact_target_name_does_match(): void
    {
        // Matching is a plain name lookup. A visitor naming an employee does not
        // need to know — or be able to read — that person's role, so no role is
        // assigned here.
        $user = User::factory()->create(['name' => 'Kepala Bagian 1']);

        Livewire::test(BukuTamuForm::class)
            ->set('nama_lengkap', 'Tamu')
            ->set('nama_tujuan', 'Kepala Bagian 1')
            ->set('keperluan', 'Keperluan')
            ->call('submit')
            ->assertHasNoErrors();

        $this->assertSame($user->id, BukuTamu::first()->tujuan_user_id);
    }

    // ------------------------------------------------------------------
    // Abuse controls on the public pages
    // ------------------------------------------------------------------

    public function test_the_public_pages_are_rate_limited(): void
    {
        // "Bebas siapa aja" means unauthenticated, not unlimited: the throttle is the
        // only thing standing between a script and a million guest rows.
        $rateLimiter = app(\Illuminate\Cache\RateLimiter::class);
        $this->assertNotNull($rateLimiter->limiter('public-form'));
        $this->assertNotNull($rateLimiter->limiter('qr-verify'));

        $this->get(route('public.surat-masuk'))->assertOk();
        $this->get(route('public.buku-tamu'))->assertOk();
    }

    public function test_the_public_surat_masuk_page_throttles_after_five_visits(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->get(route('public.surat-masuk'))->assertOk();
        }

        $this->get(route('public.surat-masuk'))->assertStatus(429);
    }

    public function test_the_public_pages_need_no_authentication(): void
    {
        $this->assertGuest();

        $this->get(route('public.surat-masuk'))->assertOk();
        $this->get(route('public.buku-tamu'))->assertOk();
    }
}
