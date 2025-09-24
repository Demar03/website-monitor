<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class StartApplication extends Command
{
    protected $signature = 'app:start 
                          {--host=127.0.0.1 : The host address to serve the application on}
                          {--port=8000 : The port to serve the application on}';

    protected $description = 'Start the complete website monitoring application (server + scheduler + queue)';

    public function handle(): int
    {
        $host = $this->option('host');
        $port = $this->option('port');

        $this->info('🚀 Website Monitoring Application Starter');
        $this->info('========================================');
        $this->info('');

        // Check if we're on Windows
        $isWindows = strtoupper(substr(PHP_OS, 0, 3)) === 'WIN';
        
        if ($isWindows) {
            return $this->startOnWindows($host, $port);
        } else {
            return $this->startOnLinux($host, $port);
        }
    }

    private function startOnWindows(string $host, int $port): int
    {
        $this->info('🪟 Detected Windows - Starting services...');
        $this->info('');

        $projectPath = base_path();
        
        // Create batch file for easy startup
        $batchContent = "@echo off\n";
        $batchContent .= "echo 🚀 Starting Website Monitoring Application...\n";
        $batchContent .= "echo ========================================\n";
        $batchContent .= "echo.\n";
        $batchContent .= "cd /d \"{$projectPath}\"\n";
        $batchContent .= "echo 🌐 Starting Laravel server on http://{$host}:{$port}\n";
        $batchContent .= "start \"Laravel Server\" cmd /k \"php artisan serve --host={$host} --port={$port}\"\n";
        $batchContent .= "timeout /t 3 /nobreak > nul\n";
        $batchContent .= "echo ⏰ Starting website monitoring scheduler...\n";
        $batchContent .= "start \"Scheduler\" cmd /k \"php artisan schedule:work\"\n";
        $batchContent .= "timeout /t 2 /nobreak > nul\n";
        $batchContent .= "echo 📧 Starting email queue workers...\n";
        $batchContent .= "start \"Queue Workers\" cmd /k \"php artisan queue:work --tries=3\"\n";
        $batchContent .= "echo.\n";
        $batchContent .= "echo ✅ All services started successfully!\n";
        $batchContent .= "echo 🌐 Access your dashboard: http://{$host}:{$port}\n";
        $batchContent .= "echo 📊 Monitor logs in storage\\logs\\laravel.log\n";
        $batchContent .= "echo.\n";
        $batchContent .= "echo Press any key to open dashboard in browser...\n";
        $batchContent .= "pause > nul\n";
        $batchContent .= "start http://{$host}:{$port}\n";

        $batchFile = base_path('start-monitoring-app.bat');
        file_put_contents($batchFile, $batchContent);

        $this->info('📝 Created startup script: start-monitoring-app.bat');
        $this->info('');
        
        // Execute the batch file
        $this->info('🚀 Launching all services...');
        
        if (function_exists('exec')) {
            exec("start \"\" \"{$batchFile}\"");
        } else {
            $this->warn('⚠️  exec() function not available. Please run the batch file manually:');
            $this->warn("   {$batchFile}");
            return 1;
        }

        $this->info('');
        $this->info('✅ Services are starting in separate windows');
        $this->table(['Service', 'Status', 'Window Title'], [
            ['Laravel Server', '🟢 Starting', 'Laravel Server'],
            ['Website Monitor', '🟢 Starting', 'Scheduler'],
            ['Email Queue', '🟢 Starting', 'Queue Workers'],
        ]);
        
        $this->info('');
        $this->info("🌐 Dashboard will be available at: http://{$host}:{$port}");
        $this->info('📊 Check individual windows for service status');
        
        return 0;
    }

    private function startOnLinux(string $host, int $port): int
    {
        $this->info('🐧 Detected Linux - Creating startup script...');
        
        $scriptContent = "#!/bin/bash\n";
        $scriptContent .= "echo '🚀 Starting Website Monitoring Application...'\n";
        $scriptContent .= "echo '========================================'\n";
        $scriptContent .= "echo ''\n";
        $scriptContent .= "cd " . base_path() . "\n";
        $scriptContent .= "echo '🌐 Starting Laravel server...'\n";
        $scriptContent .= "php artisan serve --host={$host} --port={$port} &\n";
        $scriptContent .= "SERVER_PID=\$!\n";
        $scriptContent .= "sleep 3\n";
        $scriptContent .= "echo '⏰ Starting scheduler...'\n";
        $scriptContent .= "php artisan schedule:work &\n";
        $scriptContent .= "SCHEDULER_PID=\$!\n";
        $scriptContent .= "echo '📧 Starting queue workers...'\n";
        $scriptContent .= "php artisan queue:work --tries=3 &\n";
        $scriptContent .= "QUEUE_PID=\$!\n";
        $scriptContent .= "echo ''\n";
        $scriptContent .= "echo '✅ All services started!'\n";
        $scriptContent .= "echo '🌐 Dashboard: http://{$host}:{$port}'\n";
        $scriptContent .= "echo ''\n";
        $scriptContent .= "echo 'Press Ctrl+C to stop all services'\n";
        $scriptContent .= "trap 'kill \$SERVER_PID \$SCHEDULER_PID \$QUEUE_PID' EXIT\n";
        $scriptContent .= "wait\n";

        $scriptFile = base_path('start-monitoring-app.sh');
        file_put_contents($scriptFile, $scriptContent);
        chmod($scriptFile, 0755);

        $this->info("📝 Created startup script: {$scriptFile}");
        $this->info("🚀 Run with: ./start-monitoring-app.sh");
        
        return 0;
    }
}
