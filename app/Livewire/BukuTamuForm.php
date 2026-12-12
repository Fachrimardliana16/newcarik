<?php

namespace App\Livewire;

use App\Models\BukuTamu;
use App\Models\User;
use App\Services\SettingsService;
use Livewire\WithFileUploads;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class BukuTamuForm extends Component
{
    public string $nama_lengkap = '';

    public string $instansi_asal = '';

    public string $no_hp = '';

    public string $nama_tujuan = '';

    public string $keperluan = '';

    public ?array $data = [];

    public bool $isSubmitted = false;

    public $companyName = '';

    public $logoLight = '';

    public $primaryColor = '';

    public function mount(): void
    {
        $this->companyName = SettingsService::getCompanyName();
        $this->logoLight = SettingsService::getLogoLight();
        $this->primaryColor = SettingsService::getPrimaryColor();

    }

    public function submit(): void
    {
        $this->validate([
            'nama_lengkap' => ['required', 'string', 'max:255'],
            'instansi_asal' => ['nullable', 'string', 'max:255'],
            'no_hp' => ['nullable', 'string', 'max:255'],
            'nama_tujuan' => ['required', 'string', 'max:255'],
            'keperluan' => ['required', 'string', 'max:65535'],
        ]);

        try {
            $data = [
                'nama_lengkap' => $this->nama_lengkap,
                'instansi_asal' => $this->instansi_asal,
                'no_hp' => $this->no_hp,
                'nama_tujuan' => $this->nama_tujuan,
                'keperluan' => $this->keperluan,
            ];

            $data['waktu_kunjungan'] = now();
            $data['status'] = 'Menunggu';

            // Match the target employee by exact name, not a LIKE pattern. A
            // '%' from user input turns this into a wildcard scan that probes
            // the user table (nama_tujuan = "%a%" matches most employees).
            $targetUser = null;
            if (! empty($data['nama_tujuan'])) {
                $targetUser = User::whereRaw('LOWER(name) = ?', [mb_strtolower(trim($data['nama_tujuan']))])
                    ->first();

                if ($targetUser) {
                    $data['tujuan_user_id'] = $targetUser->id;
                }
            }

            $bukuTamu = BukuTamu::create($data);

            // Log the fact of a submission, never its contents: nama, no HP,
            // instansi and keperluan are PII and must not reach the log file.
            Log::info('BukuTamu submitted', [
                'buku_tamu_id' => $bukuTamu->id,
                'matched_target_user_id' => $targetUser?->id,
            ]);

            if ($targetUser) {
                \App\Support\Notify::send([$targetUser], 'Tamu Baru Menunggu', "Tamu atas nama **{$bukuTamu->nama_lengkap}** sedang menunggu Anda di meja resepsionis.", 'warning', null);
            }

            // whereHas, not User::role(): an anonymous visitor can submit before
            // any role has been seeded, and User::role() throws RoleDoesNotExist
            // in that case — a 500 on a public page.
            $admins = User::whereHas(
                'roles',
                fn ($query) => $query->whereIn('name', ['admin', 'super_admin'])
            )->get();
            if ($admins->isNotEmpty()) {
                \App\Support\Notify::send($admins->all(), 'Buku Tamu Diisi', "Tamu baru: **{$bukuTamu->nama_lengkap}** mencari **{$bukuTamu->nama_tujuan}**.", 'primary', route('panel.admin.resource.index', 'buku-tamu'));
            }

            $this->isSubmitted = true;

        } catch (ValidationException $e) {
            throw $e; // Re-throw so Livewire handles it and shows errors
        } catch (\Exception $e) {
            // Log internally, but return a generic message: the exception text
            // can leak table names, file paths and other internals.
            Log::error('BukuTamu Submit Failed', [
                'exception' => $e::class,
            ]);
            session()->flash('error', 'Terjadi kesalahan sistem. Silakan coba lagi.');
        }
    }

    public function isiLagi(): void
    {
        $this->reset(['nama_lengkap', 'instansi_asal', 'no_hp', 'nama_tujuan', 'keperluan', 'isSubmitted']);
        $this->resetValidation();
    }

    public function render()
    {
        return view('livewire.buku-tamu-form')->layout('layouts.guest');
    }
}
