<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Foundation\Console\ServeCommand;

class ServeWithScheduler extends ServeCommand
{
    protected $signature = 'serve:full 
                          {--host=127.0.0.1 : The host address to serve the application on}
                          {--port=8000 : The port to serve the application on}
                          {--no-scheduler : Start server without scheduler}';

    protected $description = 'Start Laravel server with automatic website monitoring';

    public function handle()
    {
        $host = $this->option('host');
        $port = $this->option('port');
        $noScheduler = $this->option('no-scheduler');

        $this->info('🚀 Starting Website Monitoring Application');
        $this->info('==========================================');

        if (!$noScheduler) {
            $this->startSchedulerInBackground();
            $this->startQueueInBackground();
        }

        $this->info("🌐 Starting Laravel server on http://{$host}:{$port}");
        $this->info('📊 Website monitoring active - checks every 15 minutes');
        $this->info('📧 Email notifications enabled');
        $this->info('');
        $this->info('Press Ctrl+C to stop all services');
        $this->info('');

        // Start the Laravel server (this will block)
        return parent::handle();
    }

    private function startSchedulerInBackground(): void
    {
        if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
            // Windows
            $command = 'start /B php artisan schedule:work';
            pclose(popen($command, 'r'));
            $this->info('⏰ Scheduler started in background');
        } else {
            // Linux/Mac
            $command = 'php artisan schedule:work > /dev/null 2>&1 &';
            shell_exec($command);
            $this->info('⏰ Scheduler started in background');
        }
    }

    private function startQueueInBackground(): void
    {
        if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
            // Windows
            $command = 'start /B php artisan queue:work --tries=3';
            pclose(popen($command, 'r'));
            $this->info('📧 Queue workers started in background');
        } else {
            // Linux/Mac  
            $command = 'php artisan queue:work --tries=3 > /dev/null 2>&1 &';
            shell_exec($command);
            $this->info('📧 Queue workers started in background');
        }
    }
}
