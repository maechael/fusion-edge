<?php

namespace App\Jobs;

use App\Models\PrimaveraProjectModel;
use App\Services\PrimaveraService;
use Illuminate\Bus\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Queue\SerializesModels;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Carbon\Carbon;


class TransferPrimaveraProjects implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function handle(PrimaveraService $primavera)
    {

        $primaveraObj = new PrimaveraProjectModel();
        $projects = $primaveraObj->getProjectPendingJob();

        foreach($projects as $project){

           $jobStatus = $primavera->checkExportJobStatus($project->jobId);

           if($jobStatus == "COMPLETED"){
                $resultDownloadXer = $primavera->downloadXERFile($project->jobId,$project->project_name);
                if($resultDownloadXer['success']){
                    echo $primaveraObj->markCompletStatus($project->id);
                    Log::info("Project ID {$project->id} is completed");

                }
           }

        }
       
    }
}
