<?php

namespace App\Observers;

use App\Jobs\SendEmailNotification;
use App\Models\Disposisi;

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
        }
    }
}
