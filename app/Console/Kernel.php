<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;
use Illuminate\Support\Facades\Log;

class Kernel extends ConsoleKernel
{
    /**
     * Register your Artisan commands.
     */
    protected $commands = [
        \App\Console\Commands\FetchArticles::class,
    ];

    /**
     * Define the application's command schedule.
     */
    protected function schedule(Schedule $schedule)
    {
        $schedule->command('app:fetch-articles')->everyMinute();
    }

    /**
     * Register the commands for the application.
     */
    protected function commands()
    {
        // Load all commands inside app/Console/Commands
        $this->load(__DIR__.'/Commands');

        // Closure-based console commands ke liye
        require base_path('routes/console.php');
    }
}
