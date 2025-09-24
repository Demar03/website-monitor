<?php

namespace App\Jobs;

use App\Services\WebsiteMonitoringService;
use App\Jobs\SendDowntimeAlert;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class MonitorWebsites implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * The number of times the job may be attempted.
     */
    public $tries = 3;

    /**
     * The maximum number of seconds the job can run before timing out.
     */
    public $timeout = 300; // 5 minutes total timeout for all websites

    /**
     * Create a new job instance.
     */
    public function __construct()
    {
        //
    }

    /**
     * Execute the job.
     */
    public function handle(WebsiteMonitoringService $monitoringService): void
    {
        Log::info('Starting website monitoring job');
        
        try {
            // Monitor all websites
            $results = $monitoringService->monitorAllWebsites();
            
            // Get websites that need notification
            $notificationsNeeded = $monitoringService->getWebsitesNeedingNotification();
            
            // Dispatch notification jobs for down websites
            foreach ($notificationsNeeded as $notification) {
                SendDowntimeAlert::dispatch(
                    $notification['log'],
                    $notification['website'],
                    $notification['client']
                );
            }
            
            Log::info('Website monitoring job completed', [
                'websites_monitored' => count($results),
                'notifications_sent' => count($notificationsNeeded)
            ]);
            
        } catch (\Exception $e) {
            Log::error('Website monitoring job failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            throw $e;
        }
    }

    /**
     * Handle a job failure.
     */
    public function failed(\Throwable $exception): void
    {
        Log::error('Website monitoring job failed permanently', [
            'error' => $exception->getMessage(),
            'trace' => $exception->getTraceAsString()
        ]);
    }
}
