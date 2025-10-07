<?php


namespace App\Http\Controllers;

use App\Jobs\CheckPrimaveraProjectUpdate;

use App\Jobs\TransferPrimaveraProjects;
use App\Services\PrimaveraService;
use Illuminate\Support\Facades\File;


class PrimaveraSyncController extends Controller
{
    public function dispatchChecks(PrimaveraService $primavera)
    {
        // $projects = $primavera->getPrimaveraProjectByWorkSpace();
        // $folders = $this->getFolders();

        // foreach ($projects as $project) {
        //     if (in_array($project['projectName'], $folders)) {
        //         CheckPrimaveraProjectUpdate::dispatch($project['projectId']);
        //     }
        // }


        CheckPrimaveraProjectUpdate::dispatch($primavera);

        return response()->json(['message' => 'Primavera project sync jobs dispatched.']);
    }


    public function dispatchTransfer(PrimaveraService $primavera)
    {
        CheckPrimaveraProjectUpdate::dispatch($primavera);

    }


    private function getFolders(){

        $path = 'C:\Users\JohnPatrickAnonuevo\DC\ACCDocs\ACC - CIM Techsupport\20230627 - ACC Demo Project\Project Files\Schedule tool files';
        $directories = File::directories($path);
        $folderNames = array_map('basename', $directories);
        
        return $folderNames;
    }
}
