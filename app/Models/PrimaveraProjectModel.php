<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
class PrimaveraProjectModel extends Model
{

    protected $table;

    protected $fillable = [
        'primavera_project_id', 
        'last_updated_date',
        'project_name',
        'primavera_updated_date',
        'jobId',
        'status'
    ];
    public $timestamps = false;

    public function __construct() {
        $this->table = "primavera_project";
    }


    public function register($primaveProject,$projectUpdatedDate,$jobId) {

        Log::info(json_encode([
            'primavera_project_id' => $primaveProject['projectId'],
            'project_name' => $primaveProject['projectName'],
            'primavera_updated_date' => $projectUpdatedDate,
            'last_updated_date' => now(),
            'status' => 1,
            'jobId' => (int) $jobId,
        ]));

        return $this->create([
            'primavera_project_id' => $primaveProject['projectId'],
            'project_name' => $primaveProject['projectName'],
            'primavera_updated_date' => $projectUpdatedDate,
            'last_updated_date' => now(),
            'status' => 1,
            'jobId' => (int) $jobId,
        ]);
    }

    public function checkProjectExist($projectId){
        return $this->where('primavera_project_id', $projectId)->first() ?? false;
    }

    public function updateProjectStatus($projectId, $jobId,$primaveraLastDate){
    
        DB::table($this->table)
            ->where('id', $projectId)
            ->update([
                'status' => 1,
                'jobId' => $jobId,
                'primavera_updated_date' => $primaveraLastDate
            ]);

    }



    public function markCompletStatus($projectId){
    
        return DB::table($this->table)
            ->where('id', $projectId)
            ->update([
                'status' => 0,
                'jobId' => null,
                'last_updated_date' => now(),
            ]);

    }


    public function getProjectPendingJob(){

        return DB::table($this->table)->where('status',1)->get() ?? false;

    }

}
