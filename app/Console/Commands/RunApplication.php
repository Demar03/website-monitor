<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class RunApplication extends Command
{
    protected $signature = 'app:run 
                          {--host=127.0.0.1 : The host address to serve the application on}
                          {--port=8000 : The port to serve the application on}';

    protected $description = 'Run the complete website monitoring application in one command';

    public function handle(): int
    {
        $host = $this->option('host');
        $port = $this->option('port');

        $this->displayWelcome($host, $port);
        
        // Create a simple batch/shell script that users can run
        $this->createStartupScript($host, $port);
        
        // Start scheduler in current terminal and let server run in foreground
        $this->startBackgroundServices();
        
        // Start the Laravel server (this blocks)
        $this->info("🌐 Starting Laravel server on http://{$host}:{$port}");
        $this->info('');
        
        return $this->call('serve', [
            '--host' => $host,
            '--port' => $port,
        ]);
    }

    private function displayWelcome(string $host, int $port): void
    {
        $this->info('');
        $this->info('🚀 Website Monitoring Application');
        $this->info('==================================');
        $this->info('');
        $this->info('Starting complete monitoring system:');
        $this->info('✅ Laravel Web Server');
        $this->info('✅ Website Monitoring (every 15 min)');
        $this->info('✅ Email Notifications');
        $this->info('');
    }

    private function createStartupScript(string $host, int $port): void
    {
        $isWindows = strtoupper(substr(PHP_OS, 0, 3)) === 'WIN';
        
        if ($isWindows) {
            $this->createWindowsScript($host, $port);
        } else {
            $this->createLinuxScript($host, $port);
        }
    }

    private function createWindowsScript(string $host, int $port): void
    {
        $content = "@echo off\n";
        $content .= "title Website Monitoring Application\n";
        $content .= "echo 🚀 Website Monitoring Application\n";
        $content .= "echo ==================================\n";
        $content .= "echo.\n";
        $content .= "cd /d \"" . base_path() . "\"\n";
        $content .= "echo ⏰ Starting scheduler...\n";
        $content .= "start \"Scheduler\" /MIN cmd /c \"php artisan schedule:work\"\n";
        $content .= "timeout /t 2 /nobreak > nul\n";
        $content .= "echo 📧 Starting queue workers...\n";  
        $content .= "start \"Queue\" /MIN cmd /c \"php artisan queue:work --tries=3\"\n";
        $content .= "timeout /t 2 /nobreak > nul\n";
        $content .= "echo 🌐 Starting web server on http://{$host}:{$port}\n";
        $content .= "echo.\n";
        $content .= "echo ✅ All services started!\n";
        $content .= "echo 🌐 Dashboard: http://{$host}:{$port}\n";
        $content .= "echo 📊 Press Ctrl+C to stop all services\n";
        $content .= "echo.\n";
        $content .= "php artisan serve --host={$host} --port={$port}\n";

        $scriptPath = base_path('start-app.bat');
        file_put_contents($scriptPath, $content);
        
        $this->info("📝 Startup script created: start-app.bat");
        $this->info("   Next time, you can just run: start-app.bat");
    }

    private function createLinuxScript(string $host, int $port): void
    {
        $content = "#!/bin/bash\n";
        $content .= "echo '🚀 Website Monitoring Application'\n";
        $content .= "echo '=================================='\n";
        $content .= "echo ''\n";
        $content .= "cd \"" . base_path() . "\"\n";
        $content .= "echo '⏰ Starting scheduler...'\n";
        $content .= "php artisan schedule:work &\n";
        $content .= "SCHEDULER_PID=\$!\n";
        $content .= "echo '📧 Starting queue workers...'\n";
        $content .= "php artisan queue:work --tries=3 &\n";
        $content .= "QUEUE_PID=\$!\n";
        $content .= "sleep 2\n";
        $content .= "echo '🌐 Starting web server on http://{$host}:{$port}'\n";
        $content .= "echo ''\n";
        $content .= "echo '✅ All services started!'\n";
        $content .= "echo '🌐 Dashboard: http://{$host}:{$port}'\n";
        $content .= "echo '📊 Press Ctrl+C to stop all services'\n";
        $content .= "echo ''\n";
        $content .= "trap 'kill \$SCHEDULER_PID \$QUEUE_PID' EXIT\n";
        $content .= "php artisan serve --host={$host} --port={$port}\n";

        $scriptPath = base_path('start-app.sh');
        file_put_contents($scriptPath, $content);
        chmod($scriptPath, 0755);
        
        $this->info("📝 Startup script created: start-app.sh");
        $this->info("   Next time, you can just run: ./start-app.sh");
    }

    private function startBackgroundServices(): void
    {
        $isWindows = strtoupper(substr(PHP_OS, 0, 3)) === 'WIN';
        
        // Start scheduler
        $this->info('⏰ Starting website monitoring scheduler...');
        if ($isWindows) {
            pclose(popen('start /B php artisan schedule:work', 'r'));
        } else {
            shell_exec('php artisan schedule:work > /dev/null 2>&1 &');
        }
        
        // Start queue workers
        $this->info('📧 Starting email queue workers...');
        if ($isWindows) {
            pclose(popen('start /B php artisan queue:work --tries=3', 'r'));
        } else {
            shell_exec('php artisan queue:work --tries=3 > /dev/null 2>&1 &');
        }
        
        sleep(1);
        $this->info('✅ Background services started');
        $this->info('');
    }
}
