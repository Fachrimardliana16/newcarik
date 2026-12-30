<?php

namespace App\Livewire;

use App\Models\SearchLog;
use App\Models\SuratKeluar;
use App\Models\SuratMasuk;
use App\Services\DigitalSignatureService;
use App\Services\SettingsService;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Livewire\Component;

class LandingPage extends Component
{
    public $search = '';

    public $resultMasuk = null;

    public $resultKeluar = null;

    public $companyName = '';

    public $logoLight = '';

    public $primaryColor = '';

    public $activeTab = 'tracking';

    public $verificationCode = '';

    public $verificationResult = null;

    public $verificationValid = false;

    public function mount()
    {
        $this->companyName = SettingsService::getCompanyName();
        $this->logoLight = SettingsService::getLogoLight();
        $this->primaryColor = SettingsService::getPrimaryColor();
    }

    public function setActiveTab($tab)
    {
        $this->activeTab = $tab;
        $this->resultMasuk = null;
        $this->resultKeluar = null;
        $this->verificationResult = null;
        $this->verificationValid = false;
    }

    public function performSearch()
    {
        $term = trim((string) $this->search);

        if ($term === '') {
            $this->resultMasuk = null;
            $this->resultKeluar = null;

            return;
        }

        if (mb_strlen($term) > 100) {
            session()->flash('error', 'Kata kunci pencarian maksimal 100 karakter.');

            return;
        }

        if (RateLimiter::tooManyAttempts('landing-search:'.request()->ip(), 30)) {
            session()->flash('error', 'Terlalu banyak pencarian. Coba lagi beberapa saat lagi.');

            return;
        }
        RateLimiter::hit('landing-search:'.request()->ip(), 60);

        // Escape wildcard LIKE agar input tidak menjadi pola %...% liar.
        $escaped = addcslashes($term, '%_\\');

        // Halaman publik hanya boleh melacak naskah bersifat terbuka (B/Biasa);
        // naskah Terbatas/Rahasia/Sangat Rahasia tidak boleh bocor lewat pencarian publik.
        $terbuka = function ($q) {
            $q->where(function ($k) {
                $k->whereNull('keamanan')->orWhere('keamanan', '')
                    ->orWhereRaw('upper(keamanan) = ?', ['B'])
                    ->orWhereRaw('lower(keamanan) = ?', ['biasa']);
            })->where(function ($s) {
                $s->whereNull('sifat')->orWhere('sifat', '<>', 'Rahasia');
            });
        };

        $this->resultMasuk = SuratMasuk::with(['statusSurat'])
            ->where($terbuka)
            ->where(function ($q) use ($escaped) {
                $q->where('nomor_surat', 'like', "%{$escaped}%")
                    ->orWhere('nomor_agenda', 'like', "%{$escaped}%");
            })
            ->first();

        $this->resultKeluar = SuratKeluar::with(['statusSurat'])
            ->where($terbuka)
            ->where('nomor_surat', 'like', "%{$escaped}%")
            ->first();

        if (! $this->resultMasuk && ! $this->resultKeluar) {
            session()->flash('error', 'Surat tidak ditemukan.');
        } else {
            $this->dispatch('scroll-to-results');
        }

        SearchLog::create([
            'keyword' => Str::limit($term, 100, ''),
            'type' => 'tracking',
            'is_found' => ($this->resultMasuk || $this->resultKeluar),
            'ip_address' => request()->ip(),
            'user_agent' => Str::limit((string) request()->userAgent(), 500, ''),
        ]);
    }

    public function verifyDocument()
    {
        $this->verificationResult = null;
        $this->verificationValid = false;

        $code = trim((string) $this->verificationCode);

        if ($code === '') {
            return;
        }

        if (strlen($code) > 100) {
            session()->flash('verification_error', 'Kode validasi tidak valid.');

            return;
        }

        if (RateLimiter::tooManyAttempts('landing-verify:'.request()->ip(), 20)) {
            session()->flash('verification_error', 'Terlalu banyak percobaan verifikasi. Coba lagi nanti.');

            return;
        }
        RateLimiter::hit('landing-verify:'.request()->ip(), 60);

        $surat = SuratKeluar::with(['penandatangan', 'statusSurat'])
            ->where('qr_code', $code)
            ->first();

        if (! $surat) {
            session()->flash('verification_error', 'Kode validasi tidak ditemukan atau dokumen tidak sah.');
        } else {
            // Sama seperti halaman /validate/{code}: bukti keaslian adalah
            // verifikasi tanda tangan RSA terhadap kunci publik penanda tangan.
            $signer = $surat->actual_signer_id ? \App\Models\User::find($surat->actual_signer_id) : null;
            $this->verificationValid = $surat->status === 'Selesai'
                && ! empty($surat->signature_hash)
                && $signer?->signature_public_key
                && DigitalSignatureService::verify(
                    DigitalSignatureService::signingPayload($surat, $surat->signed_by_plh),
                    $surat->signature_hash,
                    $signer->signature_public_key
                );

            $this->verificationResult = $surat;

            if (! $this->verificationValid) {
                session()->flash('verification_error', 'Tanda tangan elektronik dokumen tidak valid atau dokumen belum final.');
            } else {
                $this->dispatch('scroll-to-results');
            }
        }

        SearchLog::create([
            'keyword' => Str::limit($code, 100, ''),
            'type' => 'verification',
            'is_found' => ($this->verificationResult !== null),
            'ip_address' => request()->ip(),
            'user_agent' => Str::limit((string) request()->userAgent(), 500, ''),
        ]);
    }

    public function render()
    {
        return view('livewire.landing-page')->layout('layouts.guest');
    }
}
