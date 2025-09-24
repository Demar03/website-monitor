<?php

namespace App\Services;

use App\Models\Website;
use App\Models\MonitoringLog;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class RobustWebsiteMonitoringService
{
    private int $batchSize;
    private int $timeoutSeconds;

    public function __construct(int $batchSize = 50, int $timeoutSeconds = 10)
    {
        $this->batchSize = $batchSize;
        $this->timeoutSeconds = $timeoutSeconds;
    }


    public function monitorWebsitesRobust(): array
    {
        $startTime = microtime(true);
        
        $websites = Website::where('is_active', true)
            ->with('client')
            ->get();

        if ($websites->isEmpty()) {
            Log::info('No active websites to monitor');
            return [];
        }

        Log::info("🚀 Starting robust monitoring of {$websites->count()} websites");

        $allResults = [];
        $batches = $websites->chunk($this->batchSize);

        foreach ($batches as $batchIndex => $batch) {
            Log::info("Processing batch " . ($batchIndex + 1) . " with {$batch->count()} websites");
            
            $batchResults = $this->monitorBatchRobust($batch);
            $allResults = array_merge($allResults, $batchResults);
        }

        $totalTime = round((microtime(true) - $startTime) * 1000);
        $this->logMonitoringStats($websites->count(), $allResults, $totalTime);

        return $allResults;
    }

    /**
     * Monitor a batch with individual error handling for each website.
     */
    private function monitorBatchRobust(Collection $websites): array
    {
        $results = [];
        $logsToInsert = [];

        // Use individual HTTP clients with proper error handling
        foreach ($websites as $website) {
            $result = $this->monitorSingleWebsite($website);
            $results[] = $result;

            // Prepare log for batch insert
            $logsToInsert[] = [
                'website_id' => $website->id,
                'status' => $result['status'],
                'response_time' => $result['response_time'],
                'http_status_code' => $result['http_status_code'],
                'error_message' => $result['error_message'],
                'checked_at' => $result['checked_at'],
                'notification_sent' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        // Batch insert logs
        if (!empty($logsToInsert)) {
            DB::table('monitoring_logs')->insert($logsToInsert);
        }

        // Batch update website statuses
        $this->batchUpdateWebsiteStatuses($results);

        return $results;
    }

    /**
     * Monitor a single website with comprehensive error handling.
     */
    private function monitorSingleWebsite(Website $website): array
    {
        $startTime = microtime(true);
        $status = 'down';
        $httpStatusCode = null;
        $errorMessage = null;
        $responseTime = 0;

        try {
            $response = Http::timeout($this->timeoutSeconds)
                ->withOptions([
                    'verify' => false, // Disable SSL verification for development
                    'allow_redirects' => true,
                    'http_errors' => false, // Don't throw exceptions on HTTP errors
                    'connect_timeout' => 5, // Connection timeout
                ])
                ->get($website->formatted_url);

            $endTime = microtime(true);
            $responseTime = round(($endTime - $startTime) * 1000);

            $httpStatusCode = $response->status();
            
            // Consider various success status codes
            if (in_array($httpStatusCode, [200, 201, 202, 204, 301, 302, 304])) {
                $status = 'up';
                Log::debug("✅ {$website->formatted_url} is UP (Status: {$httpStatusCode}, {$responseTime}ms)");
            } else {
                $status = 'down';
                $errorMessage = "HTTP {$httpStatusCode}";
                if (method_exists($response, 'reason')) {
                    $errorMessage .= ": " . $response->reason();
                }
                Log::warning("❌ {$website->formatted_url} is DOWN: {$errorMessage}");
            }

        } catch (\Illuminate\Http\Client\RequestException $e) {
            $endTime = microtime(true);
            $responseTime = round(($endTime - $startTime) * 1000);
            $status = 'down';
            $errorMessage = $this->sanitizeErrorMessage($e->getMessage());
            Log::warning("❌ {$website->formatted_url} HTTP Request Error: {$errorMessage}");
            
        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            $endTime = microtime(true);
            $responseTime = round(($endTime - $startTime) * 1000);
            $status = 'down';
            $errorMessage = $this->sanitizeErrorMessage($e->getMessage());
            Log::warning("❌ {$website->formatted_url} Connection Error: {$errorMessage}");
            
        } catch (\Exception $e) {
            $endTime = microtime(true);
            $responseTime = round(($endTime - $startTime) * 1000);
            $status = 'down';
            $errorMessage = $this->sanitizeErrorMessage($e->getMessage());
            Log::warning("❌ {$website->formatted_url} General Error: {$errorMessage}");
        }

        return [
            'website_id' => $website->id,
            'website' => $website,
            'status' => $status,
            'response_time' => $responseTime,
            'http_status_code' => $httpStatusCode,
            'error_message' => $errorMessage,
            'checked_at' => Carbon::now(),
            'success' => $status === 'up',
        ];
    }

    /**
     * Batch update website statuses efficiently.
     */
    private function batchUpdateWebsiteStatuses(array $results): void
    {
        foreach ($results as $result) {
            DB::table('websites')
                ->where('id', $result['website_id'])
                ->update([
                    'status' => $result['status'],
                    'last_checked_at' => $result['checked_at'],
                    'last_error_message' => $result['error_message'],
                    'updated_at' => now(),
                ]);
        }
    }

    /**
     * Get websites needing notifications with optimized query.
     */
    public function getWebsitesNeedingNotificationRobust(): array
    {
        // Get the most recent down logs that haven't been notified
        $downLogs = DB::table('monitoring_logs as ml')
            ->join('websites as w', 'ml.website_id', '=', 'w.id')
            ->join('clients as c', 'w.client_id', '=', 'c.id')
            ->where('ml.status', 'down')
            ->where('ml.notification_sent', false)
            ->where('w.is_active', true)
            ->select(
                'ml.id as log_id',
                'ml.website_id',
                'ml.error_message',
                'ml.checked_at',
                'w.url',
                'c.id as client_id',
                'c.name as client_name',
                'c.email as client_email'
            )
            ->orderBy('ml.id', 'desc')
            ->get();

        $notifications = [];

        foreach ($downLogs as $log) {
            // Check if this represents a status change (from up to down)
            $previousLog = DB::table('monitoring_logs')
                ->where('website_id', $log->website_id)
                ->where('id', '<', $log->log_id)
                ->orderBy('id', 'desc')
                ->first();

            // Send notification if this is a new downtime or no previous log exists
            if (!$previousLog || $previousLog->status !== 'down') {
                $notifications[] = [
                    'log_id' => $log->log_id,
                    'website_id' => $log->website_id,
                    'website_url' => $log->url,
                    'client_id' => $log->client_id,
                    'client_name' => $log->client_name,
                    'client_email' => $log->client_email,
                    'error_message' => $log->error_message,
                    'checked_at' => $log->checked_at,
                ];
            }
        }

        return $notifications;
    }

    /**
     * Clean and shorten error messages.
     */
    private function sanitizeErrorMessage(string $message): string
    {
        // Common error message patterns
        $patterns = [
            '/cURL error \d+: (.+?) \(see.*?\)/' => 'cURL: $1',
            '/Connection timed out after \d+ milliseconds/' => 'Connection timeout',
            '/Could not resolve host: (.+?)/' => 'DNS resolution failed: $1',
            '/SSL certificate problem/' => 'SSL certificate error',
        ];

        foreach ($patterns as $pattern => $replacement) {
            $message = preg_replace($pattern, $replacement, $message);
        }

        return substr($message, 0, 200); // Limit length
    }

    /**
     * Log monitoring statistics.
     */
    private function logMonitoringStats(int $totalWebsites, array $results, int $totalTime): void
    {
        $upCount = count(array_filter($results, fn($r) => $r['status'] === 'up'));
        $downCount = count(array_filter($results, fn($r) => $r['status'] === 'down'));
        
        $avgResponseTime = 0;
        $responseTimes = array_filter(array_column($results, 'response_time'));
        if (!empty($responseTimes)) {
            $avgResponseTime = round(array_sum($responseTimes) / count($responseTimes));
        }

        Log::info("📊 Robust Monitoring Complete", [
            'total_websites' => $totalWebsites,
            'up_count' => $upCount,
            'down_count' => $downCount,
            'success_rate' => $totalWebsites > 0 ? round(($upCount / $totalWebsites) * 100, 2) . '%' : '0%',
            'total_time_ms' => $totalTime,
            'avg_response_time_ms' => $avgResponseTime,
            'monitoring_speed' => $totalTime > 0 ? round(($totalWebsites / ($totalTime / 1000)), 2) . ' websites/sec' : '0',
        ]);
    }

    /**
     * Get performance and health metrics.
     */
    public function getHealthMetrics(): array
    {
        $totalWebsites = Website::where('is_active', true)->count();
        $logsToday = MonitoringLog::whereDate('created_at', today())->count();
        $avgResponseTime = MonitoringLog::whereDate('created_at', today())
            ->whereNotNull('response_time')
            ->avg('response_time');

        return [
            'active_websites' => $totalWebsites,
            'monitoring_logs_today' => $logsToday,
            'avg_response_time_today_ms' => round($avgResponseTime ?? 0),
            'batch_size' => $this->batchSize,
            'timeout_seconds' => $this->timeoutSeconds,
            'estimated_monitoring_time_sec' => $totalWebsites * ($this->timeoutSeconds + 1),
        ];
    }
}
