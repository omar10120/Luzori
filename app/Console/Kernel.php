<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     */
    protected function schedule(Schedule $schedule): void
    {
        // $schedule->command('inspire')->hourly();
        $schedule->command('workers:visa-expiry')->daily();
        $schedule->command('centers:drive-backup')->dailyAt('03:00');
        $schedule->command('cafe:release-expired-reservations')->everyMinute();
        $schedule->command('cafe:outbox-dispatch')->everyMinute();
        $schedule->command('cafe:recover-paid-orders')->everyMinute(); 

    }

    /**
     * Register the commands for the application.
     */
    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
