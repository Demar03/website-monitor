<?php

namespace App\Console\Commands;

use App\Services\RobustWebsiteMonitoringService;
use App\Jobs\SendDowntimeAlert;
use Illuminate\Console\Command;

class RobustMonitorCommand extends Command
{
    protected $signature = 'monitor:robust 
                          {--batch-size=10 : Number of websites per batch}
                          {--metrics : Show health metrics only}';

    protected $description = 'Run robust website monitoring with comprehensive error handling';

    public function handle(): int
    {
        $this->info('🛡️  Robust Website Monitoring System');
        $this->info('===================================');

        $batchSize = (int) $this->option('batch-size');
        $service = new RobustWebsiteMonitoringService($batchSize);

        if ($this->option('metrics')) {
            return $this->showHealthMetrics($service);
        }

        return $this->runRobustMonitoring($service);
    }

    private function runRobustMonitoring(RobustWebsiteMonitoringService $service): int
    {
        try {
            // Show pre-monitoring health check
            $metrics = $service->getHealthMetrics();
            $this->table(['Metric', 'Value'], [
                ['Active Websites', $metrics['active_websites']],
                ['Batch Size', $metrics['batch_size']],
                ['Timeout (seconds)', $metrics['timeout_seconds']],
                ['Est. Total Time', $metrics['estimated_monitoring_time_sec'] . 's'],
            ]);

            if ($metrics['active_websites'] === 0) {
                $this->warn('⚠️  No active websites to monitor');
                return 0;
            }

            $this->info("\n🛡️  Starting robust monitoring...");
            $startTime = microtime(true);
            
            // Run monitoring
            $results = $service->monitorWebsitesRobust();
            
            $totalTime = round((microtime(true) - $startTime) * 1000);

            // Display results
            $upCount = count(array_filter($results, fn($r) => $r['status'] === 'up'));
            $downCount = count(array_filter($results, fn($r) => $r['status'] === 'down'));

            $this->info("\n📊 Monitoring Results:");
            $this->table(['Metric', 'Value'], [
                ['Total Websites', count($results)],
                ['✅ Up', $upCount],
                ['❌ Down', $downCount],
                ['Success Rate', count($results) > 0 ? round(($upCount / count($results)) * 100, 1) . '%' : '0%'],
                ['Execution Time', $totalTime . 'ms'],
                ['Speed', count($results) > 0 ? round(count($results) / ($totalTime / 1000), 2) . ' sites/sec' : '0'],
            ]);

            // Show down websites
            $downSites = array_filter($results, fn($r) => $r['status'] === 'down');
            if (!empty($downSites)) {
                $this->info("\n❌ Down Websites:");
                $downData = [];
                foreach ($downSites as $site) {
                    $downData[] = [
                        $site['website']->url,
                        $site['error_message'] ?? 'Unknown error',
                        $site['response_time'] . 'ms'
                    ];
                }
                $this->table(['Website', 'Error', 'Response Time'], $downData);
            }

            // Check notifications
            $notifications = $service->getWebsitesNeedingNotificationRobust();
            
            if (!empty($notifications)) {
                $this->info("\n📧 New Downtime Notifications:");
                $this->table(['Website', 'Client', 'Error'], 
                    array_map(fn($n) => [
                        $n['website_url'], 
                        $n['client_email'], 
                        substr($n['error_message'] ?? 'Down', 0, 50)
                    ], $notifications)
                );

                if ($this->confirm('Send notification emails for new downtime?')) {
                    $sent = 0;
                    foreach ($notifications as $notification) {
                        SendDowntimeAlert::dispatch(
                            $notification['website_id'],
                            $notification['client_email'],
                            $notification['website_url'],
                            $notification['log_id']
                        );
                        $sent++;
                    }
                    $this->info("✅ {$sent} notification emails queued successfully");
                }
            } else {
                $this->info("\n✅ No new downtime notifications needed");
            }

            $this->info("\n🎉 Robust monitoring completed successfully!");
            
        } catch (\Exception $e) {
            $this->error("❌ Robust monitoring failed: " . $e->getMessage());
            return 1;
        }

        return 0;
    }

    private function showHealthMetrics(RobustWebsiteMonitoringService $service): int
    {
        $metrics = $service->getHealthMetrics();
        
        $this->info('🏥 System Health Metrics:');
        $this->table(['Metric', 'Value'], [
            ['Active Websites', $metrics['active_websites']],
            ['Monitoring Logs Today', $metrics['monitoring_logs_today']],
            ['Avg Response Time Today', $metrics['avg_response_time_today_ms'] . 'ms'],
            ['Batch Size', $metrics['batch_size']],
            ['Timeout per Site', $metrics['timeout_seconds'] . 's'],
            ['Est. Monitoring Time', $metrics['estimated_monitoring_time_sec'] . 's'],
        ]);

        return 0;
    }
}
