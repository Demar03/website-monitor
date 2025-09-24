<?php

namespace App\Console\Commands;

use App\Jobs\MonitorWebsites;
use Illuminate\Console\Command;

class MonitorNowCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'monitor:run';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Run website monitoring immediately';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Starting website monitoring...');
        
        // Dispatch the monitoring job immediately
        MonitorWebsites::dispatchSync();
        
        $this->info('Website monitoring completed!');
    }
}
