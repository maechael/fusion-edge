<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use GuzzleHttp\Client;
class PrimaveraService
{
    protected $serverUrl;
    protected $accessToken;

    public function __construct()
    {
        $this->serverUrl = env('PRIMAVERA_API_URL');
        $this->accessToken = $this->requestToken(); // or store in cache/session
    }

    protected function requestToken()
    {

        $username  = env('PRIMAVERA_USERNAME');
        $password  = env('PRIMAVERA_PASSWORD');
        $basicAuth = base64_encode("{$username}:{$password}");

        $response = Http::withHeaders([
            'Authorization' => 'Basic ' . $basicAuth,
        ])->post("{$this->serverUrl}/primediscovery/apitoken/request?scope=http://primavera-au1.oraclecloud.com/api");

        if ($response->successful()) {
            return $response['accessToken'];
        }

        return null;

    }

    public function getPrimaveraProjectByWorkSpace()
    {
        $workSpaceId = 176301; // CIM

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


    public function exportP6XERProject($projectData){

        $payload = [
            'exportCompressedFile' => false,
            'workspaceCode' => $projectData['workspaceCode'],
            'projectsInfo' => [
                [
                    "projectCode" => $projectData['projectCode'], 
                    "projectId" => $projectData['projectId'], 
                    "projectName" =>  $projectData['projectName'], 
                ]
            ]
        ];
        
        $response = Http::withToken($this->accessToken)
            ->acceptJson()
            ->withHeaders([
                'Content-Type' => 'application/json'
            ])
            ->post("{$this->serverUrl}/api/restapi/action/exportP6xer", $payload);


        if ($response->successful()) {
            return [
                'success' => true,
                'data' => $response->json(),
            ];
        }
        return ["success" =>false];
    }


     public function checkExportJobStatus($jobId){

        $response = Http::withToken($this->accessToken)
            ->get("{$this->serverUrl}/api/restapi/action/jobStatus/{$jobId}");
        
        if (!$response->successful()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to get job status',
                'details' => $response->json() ?: $response->body()
            ], $response->status());
        }

        $jobStatus = $response->json()['jobStatus'] ?? null;
    
        // if ($jobStatus === 'COMPLETED') {
        //     return $this->downloadXERFile($jobId);
        // }

        return $jobStatus;

        // return response()->json([
        //     'status' => 'pending',
        //     'message' => "Job not yet completed. Current status: $jobStatus",
        //     'data' => $response->json()
        // ]);
    }

    public function downloadXERFile(int $jobId,$projectName){
       
        $client = new Client();

        try {
            $response = $client->request('GET', "{$this->serverUrl}/api/restapi/action/download/job/{$jobId}?doEncode=false", [
                'headers' => [
                   'Authorization' => "Bearer {$this->accessToken}",
                   'Accept' => 'application/xml', 

                ],
            ]);

            $xerFilename = $projectName.".xer";
            // Storage::disk('public')->put($xerFilename, $response->getBody()->getContents());

                        
            $path = 'C:\Users\JohnPatrickAnonuevo\DC\ACCDocs\ACC - CIM Techsupport\20230627 - ACC Demo Project\Project Files\Schedule tool files';
            $fullPath = $path .DIRECTORY_SEPARATOR. $projectName.  DIRECTORY_SEPARATOR . $xerFilename;
            file_put_contents($fullPath, $response->getBody()->getContents());
            return [
                'success' => true,
                'filename' => $xerFilename,
            ];

        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Download failed',
                'details' => $e->getMessage(),
            ];
        }
    }

}
