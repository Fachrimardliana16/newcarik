<?php

namespace App\Livewire;

use App\Models\StatusSurat;
use App\Models\SuratMasuk;
use App\Services\FileEncryptionService;
use App\Services\SettingsService;
use Illuminate\Support\Facades\Crypt;
use Livewire\Component;
use Livewire\WithFileUploads;

class PublicSuratMasuk extends Component
{
    use WithFileUploads;

    public $nomor_surat;

    public $pengirim;

    public $perihal;

    public $isi_ringkas;

    public $tanggal_surat;

    public $file;

    public $user_answer;

    /** Operands shown in the challenge. The answer stays server-side. */
    public $num1;

    public $num2;

    public $companyName = '';

    public $logoLight = '';

    public $primaryColor = '';

    /**
     * Session key holding the encrypted CAPTCHA answer.
     *
     * The old implementation published the expected sum as a Livewire public
     * property, which meant the answer was in the page payload and in every
     * subsequent Livewire message — the CAPTCHA was decoration, not a control.
     * The answer now lives only in the server session, encrypted with APP_KEY.
     */
    /**
     * Server-side captcha challenge key.
     *
     * The answer lives here (encrypted) rather than on the component, so the
     * browser cannot read it out of the Livewire payload and skip the puzzle.
     */
    public const CAPTCHA_SESSION_KEY = 'public_surat_masuk_captcha';

    public function mount()
    {
        $this->generateCaptcha();
        $this->companyName = SettingsService::getCompanyName();
        $this->logoLight = SettingsService::getLogoLight();
        $this->primaryColor = SettingsService::getPrimaryColor();
    }

    public function generateCaptcha()
    {
        // Use a CSPRNG, not rand(): the operands are visible to the visitor and
        // a predictable pair makes the whole challenge scriptable.
        $num1 = random_int(3, 40);
        $num2 = random_int(3, 40);

        session()->put(self::CAPTCHA_SESSION_KEY, Crypt::encryptString((string) ($num1 + $num2)));

        $this->num1 = $num1;
        $this->num2 = $num2;
    }

    public function save()
    {
        $this->validate([
            'nomor_surat' => 'required|string|max:255',
            'pengirim' => 'required|string|max:255',
            'perihal' => 'required|string|max:255',
            'tanggal_surat' => 'required|date',
            'file' => 'required|file|mimes:pdf,jpg,jpeg,png|max:10240',
            'user_answer' => 'required|numeric',
        ]);

        if (! $this->captchaMatches()) {
            $this->addError('user_answer', 'Jawaban CAPTCHA salah.');
            $this->generateCaptcha();
            $this->reset('user_answer');

            return;
        }

        // Jangan percaya MIME dari klien: periksa magic bytes berkas.
        if (! \App\Support\BerkasAman::sah($this->file, ['pdf', 'jpg', 'jpeg', 'png'])) {
            $this->addError('file', \App\Support\BerkasAman::alasan($this->file, ['pdf', 'jpg', 'jpeg', 'png']));
            $this->generateCaptcha();

            return;
        }

        $statusDraft = StatusSurat::where('nama', 'Draft')->first();

        $filePath = FileEncryptionService::encryptAndStore($this->file, 'surat-masuk');

        SuratMasuk::create([
            'nomor_surat' => $this->nomor_surat,
            'nomor_agenda' => 'AGD-'.date('YmdHis').'-'.random_int(10, 99),
            'pengirim' => $this->pengirim,
            'perihal' => $this->perihal,
            'tanggal_surat' => $this->tanggal_surat,
            'tanggal_diterima' => now(),
            'isi_ringkas' => $this->isi_ringkas,
            'file_path' => $filePath,
            'sifat' => 'Biasa', // Default for public
            'status' => 'Menunggu Verifikasi', // Antrean verifikasi TU/Sekretaris
            'status_surat_id' => $statusDraft?->id,
        ]);

        session()->flash('success', 'Surat berhasil dikirim dan menunggu verifikasi bagian Sekretariat.');

        $this->reset(['nomor_surat', 'pengirim', 'perihal', 'isi_ringkas', 'tanggal_surat', 'file', 'user_answer']);
        $this->generateCaptcha();
    }

    /**
     * Compare the visitor's answer against the session-held one, then consume
     * the challenge so a captured answer cannot be replayed.
     */
    private function captchaMatches(): bool
    {
        $encrypted = session()->pull(self::CAPTCHA_SESSION_KEY);

        if (! is_string($encrypted)) {
            return false;
        }

        try {
            $expected = Crypt::decryptString($encrypted);
        } catch (\Throwable $e) {
            return false;
        }

        return (string) (int) $this->user_answer === $expected;
    }

    public function render()
    {
        return view('livewire.public-surat-masuk')->layout('layouts.guest');
    }
}
