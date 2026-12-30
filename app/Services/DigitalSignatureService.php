<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Crypt;

/**
 * RSA signing for outgoing letters.
 *
 * The private key is stored encrypted at rest (Crypt::encryptString), so a leaked
 * database dump does not hand out signing keys. Verification deliberately uses
 * the PUBLIC key, which is stored in plaintext on purpose: anyone holding it —
 * including the public QR scan page — must be able to prove a signature is
 * genuine without being able to forge one.
 */
class DigitalSignatureService
{
    /**
     * Generate RSA Key Pair for a user
     */
    public static function generateKeyPair(User $user): void
    {
        $config = [
            'digest_alg' => 'sha256',
            'private_key_bits' => 2048,
            'private_key_type' => OPENSSL_KEYTYPE_RSA,
        ];

        // Windows: php.exe tidak menemukan openssl.cnf sendiri, sehingga
        // openssl_pkey_new() mengembalikan false dan openssl_pkey_export()
        // melempar "Cannot get key from parameter 1". Linux memakai lokasi
        // bawaannya; kalau ada, arahkan eksplisit lewat config.
        $opensslConfig = getenv('OPENSSL_CONF')
            ?: (defined('PHP_BINARY') && @file_exists(dirname(PHP_BINARY) . '/extras/ssl/openssl.cnf')
                ? dirname(PHP_BINARY) . '/extras/ssl/openssl.cnf'
                : null);

        if ($opensslConfig) {
            $config['config'] = $opensslConfig;
        }

        // Create the keypair
        $res = openssl_pkey_new($config);

        if ($res === false) {
            // Tanpa pemeriksaan ini, kegagalan OpenSSL menyimpan string kosong
            // yang terenkripsi, dan pengguna tampak punya kunci padahal tidak.
            throw new \RuntimeException(
                'Gagal membuat kunci RSA: '.(openssl_error_string() ?: 'OpenSSL menolak konfigurasi')
            );
        }

        // Get private key
        $privKey = '';
        openssl_pkey_export($res, $privKey, null, $config);

        if ($privKey === '') {
            throw new \RuntimeException('Kunci privat kosong setelah ekspor.');
        }

        // Get public key
        $details = openssl_pkey_get_details($res);

        if (! is_array($details) || empty($details['key'])) {
            throw new \RuntimeException('Kunci publik gagal dibaca.');
        }

        // Save to user (encrypt private key)
        $user->signature_private_key = Crypt::encryptString($privKey);
        $user->signature_public_key = $details['key'];
        $user->save();
    }

    /**
     * Sign data with user's private key
     */
    public static function sign(User $user, string $data): ?string
    {
        if (! $user->signature_private_key) {
            return null;
        }

        try {
            $privateKey = Crypt::decryptString($user->signature_private_key);

            openssl_sign($data, $signature, $privateKey, OPENSSL_ALGO_SHA256);

            return base64_encode($signature);
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * Verify signature
     */
    public static function verify(string $data, string $signature, string $publicKey): bool
    {
        if ($signature === '' || $publicKey === '') {
            return false;
        }

        $binarySignature = base64_decode($signature, true);

        if ($binarySignature === false) {
            return false;
        }

        return openssl_verify($data, $binarySignature, $publicKey, OPENSSL_ALGO_SHA256) === 1;
    }

    /**
     * The exact bytes a signed letter commits to.
     *
     * This lives here rather than inline at each call site because the signer and
     * the verifier MUST derive the same string. If they drift apart, a genuine
     * signature stops verifying — which is precisely the failure mode that makes
     * the public validation page useless, and one nobody notices until someone
     * scans a real letter.
     */
    public static function signingPayloadNota(\App\Models\NotaDinas $nota): string
    {
        return $nota->nomor_nota
            .'|'.optional($nota->tanggal)->format('Y-m-d')
            .'|'.$nota->perihal
            .'|'.$nota->jenis
            .'|'.$nota->tujuan_user_id;
    }

    public static function signingPayload(\App\Models\SuratKeluar $surat, ?string $plh = null): string
    {
        $payload = $surat->nomor_surat
            .'|'.$surat->tanggal_surat->format('Y-m-d')
            .'|'.$surat->perihal;

        if ($plh !== null && $plh !== '') {
            $payload .= '|Plh:'.$plh;
        }

        return $payload;
    }
}
