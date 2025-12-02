<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Jobs\ExpireHoldsJob;

class ExpireHoldsJobCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'holds:expire';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Dispatch the ExpireHoldsJob to expire active holds';

    /**
     * Execute the console command.
     */
    public function handle(): void
    {
        // Dispatch the job
        ExpireHoldsJob::dispatch();

        $this->info('ExpireHoldsJob dispatched successfully.');
    }
}
