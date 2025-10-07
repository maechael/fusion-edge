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
use Illuminate\Support\Facades\File;

class CheckPrimaveraProjectUpdate implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;


    private static function getFolders(){

        $path = 'C:\Users\JohnPatrickAnonuevo\DC\ACCDocs\ACC - CIM Techsupport\20230627 - ACC Demo Project\Project Files\Schedule tool files';
        $directories = File::directories($path);
        $folderNames = array_map('basename', $directories);
        
        return $folderNames;
    }


    public function handle(PrimaveraService $primavera)
    {

        $projects = $primavera->getPrimaveraProjectByWorkSpace();
        $folders = self::getFolders();

        foreach ($projects as $project) {
            if (in_array($project['projectName'], $folders)) {
                $project = $primavera->getProjectById($project['projectId']);
                $primaveraObj = new PrimaveraProjectModel();
                $projectExistResult = $primaveraObj->checkProjectExist($project['projectId']);
                $projectUpdatedDate =  Carbon::parse($project['updateDate'])->format('Y-m-d H:i:s');
            
                if($projectExistResult){
                    
                    $projectLastUpdatedDate = $projectExistResult->primavera_updated_date;
                        
                    if($projectLastUpdatedDate < $projectUpdatedDate){
                        $exportResult = $primavera->exportP6XERProject($project);
                        if($exportResult['success']){
                            $primaveraObj->updateProjectStatus($projectExistResult['id'],$exportResult['data']['jobId'],$projectUpdatedDate);
                            Log::info("Project ID {$projectExistResult->project_name} is ready for transfer");
                        }
                    }   
                }else{
                    $exportResult = $primavera->exportP6XERProject($project);
                    if($exportResult['success']){
                        $primaveraObj->register($project,$projectUpdatedDate,$exportResult['data']['jobId']);
                        Log::info("Project ID ". $project['projectId'] ." is registered.");
                    }
                }
            }
        }

        $this->transfer($primavera);
        Self::dispatch()->delay(now()->addSeconds(5));

        

    }

    private function transfer($primavera)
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

