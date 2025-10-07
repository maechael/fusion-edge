<?php
 
namespace App\Http\Controllers;
 
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use GuzzleHttp\Client;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Cache;
use Spatie\Activitylog\Facades\Activity;
use Termwind\Components\Dd;
use Illuminate\Support\Facades\Mail;
use App\Mail\TestMail; 
use Carbon\Carbon;
use App\Models\Schedule;
use App\Models\ScheduleDay;
use Auth;
use Illuminate\Support\Facades\Crypt;
class PrimaveraScheduleController extends Controller
{

    protected $serverUrl;
    protected $accessToken;
 
    public function __construct()
    {
        $this->serverUrl = env('PRIMAVERA_API_URL');
        $this->accessToken = $this->requestToken();
    }
 
    private function requestToken()
    {

        if(Auth::check()){
            $username  = Auth::user()->email;
            $password  = Crypt::encryptString(Auth::user()->epw);
        }else{
            $username  = env('PRIMAVERA_USERNAME');
            $password  = env('PRIMAVERA_PASSWORD');
        }

        $basicAuth = base64_encode("{$username}:{$password}");
 
        $response = Http::withHeaders([
            'Authorization' => 'Basic ' . $basicAuth,
        ])->post("{$this->serverUrl}/primediscovery/apitoken/request?scope=http://primavera-au1.oraclecloud.com/api");
 
        if ($response->successful()) {
 
            return $response['accessToken'];
        }
 
        return null;
    }
 
 
    public function activitySchedule($projectId)
    {
     
        $files = [];
     
        $project = $this->getProjectById($projectId);
        $activityResult = $this->getActivityScheduleUpdates($projectId);
 
        if (!$activityResult['success']) {
            Log::error("Failed to fetch activity updates for project {$project['projectId']}");
        }
 
        $activityMap = [];
        if (!empty($activityResult['activities'])) {
            foreach ($activityResult['activities'] as $activity) {
                $activityMap[$activity['activityId']] = $activity['updateDate'] ?? null;
            }
        }
 
        $project['activityMap'] = $activityMap;
        $files[] = $project;
       
        $previousActivities = Cache::get('primavera_activities', []);
        $changes = $this->detectActivityChanges($previousActivities, $files);
 
     
        if($changes == true){
            $export = $this->exportP6XERProjectAndDownload($project);
        }
       
        $activitySnapshot = [];
        foreach ($files as $file) {
            $activitySnapshot[$file['projectId']] = $file['activityMap'];
        }
       
        Cache::put('primavera_activities', $activitySnapshot, now()->addMinutes(30));

        return [
            'changes' => $changes,
            'projects' => $files
        ];
    }
 
/**
 * Compare old vs new activities only
 */
    private function detectActivityChanges($previous, $currentProjects)
    {
        foreach ($currentProjects as $project) {
            $projectId = $project['projectId'];
            $currentMap = $project['activityMap'] ?? [];
            $previousMap = $previous[$projectId] ?? [];
 
            // If new activities or updates found
            if ($currentMap !== $previousMap) {
                return true;
            }
        }
        return false;
    }
    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }
 
    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
    }
 
    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }
 
    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }
 
    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }
 
    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
 
    public function getPrimaveraProjectByWorkSpace()
    {
        $workSpaceId = 176301;
        $response = Http::withToken($this->accessToken)
            ->acceptJson()
            ->withHeaders([
                'select' => 'projectId,workspaceCode,workspaceId,projectName',
            ])
            ->get("{$this->serverUrl}/api/restapi/project/workspace/{$workSpaceId}");
 
        if ($response->successful()) {
            return $response->json();
        }
 
        return  [];
    }
 
    public function getProjectById($projectId){
 
        $response = Http::withToken($this->accessToken)
        ->withHeaders([
           'select' => 'updateDate,projectId,projectCode,projectName,workspaceCode',
        ])
        ->get("{$this->serverUrl}/api/restapi/project/{$projectId}");
 
        if ($response->successful()) {
            return $response->json();
        }
 
        return null;
    }

    public function automaticPublish(){
        
        $now = Carbon::now();

        $currentDay = $now->format('l');

        $hour = $now->format('H');
        $minute = (int) $now->format('i');

        $slotMinute = $minute < 30 ? '00' : '30';
        $slot = $hour . ':' . $slotMinute;

        $schedules = Schedule::where(function ($q) use ($currentDay) {
            $q->where('type', 'daily')

            ->orWhere(function ($q2) use ($currentDay) {
                $q2->where('type', 'weekly')
                    ->whereHas('days', function ($q3) use ($currentDay) {
                        $q3->where('day', $currentDay);
                    });
            })

            ->orWhere(function ($q4) use ($currentDay) {
                $q4->where('type', 'custom')
                    ->whereHas('days', function ($q5) use ($currentDay) {
                        $q5->where('day', $currentDay);
                    });
            });
        })
        ->where('time', $slot)
        ->get();

        foreach($schedules as $sched){
            Log::info(json_encode($sched));
            $projectData = $this->activitySchedule($sched->project_id);

            dd($projectData);
        }

    }
    
    public function publishNow(Request $request){
        $projectData = $this->getProjectById($request->projectId);
        $responseExported = $this->exportP6XERProjectAndDownload($projectData,true);
        if($responseExported['success']){
            return [
                'success' => true,
                'message' => "{$projectData['projectName']} Published Successfully"
            ];

        }else{
            return response()->json($responseExported, 422);
        }
        
    }

    public function exportP6XERProjectAndDownload($projectData)
    {
      
        $payload = [
            'exportCompressedFile' => false,
            'workspaceCode' => $projectData['workspaceCode'],
            'projectsInfo' => [[
                "projectCode" => $projectData['projectCode'],
                "projectId"   => $projectData['projectId'],
                "projectName" => $projectData['projectName'],
            ]]
        ];
 
        $response = Http::withToken($this->accessToken)
            ->acceptJson()
            ->post("{$this->serverUrl}/api/restapi/action/exportP6xer", $payload);
        
        Log::info(json_encode($response));
        if (!$response->successful()) {
            Log::error("Failed to start export for project {$projectData['projectId']}");
            return ["success" => false, "message" => "Export request failed"];
        }
 
        $data = $response->json();
        if (!isset($data['jobId'])) {
            return ["success" => false, "message" => "No jobId returned from export"];
        }
 
        $jobId = $data['jobId'];
        Log::info("Export job started for {$projectData['projectId']} with jobId: {$jobId}");
 
       
        $maxRetries   = 20;
        $delaySeconds = 5;
        $status       = null;
 
        for ($i = 0; $i < $maxRetries; $i++) {
            sleep($delaySeconds);
 
            $statusResponse = Http::withToken($this->accessToken)
                ->acceptJson()
                ->get("{$this->serverUrl}/api/restapi/action/jobStatus/{$jobId}");
 
            if (!$statusResponse->successful()) {
                Log::warning("Failed to check job status for jobId {$jobId}");
                continue;
            }
 
            $status = $statusResponse->json();
 
           
            if (!is_array($status) || empty($status)) {
                $xml = @simplexml_load_string($statusResponse->body());
                if ($xml) {
                    $status = json_decode(json_encode($xml), true);
                }
            }
 
            Log::info("Job {$jobId} status: " . json_encode($status));
 
            if (isset($status['jobStatus'])) {
                if ($status['jobStatus'] === 'COMPLETED') {
                    Log::info("Export job {$jobId} completed successfully.");
                    break;
                } elseif (in_array($status['jobStatus'], ['FAILED', 'CANCELLED'])) {
                    return [
                        "success" => false,
                        "message" => "Export job {$jobId} {$status['jobStatus']}"
                    ];
                }
            }
        }
 
        if (!isset($status['jobStatus']) || $status['jobStatus'] !== 'COMPLETED') {
            return [
                "success" => false,
                "message" => "Export job did not complete within retry limit"
            ];
        }
 
        $downloadResult = $this->downloadXERFile($jobId, $projectData['projectName']);
        Log::info("DownLoad Result " . json_encode($downloadResult));
        return $downloadResult;
        
        // return ["success" => false, "message" => "Export and download Failed"];
    }
 
 
    public function downloadXERFile(int $jobId,$projectName){
        
        $client = new Client();
       
        try {
            $response = $client->request('GET', "{$this->serverUrl}/api/restapi/action/download/job/{$jobId}?doEncode=false", [
                'headers' => [
                    'Authorization' => "Bearer {$this->accessToken}",
                    'Accept'        => 'application/xml',
                ],
            ]);
 
            $xerFilename = $projectName;
            $fileContent = $response->getBody()->getContents();
            $path = "xer_files/{$xerFilename}";
            Storage::disk('public')->put($path, $fileContent);
            
            $checkUploadExist = array("success"=>false);
            $checkUploadExist = $this->moveFileToExistingOrNewFolder($xerFilename,$xerFilename);


            if(!$checkUploadExist['success']){
                $dateTime = date("M d, Y h:i A");
                $name = Auth::check() ? Auth::user()->name : 'System';
                $data = [
                    "message" => '
                    <p>Updated schedule failed to publish after multiple retries</p>
                        <table border="1" cellspacing="0" cellpadding="8" style="border-collapse: collapse; width: 100%; max-width: 600px; font-family: Arial, sans-serif; font-size: 14px;">
                            <tr style="background-color: #f2f2f2;">
                                <td><strong>File Name</strong></td>
                                <td>'.$xerFilename.'</td>
                            </tr>
                            <tr>
                                <td><strong>Upload Time</strong></td>
                                <td>'.$dateTime.'</td>
                            </tr>
                            <tr>
                                <td><strong>Upload By</strong></td>
                                <td>'.$name.'</td>
                            </tr>
                            <tr style="background-color: #f9f9f9;">
                                <td><strong>Status</strong></td>
                                <td><span style="color: #ffffff;font-weight:bold;background: #d20d0dff;padding: 3px 5px;font-size: 12px;border-radius: 10px;">Failed Upload</span></td>
                            </tr>
                             <tr style="background-color: #f9f9f9;">
                                <td><strong>Error Message</strong></td>
                                <td>'.$checkUploadExist['message'].'</td>
                            </tr>
                        </table>
                    <p style="margin-top:15px; color:#000;">The schedule remains unchanged.</p>
                    <p style="color: #666; font-size: 12px;">
                        This is an automated notification — please do not reply.
                    </p>',
                    "title"   => "The updated schedule ({$xerFilename}) could not be published after multiple retries.",
                    "subject" => "The updated schedule ({$xerFilename}) could not be published after multiple retries.",
                ];

                Mail::to(env('EMAIL_DEFAULT'))->send(
                    new TestMail("test", $data, 'The updated schedule '."({$xerFilename})".' could not be published after multiple retries.')
                );
            }
            
            return [
                'success'     => $checkUploadExist['success'],
                'message'     => $checkUploadExist['message'],
                'filename'    => $xerFilename,
                'upload'      => $checkUploadExist
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Download failed',
                'details' => $e->getMessage(),
            ];
        }
    }
 
   
 
   public function checkSubfolderExists($subfolderName){
        $basePath = env('FOLDER_BASE_PATH');
        $subfolderName = basename($subfolderName);

        $fullPath = $basePath . DIRECTORY_SEPARATOR . $subfolderName;

        if (is_dir($fullPath)) {
            return [
                'exists' => true,
                'message' => "Subfolder '{$subfolderName}' exists."
            ];
        } else {
            return [
                'exists' => false,
                'message' => "Subfolder '{$subfolderName}' does not exist."
            ];
        }
    }

    public function moveFileToExistingOrNewFolder($fileName, $folderName)
    {
        // $fileName .="xer";
        $subFolder = 'xer_files';
        $fullPath = Storage::disk('public')->path($subFolder . DIRECTORY_SEPARATOR . $fileName);
        $dateTime = date("M d, Y h:i A");
        $name = Auth::check() ? Auth::user()->name : 'System';

        $basePath = env('FOLDER_BASE_PATH');
        $targetFolderPath = $basePath . DIRECTORY_SEPARATOR . $folderName;

        $isSubFolderExist = $this->checkSubfolderExists($folderName);
        if ($isSubFolderExist['exists']) {

            if (!file_exists($fullPath)) {
                return [
                    'success' => false,
                    'message' => "Source file does NOT exist: {$fullPath}"
                ];
            }

            if (!is_dir($targetFolderPath)) {
                return [
                    'success' => false,
                    'message' => "Target folder does NOT exist: {$targetFolderPath}"
                ];
            }

            // Build destination path
            $newFilePath = $targetFolderPath . DIRECTORY_SEPARATOR . $fileName.".xer";

            // Attempt to move the file
            if (rename($fullPath, $newFilePath)) {
                $data = [
                    "message" => '
                    <p>The updated schedule <b>'."({$fileName})".'</b> has been <b>published successfully</b>. No further action is required.</p>
                        <table border="1" cellspacing="0" cellpadding="8" style="border-collapse: collapse; width: 100%; max-width: 600px; font-family: Arial, sans-serif; font-size: 14px;">
                            <tr style="background-color: #f2f2f2;">
                                <td><strong>Schedule Folder</strong></td>
                                <td>'.$folderName.'</td>
                            </tr>
                            <tr>
                                <td><strong>Upload Time</strong></td>
                                <td>'.$dateTime.'</td>
                            </tr>
                            <tr>
                                <td><strong>Upload By</strong></td>
                                <td>'.$name.'</td>
                            </tr>
                            <tr style="background-color: #f9f9f9;">
                                <td><strong>Status</strong></td>
                                <td><span style="color: #ffffff;font-weight:bold;background: #09a3e0ff;padding: 3px 5px;font-size: 12px;border-radius: 10px;">Published</span></td>
                            </tr>
                        </table>
                    <p style="color: #666; font-size: 12px;">
                        This is an automated notification — please do not reply.
                    </p>',
                    "title"   => "Updated Schedule ({$fileName}) Published Successfully",
                    "subject" => "Updated Schedule ({$fileName}) Published Successfully",
                ];
            
                Mail::to(env('EMAIL_DEFAULT'))->send(
                    new TestMail("test", $data, "Updated Schedule ({$fileName}) Published Successfully")
                );
                $msg = "Updated Schedule ({$fileName}) Published Successfully";

                return [
                    'success' => true,
                    'message' => $msg
                ];
            } else {
                return [
                    'success' => false,
                    'message' => "Failed to move file to existing folder."
                ];
            }

        } else {
            $basePath = env('FOLDER_BASE_PATH');  // Ensure this is defined correctly
            $targetFolderPath = $basePath . DIRECTORY_SEPARATOR . "OPC Schedule Uploads" . DIRECTORY_SEPARATOR . $folderName;

            if (!is_dir($targetFolderPath)) {
                if (!mkdir($targetFolderPath, 0777, true)) {
                    return [
                        'success' => false,
                        'message' => "Failed to create fallback folder: {$targetFolderPath}"
                    ];
                }
            }

            $newFilePath = $targetFolderPath . DIRECTORY_SEPARATOR . $fileName.".xer";

            if (!file_exists($fullPath)) {

                return [
                    'success' => false,
                    'message' => "Source file does NOT exist: {$fullPath}"
                ];
            }

            if (file_exists($newFilePath)) {
                unlink($newFilePath);
            }

            if (rename($fullPath, $newFilePath)) {
                $data = [
                    "message" => '
                    <p>A new schedule '.$fileName.' has been successfully uploaded to:</p>
                        <table border="1" cellspacing="0" cellpadding="8" style="border-collapse: collapse; width: 100%; max-width: 600px; font-family: Arial, sans-serif; font-size: 14px;">
                            <tr style="background-color: #f2f2f2;">
                                <td><strong>New Schedules Folder</strong></td>
                                <td>OPC Schedule Uploads/'.$folderName.'</td>
                            </tr>
                            <tr>
                                <td><strong>Upload Time</strong></td>
                                <td>'.$dateTime.'</td>
                            </tr>
                            <tr>
                                <td><strong>Upload By</strong></td>
                                <td>'.$name.'</td>
                            </tr>
                            <tr style="background-color: #f9f9f9;">
                                <td><strong>Status</strong></td>
                                <td><span style="color: #ffffff;font-weight:bold;background: #09a3e0ff;padding: 3px 5px;font-size: 12px;border-radius: 10px;">Published</span></td>
                            </tr>
                        </table>
                    <p style="margin-top:15px; color:#000;"><b>Important: </b>This schedule has not been published yet. You must publish it in Schedule before it becomes available.</p>
                    <p style="color: #666; font-size: 12px;">
                        This is an automated notification — please do not reply.
                    </p>',
                    "title"   => "New Schedule ({$fileName}) Uploaded – Action Required",
                    "subject" => "New Schedule ({$fileName}) Uploaded – Action Required",
                ];
                
                Mail::to(env('EMAIL_DEFAULT'))->send(
                    new TestMail("test", $data, "New Schedule ({$fileName}) Uploaded – Action Required")
                );

                return [
                    'success' => true,
                    'message' => "File moved to dynamically created folder: {$targetFolderPath}"
                ];
            } else {
                return [
                    'success' => false,
                    'message' => "Failed to move file to fallback folder."
                ];
            }
        }
    }

 
    public function getActivityScheduleUpdates(string $projectId)
    {
        $client = new \GuzzleHttp\Client();
        $fields = 'activityId,updateDate';
 
        try {
            $response = $client->request('GET', "{$this->serverUrl}/api/restapi/activity/project/{$projectId}", [
                'headers' => [
                    'Authorization' => "Bearer {$this->accessToken}",
                    'Accept'        => 'application/json'
                ],
                'query' => [
                    'fields' => $fields
                ]
            ]);
 
            $activities = json_decode($response->getBody()->getContents(), true);
           
            return [
                'success'    => true,
                'activities' => $activities
            ];
 
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Failed to fetch activity updates',
                'details' => $e->getMessage(),
            ];
        }
    }
 
 
 
 
 
}