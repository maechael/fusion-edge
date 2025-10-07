<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Jobs\CheckPrimaveraProjectUpdate;
use App\Jobs\TransferPrimaveraProjects;

class PrimaveraLoopJob extends Command
{
    protected $signature = 'primavera:loop-jobs';
    protected $description = 'Dispatch Primavera jobs every 10 seconds continuously';

    public function handle()
    {
        $this->info("Starting Primavera job loop...");

        while (true) {
            CheckPrimaveraProjectUpdate::dispatch();
            TransferPrimaveraProjects::dispatch();

            $this->info("Jobs dispatched at " . now());
            sleep(10); // Wait 10 seconds
        }
    }
}
