<?php

namespace App\Console\Commands;

use App\Models\Splaner;
use App\Models\User;
use Illuminate\Console\Command;

class NotifyUpcomingAgenda extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:notify-upcoming-agenda';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Kirim notifikasi pengingat agenda yang akan berlangsung hari ini';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $todayAgendas = Splaner::whereDate('start_time', today())
            ->where('status', 'Dijadwalkan')
            ->get();

        // whereHas, not User::role(): RoleDoesNotExist throws if 'admin' has not
        // been seeded, and this runs from the scheduler with no request context.
        $admins = User::whereHas(
            'roles',
            fn ($query) => $query->whereIn('name', ['admin', 'super_admin'])
        )->get();

        foreach ($todayAgendas as $agenda) {
            // Notify Assigned User
            if ($agenda->user) {
                \App\Support\Notify::send($agenda->user, 'Pengingat Agenda Hari Ini', "Agenda Anda: **{$agenda->title}** akan berlangsung hari ini pukul ".$agenda->start_time->format('H:i'), 'warning', route('panel.app.resource.edit', ['resource' => 'splaner', 'record' => $agenda]));
            }

            // Notify Admins
            \App\Support\Notify::send($admins, 'Agenda Hari Ini: '.$agenda->user?->name, "Agenda: **{$agenda->title}** berlangsung pukul ".$agenda->start_time->format('H:i'), 'info', route('panel.app.resource.edit', ['resource' => 'splaner', 'record' => $agenda]));
        }

        $this->info('Pengingat agenda berhasil dikirim.');
    }
}
