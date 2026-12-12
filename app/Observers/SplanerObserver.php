<?php

namespace App\Observers;

use App\Models\Splaner;

class SplanerObserver
{
    /**
     * Handle the Splaner "created" event.
     */
    public function created(Splaner $splaner): void
    {
        // If created by someone else (Admin) for a User
        if ($splaner->created_by !== $splaner->user_id && $splaner->user) {
            \App\Support\Notify::send($splaner->user, 'Agenda Baru Ditugaskan', "Admin telah menambahkan agenda baru untuk Anda: **{$splaner->title}** pada ".$splaner->start_time->format('d M Y H:i'), 'info', route('panel.app.resource.edit', ['resource' => 'splaner', 'record' => $splaner]));
        }
    }
}
