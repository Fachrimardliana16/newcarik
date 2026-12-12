<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;

class RunBackup implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;

    public int $timeout = 1800; // 30 min max

    public function __construct()
    {
        $this->onQueue('backups');
    }

    public function handle(): void
    {
        try {
            Artisan::call('backup:run', ['--disable-notifications' => true]);
            $output = Artisan::output();

            Log::info('Backup completed', ['output' => substr($output, 0, 500)]);
        } catch (\Throwable $e) {
            Log::error('Backup failed', ['error' => $e->getMessage()]);

            throw $e;
        }
    }
}
