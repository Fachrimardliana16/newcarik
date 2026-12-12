<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class MonitorSystemHealth extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:monitor-system-health';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Monitor system health such as disk space and send notifications to Superadmins if dangerous thresholds are met';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        // whereHas, not User::role(): on a fresh install 'super_admin' does not exist
        // yet and RoleDoesNotExist would make this health check crash instead of
        // reporting — the exact moment it is most needed.
        $superAdmins = User::whereHas('roles', fn ($query) => $query->where('name', 'super_admin'))->get();

        if ($superAdmins->isEmpty()) {
            return;
        }

        // 1. Check Disk Space
        $path = base_path();
        $freeSpace = disk_free_space($path);
        $totalSpace = disk_total_space($path);

        if ($totalSpace > 0) {
            $freePercentage = ($freeSpace / $totalSpace) * 100;
            $freeGb = round($freeSpace / 1024 / 1024 / 1024, 2);

            // If less than 10% free space or less than 2GB
            if ($freePercentage < 10 || $freeGb < 2.0) {
                \App\Support\Notify::send($superAdmins, 'Bahaya: Ruang Penyimpanan Hampir Penuh!', "Sisa kapasitas disk saat ini hanya **{$freeGb} GB** (".round($freePercentage, 1).'%). Segera hapus file log atau upgrade kapasitas storage untuk menghindari Crash (Error 500).', 'danger', null);

                Log::warning("System Monitor: Disk space critically low ({$freeGb} GB). Notifications sent to Superadmins.");
            }
        }

        // 2. Add other system checks here in the future...

        $this->info('System health monitored successfully.');
    }
}
