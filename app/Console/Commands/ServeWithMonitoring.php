<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Symfony\Component\Process\Process;
use Symfony\Component\Process\PhpExecutableFinder;

class ServeWithMonitoring extends Command
{
    protected $signature = 'serve:monitor 
                          {--host=127.0.0.1 : The host address to serve the application on}
                          {--port=8000 : The port to serve the application on}';

    protected $description = 'Start Laravel server with automatic website monitoring every 15 minutes';

    private $processes = [];

    public function handle(): int
    {
        $host = $this->option('host');
        $port = $this->option('port');

        $this->info('🚀 Starting Website Monitoring Application');
        $this->info('=========================================');
        
        // Find PHP executable
        $phpBinary = (new PhpExecutableFinder())->find(false);
        
        if (!$phpBinary) {
            $this->error('❌ PHP executable not found');
            return 1;
        }

        try {
            // Start Laravel development server
            $this->info("🌐 Starting Laravel server on http://{$host}:{$port}");
            $serverProcess = new Process([
                $phpBinary, 
                'artisan', 
                'serve', 
                "--host={$host}", 
                "--port={$port}"
            ]);
            $serverProcess->setTimeout(null);
            $serverProcess->start();
            $this->processes[] = $serverProcess;

            // Give server time to start
            sleep(2);

            // Start the scheduler
            $this->info('⏰ Starting website monitoring scheduler (every 15 minutes)');
            $schedulerProcess = new Process([
                $phpBinary, 
                'artisan', 
                'schedule:work'
            ]);
            $schedulerProcess->setTimeout(null);
            $schedulerProcess->start();
            $this->processes[] = $schedulerProcess;

            // Start queue workers for email processing
            $this->info('📧 Starting email queue workers');
            $queueProcess = new Process([
                $phpBinary, 
                'artisan', 
                'queue:work', 
                '--tries=3', 
                '--timeout=300'
            ]);
            $queueProcess->setTimeout(null);
            $queueProcess->start();
            $this->processes[] = $queueProcess;

            $this->info('');
            $this->info('✅ All services started successfully!');
            $this->info('');
            $this->table(['Service', 'Status', 'Details'], [
                ['Laravel Server', '✅ Running', "http://{$host}:{$port}"],
                ['Website Monitor', '✅ Running', 'Every 15 minutes'],
                ['Email Queue', '✅ Running', 'Background processing'],
            ]);
            $this->info('');
            $this->info('🌐 Access your dashboard: http://' . $host . ':' . $port);
            $this->info('📊 Monitor logs in storage/logs/laravel.log');
            $this->info('');
            $this->warn('Press Ctrl+C to stop all services');

            // Monitor all processes and handle cleanup
            $this->monitorProcesses();

        } catch (\Exception $e) {
            $this->error('❌ Failed to start services: ' . $e->getMessage());
            $this->cleanup();
            return 1;
        }

        return 0;
    }

    private function monitorProcesses(): void
    {
        // Set up signal handlers for graceful shutdown
        if (function_exists('pcntl_signal')) {
            pcntl_signal(SIGINT, [$this, 'handleSignal']);
            pcntl_signal(SIGTERM, [$this, 'handleSignal']);
        }

        while (true) {
            // Check if any process has stopped
            foreach ($this->processes as $index => $process) {
                if (!$process->isRunning()) {
                    $this->error("❌ Process {$index} stopped unexpectedly");
                    $this->error("Error: " . $process->getErrorOutput());
                    $this->cleanup();
                    return;
                }
            }

            // Handle signals if available
            if (function_exists('pcntl_signal_dispatch')) {
                pcntl_signal_dispatch();
            }

            // Output server logs periodically
            $serverProcess = $this->processes[0] ?? null;
            if ($serverProcess && $serverProcess->isRunning()) {
                $output = $serverProcess->getIncrementalOutput();
                if (!empty($output)) {
                    $this->line($output);
                }
            }

            usleep(500000); // Sleep 0.5 seconds
        }
    }

    public function handleSignal($signal): void
    {
        $this->info("\n🛑 Received shutdown signal, stopping all services...");
        $this->cleanup();
        exit(0);
    }

    private function cleanup(): void
    {
        foreach ($this->processes as $process) {
            if ($process->isRunning()) {
                $process->stop(3, SIGINT);
            }
        }
        
        $this->info('✅ All services stopped');
    }
}
