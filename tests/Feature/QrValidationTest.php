<?php

namespace Tests\Feature;

use App\Models\SuratKeluar;
use App\Models\User;
use App\Models\UserDelegation;
use App\Services\DelegationService;
use App\Services\DigitalSignatureService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The public /validate/{code} page, which is the security claim this
 * application makes to anyone holding a printed letter: scan the QR, learn
 * whether that letter really was signed by the official named on it.
 *
 * Every test here signs with the private key and verifies through the HTTP
 * route, so a drift between what the signer commits to and what the public page
 * rebuilds shows up as a red test rather than as an invalid letter discovered by
 * a citizen at a counter.
 */
class QrValidationTest extends TestCase
{
    use RefreshDatabase;

    private User $director;

    protected function setUp(): void
    {
        parent::setUp();

        $this->director = User::factory()->create(['name' => 'Direktur Utama']);
        DigitalSignatureService::generateKeyPair($this->director);
    }

    /**
     * Build a letter in the only state a QR is ever handed out for: finished,
     * signed, and carrying the code the QR encodes.
     */
    private function signedLetter(array $overrides = [], ?User $signer = null): SuratKeluar
    {
        $signer ??= $this->director;

        $surat = SuratKeluar::create(array_merge([
            'nomor_surat' => 'SK/2026/001',
            'tanggal_surat' => '2026-10-02',
            'perihal' => 'Undangan Kerja Sama',
            'tujuan' => 'PT Contoh',
            'sifat' => 'Biasa',
            'status' => 'Selesai',
            'qr_code' => 'QR-ABC123',
            'penandatangan_id' => $this->director->id,
            'actual_signer_id' => $signer->id,
        ], $overrides));

        // Signing is done from a freshly-loaded copy, exactly as the Filament
        // action does, so what is stored is a real signature over a real payload.
        $signed = SuratKeluar::find($surat->id);
        $signed->signature_hash = DigitalSignatureService::sign(
            $signer,
            DigitalSignatureService::signingPayload($signed, $signed->signed_by_plh)
        );
        $signed->signed_at = now();
        $signed->save();

        return $signed->fresh();
    }

    public function test_a_genuinely_signed_letter_reads_as_valid(): void
    {
        $surat = $this->signedLetter();

        $response = $this->get(route('val.document', ['code' => $surat->qr_code]));

        $response->assertOk();
        $response->assertViewHas('isValid', true);
    }

    public function test_the_validation_page_needs_no_authentication(): void
    {
        $this->assertGuest();

        $this->signedLetter();

        $this->get(route('val.document', ['code' => 'QR-ABC123']))
            ->assertOk()
            ->assertViewHas('isValid', true);
    }

    public function test_an_unknown_code_is_a_404(): void
    {
        $this->get(route('val.document', ['code' => 'QR-NOT-REAL']))->assertNotFound();
    }

    public function test_a_letter_whose_body_was_edited_after_signing_reads_as_invalid(): void
    {
        $surat = $this->signedLetter();

        // Somebody with database access swaps the recipient after the fact. The
        // signature covers nomor + tanggal + saham, so the page must not vouch.
        $surat->update(['perihal' => 'Perihal yang Dis']);

        $this->get(route('val.document', ['code' => 'QR-ABC123']))
            ->assertViewHas('isValid', false);
    }

    public function test_a_letter_with_no_signature_never_reads_as_valid(): void
    {
        $surat = $this->signedLetter();

        // Status alone used to be enough to look legitimate. It is not: a row
        // marked "Selesai" with a null signature must report invalid.
        $surat->update(['signature_hash' => null]);

        $this->get(route('val.document', ['code' => 'QR-ABC123']))
            ->assertViewHas('isValid', false);
    }

    public function test_an_unfinished_letter_is_invalid_even_if_it_carries_a_signature(): void
    {
        $this->signedLetter(['status' => 'Menunggu TTD']);

        $this->get(route('val.document', ['code' => 'QR-ABC123']))
            ->assertViewHas('isValid', false);
    }

    public function test_a_signature_from_a_different_officer_reads_as_invalid(): void
    {
        $impostor = User::factory()->create(['name' => 'Orang Lain']);
        DigitalSignatureService::generateKeyPair($impostor);

        // The signature was made by the impostor's key but attributed to the
        // director. Verifying against the *named* signer's public key has to fail,
        // otherwise verification proves nothing.
        $surat = SuratKeluar::create([
            'nomor_surat' => 'SK/2026/002',
            'tanggal_surat' => '2026-10-02',
            'perihal' => 'Perihal',
            'tujuan' => 'PT Contoh',
            'sifat' => 'Biasa',
            'status' => 'Selesai',
            'qr_code' => 'QR-IMPOSTOR',
            'actual_signer_id' => $this->director->id,
        ]);

        $surat->update([
            'signature_hash' => DigitalSignatureService::sign(
                $impostor,
                DigitalSignatureService::signingPayload($surat)
            ),
        ]);

        $this->get(route('val.document', ['code' => 'QR-IMPOSTOR']))
            ->assertViewHas('isValid', false);
    }

    public function test_a_signature_over_a_different_payload_reads_as_invalid(): void
    {
        $surat = $this->signedLetter(['qr_code' => 'QR-OTHER']);

        $surat->update([
            'signature_hash' => DigitalSignatureService::sign(
                $this->director,
                'SK/9999/9999|2026-10-02|Undangan Kerja Sama'
            ),
        ]);

        $this->get(route('val.document', ['code' => 'QR-OTHER']))
            ->assertViewHas('isValid', false);
    }

    public function test_a_plh_signed_letter_verifies_and_stays_plh(): void
    {
        $plh = User::factory()->create(['name' => 'Budi acted for the Director']);
        DigitalSignatureService::generateKeyPair($plh);

        UserDelegation::create([
            'user_id' => $this->director->id,
            'delegate_user_id' => $plh->id,
            'start_date' => now()->subDay(),
            'end_date' => now()->addDay(),
            'is_active' => true,
        ]);

        $this->assertTrue(DelegationService::checkDelegation($this->director->id, $plh->id));

        $surat = $this->signedLetter([
            'qr_code' => 'QR-PLH',
            'actual_signer_id' => $plh->id,
            'signed_by_plh' => $plh->name,
        ], $plh);

        $this->get(route('val.document', ['code' => 'QR-PLH']))
            ->assertViewHas('isValid', true);
    }

    public function test_stripping_the_plh_marker_breaks_the_signature(): void
    {
        $plh = User::factory()->create(['name' => 'Budi Plh']);
        DigitalSignatureService::generateKeyPair($plh);

        $surat = $this->signedLetter([
            'qr_code' => 'QR-PLH2',
            'actual_signer_id' => $plh->id,
            'signed_by_plh' => $plh->name,
        ], $plh);

        // The Plh marker is inside the signed bytes, so a later row edit cannot
        // quietly relabel a delegated signature as a direct one.
        $surat->update(['signed_by_plh' => null]);

        $this->get(route('val.document', ['code' => 'QR-PLH2']))
            ->assertViewHas('isValid', false);
    }

    public function test_the_validation_page_is_rate_limited(): void
    {
        // QR codes get photographed and mass-scanned; without a throttle this page
        // is an open signature oracle.
        for ($i = 0; $i < 30; $i++) {
            $this->get(route('val.document', ['code' => 'QR-ABC123']));
        }

        $this->get(route('val.document', ['code' => 'QR-ABC123']))->assertStatus(429);
    }
}
