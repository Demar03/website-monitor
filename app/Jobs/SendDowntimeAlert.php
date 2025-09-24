<?php

namespace App\Jobs;

use App\Models\Client;
use App\Models\Website;
use App\Models\MonitoringLog;
use App\Mail\WebsiteDownNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;

class SendDowntimeAlert implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * The number of times the job may be attempted.
     */
    public $tries = 3;

    /**
     * The maximum number of seconds the job can run before timing out.
     */
    public $timeout = 60;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public MonitoringLog $log,
        public Website $website,
        public Client $client
    ) {
        //
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        try {
            Log::info("Sending downtime alert for website {$this->website->url} to {$this->client->email}");

            // Send the email
            Mail::to($this->client->email)
                ->send(new WebsiteDownNotification($this->website, $this->log));

            // Mark notification as sent
            $this->log->update(['notification_sent' => true]);

            Log::info("Downtime alert sent successfully for website {$this->website->url}");

        } catch (\Exception $e) {
            Log::error("Failed to send downtime alert for website {$this->website->url}", [
                'error' => $e->getMessage(),
                'client_email' => $this->client->email,
                'website_id' => $this->website->id,
                'log_id' => $this->log->id
            ]);
            throw $e;
        }
    }

    /**
     * Handle a job failure.
     */
    public function failed(\Throwable $exception): void
    {
        Log::error("Downtime alert job failed permanently", [
            'error' => $exception->getMessage(),
            'client_email' => $this->client->email,
            'website_url' => $this->website->url,
            'log_id' => $this->log->id
        ]);
    }
}
