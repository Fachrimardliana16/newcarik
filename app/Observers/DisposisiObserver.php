<?php

namespace App\Observers;

use App\Jobs\SendEmailNotification;
use App\Models\Disposisi;
use App\Models\StatusSurat;

class DisposisiObserver
{
    /**
     * Handle the Disposisi "created" event.
     */
    public function created(Disposisi $disposisi): void
    {
        $recipient = $disposisi->kepadaUser;
        $sender = $disposisi->dariUser;

        // Determine the surat (could be SuratMasuk or SuratKeluar)
        $surat = $disposisi->suratMasuk ?? $disposisi->suratKeluar;
        $nomorSurat = $surat?->nomor_surat ?? 'N/A';
        $suratType = $disposisi->surat_masuk_id ? 'Surat Masuk' : 'Surat Keluar';

        \App\Support\Notify::send($recipient, 'Disposisi Baru', "**{$sender->name}** mengirim disposisi untuk {$suratType}: **{$nomorSurat}**", 'primary', route('panel.app.resource.show', ['resource' => 'disposisi', 'record' => $disposisi]));

        // Async email notification via queue
        if ($recipient?->email) {
            SendEmailNotification::dispatch(
                $recipient->id,
                'Disposisi Baru: '.$nomorSurat,
                "{$sender->name} mengirim disposisi untuk {$suratType}: {$nomorSurat}. Instruksi: {$disposisi->instruksi}"
            );
        }

        // Re-disposisi: disposisi sebelumnya yang diterima pengirim ini
        // ditandai Diteruskan sebelum rantai berlanjut.
        if ($disposisi->surat_masuk_id) {
            Disposisi::where('surat_masuk_id', $disposisi->surat_masuk_id)
                ->whereKeyNot($disposisi->id)
                ->where('kepada_user_id', $disposisi->dari_user_id)
                ->whereNotIn('status', ['Selesai', 'Diteruskan', 'Dikembalikan'])
                ->update(['status' => 'Diteruskan', 'updated_at' => now()]);
        }

        // Perbarui status surat masuk mengikuti disposisi yang baru dibuat.
        if ($disposisi->surat_masuk_id && $disposisi->suratMasuk && $disposisi->suratMasuk->status !== 'Selesai') {
            $jumlah = Disposisi::where('surat_masuk_id', $disposisi->surat_masuk_id)->count();

            $disposisi->suratMasuk->update([
                'status' => $jumlah > 1 ? 'Diproses' : 'Didisposisi',
                'tujuan_user_id' => $disposisi->kepada_user_id,
            ]);
        }
    }

    /**
     * Handle the Disposisi "updated" event.
     */
    public function updated(Disposisi $disposisi): void
    {
        if ($disposisi->isDirty('status')) {
            // Notify Sender that status changed (e.g. from Pending to Selesai)
            $recipient = $disposisi->dariUser;
            $actor = $disposisi->kepadaUser; // Assuming updated by recipient

            \App\Support\Notify::send($recipient, 'Update Disposisi', "**{$actor->name}** mengubah status disposisi menjadi: **{$disposisi->status}**", 'success', null);

            if ($disposisi->status === 'Selesai' && $disposisi->surat_masuk_id) {
                // Tandai seluruh rantai disposisi surat ini selesai.
                Disposisi::where('surat_masuk_id', $disposisi->surat_masuk_id)
                    ->whereKeyNot($disposisi->id)
                    ->where('status', '!=', 'Selesai')
                    ->update([
                        'status' => 'Selesai',
                        'selesai_pada' => now(),
                        'updated_at' => now(),
                    ]);

                $suratMasuk = $disposisi->suratMasuk;

                if ($suratMasuk) {
                    $signedId = StatusSurat::whereRaw('lower(nama) = ?', ['signed'])->value('id');

                    $suratMasuk->forceFill([
                        'status' => 'Selesai',
                        'status_surat_id' => $signedId ?? $suratMasuk->status_surat_id,
                    ]);
                    $suratMasuk->saveQuietly();
                    \App\Services\ArsipService::arsipkanSuratMasuk($suratMasuk);

                    if ($suratMasuk->surat_keluar_id) {
                        $suratKeluar = \App\Models\SuratKeluar::find($suratMasuk->surat_keluar_id);

                        if ($suratKeluar) {
                            $suratKeluar->forceFill([
                                'status' => 'Selesai',
                                'status_surat_id' => $signedId ?? $suratKeluar->status_surat_id,
                            ]);
                            $suratKeluar->saveQuietly();
                        }
                    }
                }
            }
        }
    }
}
