<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use GuzzleHttp\Client;
use Illuminate\Support\Facades\Http;
use GuzzleHttp\Exception\RequestException;
use Exception;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use Illuminate\Support\Facades\Storage;
use ZipArchive;
use Illuminate\Support\Facades\File;

class PrimaveraCloudController extends Controller
{
    protected $serverUrl;

    public function __construct()
    {
        $this->serverUrl = env('PRIMAVERA_API_URL');
    }

    public function getFoldersv2(){

//         $user = 'tester';
// $pass = 'wrd/MIND143';
// $share = '\\\\180.232.65.149\\ACC_Files';
// $drive = 'Z:';

// // Run the net use command to map the drive

// $command = 'C:\\Windows\\System32\\net.exe use Z: \\\\180.232.65.149\\ACC_Files /user:' . $user . ' ' . $pass . ' /persistent:no';
// exec($command, $output, $return_var);

// if ($return_var === 0) {
//     echo "✅ Drive mapped successfully.<br>";

//     // Now copy the file
//     $localFile = storage_path('app/public/B.S38.xer');
//     $destination = 'Z:\\B.S38\\B.S38.xer';

//     if (file_exists($localFile)) {
//         if (@copy($localFile, $destination)) {
//             echo "✅ File copied successfully to shared folder.";
//         } else {
//             echo "❌ Failed to copy file.<br><pre>";
//             print_r(error_get_last());
//             echo "</pre>";
//         }
//     } else {
//         echo "❌ Local file does not exist.";
//     }

// } else {
//     echo "❌ Failed to map network drive. Error Code: $return_var<br><pre>";
//     print_r($output);
//     echo "</pre>";
// }


// //         return "";
        if (is_dir('\\\\180.232.65.149\\ACC_Files')) {
    echo "✅ Shared folder is accessible..<br>";
} else {
    echo "❌ Shared folder is NOT accessible.<br>";
}

        // file_put_contents('\\\\180.232.65.149\\ACC_Files\\B.S38', 'Hello from PHP!');
        // return "";

        $localFile = storage_path('app/public/test.txt');
        $destination = '\\\\180.232.65.149\\ACC_Files\\hello world.txt';
        // $destination = storage_path('app/public/hello.txt');
        if (file_exists($localFile)) {
            echo "✅ Local file exists.<br>";

            if (@copy($localFile, $destination)) {
                // unlink($localFile);
                echo "✅ File moved successfully to shared folder.";
            } else {
                echo "❌ Failed to move file.<br><br>";
                echo "<strong>Error details:</strong><br><pre>";
                print_r(error_get_last());
                echo "</pre>";
            }
        } else {
            echo "❌ Local file does not exist.";
        }

return "";
        if (file_exists($localFile)) {
            if (@copy($localFile, $destination)) {
                unlink($localFile); // Optional: delete the original
                echo "✅ File moved successfully to shared folder.";
            } else {
                echo "❌ Failed to move file.<br>";
                print_r(error_get_last()); // Shows error like permission denied
            }
        } else {
            echo "❌ File does not exist at source.";
        }


        return "";

        $localFile = storage_path('app/public/A.test.xer');
        $sharedPath = '\\\\180.232.65.149\\ACC_Files\\'; // double backslashes!

        if (copy($localFile, $sharedPath)) {
            echo "✅ File successfully uploaded to shared folder.";
        } else {
            echo "❌ Failed to upload.";
        }


        return "";

       $ch = curl_init("http://180.232.65.149/ACC_Files/");
        curl_setopt($ch, CURLOPT_NOBODY, true);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_exec($ch);
        $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($status == 200) {
            echo "✅ URL is accessible.";
        } else {
            echo "❌ URL is not accessible.";
        }

        return "";
        $path = "http://180.232.65.149/ACC_Files/";

        $content = @file_get_contents($path);
        
        $dom = new \DOMDocument();
        $dom->loadHTML($content);
        $xpath = new \DOMXPath($dom);

        // Find all <a> tags
        $nodes = $xpath->query("//a");

        $folders = [];

        foreach ($nodes as $node) {
            $href = $node->getAttribute('href');

            // Skip parent folder (../) and files
            if ($href !== '../' && substr($href, -1) === '/') {
                $folders[] = rtrim($href, '/'); // remove trailing slash
            }
        }
        dd($folders);
    }



    function getFolders(){

        $path = 'C:\Users\JohnPatrickAnonuevo\DC\ACCDocs\ACC - CIM Techsupport\20230627 - ACC Demo Project\Project Files\Schedule tool files';
        $directories = File::directories($path);
        $folderNames = array_map('basename', $directories);

        foreach ($folderNames as $folder) {
            echo $folder . PHP_EOL;
            echo "<br>";
        }

    }

    function requestPrimaveraToken(){

        $serverUrl = env('PRIMAVERA_API_URL');
        $username  = env('PRIMAVERA_USERNAME');
        $password  = env('PRIMAVERA_PASSWORD');
        $basicAuth = base64_encode("{$username}:{$password}");

        $response = Http::withHeaders([
            'Authorization' => 'Basic ' . $basicAuth,
        ])->post("{$serverUrl}/primediscovery/apitoken/request?scope=http://primavera-au1.oraclecloud.com/api");

        if ($response->successful()) {
            return [
                'success' => true,
                'data' => $response->json(),
            ];
        }
        return [
            'success' => false,
            'code' => $response->status(),
            'message' => $response->body(),
        ];
    }

    public function getPrimaveraWorkSpace(){

        $basicAuth =  $this->requestPrimaveraToken();

        if(!$basicAuth['success']){
            return $basicAuth;
        }

        $accessToken = $basicAuth['data']['accessToken'];

        $response = Http::withToken($accessToken)
            ->acceptJson()
            ->timeout(60)
            ->retry(3, 5000)
            ->get("{$this->serverUrl}/api/restapi/workspace/");

        if ($response->successful()) {
            return response()->json([
                'success' => true,
                'projects' => $response->json(),
            ]);
        }

        return response()->json([
            'status' => 'error',
            'code' => $response->status(),
            'message' => $response->body(),
        ], $response->status());
       
    }

    public function getPrimaveraWorkSpaceById(){

        $basicAuth =  $this->requestPrimaveraToken();

        if(!$basicAuth['success']){
            return $basicAuth;
        }

        $accessToken = $basicAuth['data']['accessToken'];

        $response = Http::withToken($accessToken)
            ->acceptJson()
            ->timeout(60)
            ->retry(3, 5000)
            ->get("{$this->serverUrl}/api/restapi/workspace/");

        if ($response->successful()) {
            return response()->json([
                'success' => true,
                'projects' => $response->json(),
            ]);
        }

        return response()->json([
            'status' => 'error',
            'code' => $response->status(),
            'message' => $response->body(),
        ], $response->status());
       
    }


    public function getPrimaveraProject(){

        $basicAuth =  $this->requestPrimaveraToken();

        if(!$basicAuth['success']){
            return $basicAuth;
        }

        $accessToken = $basicAuth['data']['accessToken'];
        $serverUrl = env('PRIMAVERA_API_URL');
        $projectId = 624401;
        $response = Http::withToken($accessToken)
          ->withHeaders([
            'select' => 'updateDate,projectId,projectCode,projectName,workspaceCode',
        ])
            ->get("{$serverUrl}/api/restapi/project/{$projectId}");

        if ($response->successful()) {
            dd($response->json());
            return response()->json([
                'success' => true,
                'projects' => $response->json(),
            ]);
        }

        return response()->json([
            'status' => 'error',
            'code' => $response->status(),
            'message' => $response->body(),
        ], $response->status());
       
    }

    public function getPrimaveraProjectByWorkSpaceId($workSpaceId){

        // 176301 - CIM
        $basicAuth =  $this->requestPrimaveraToken();
        if(!$basicAuth['success']){
            return $basicAuth;
        }

        $accessToken = $basicAuth['data']['accessToken'];
        $serverUrl = env('PRIMAVERA_API_URL');
        $response = Http::withToken($accessToken)
            ->acceptJson()
            ->get("{$serverUrl}/api/restapi/project/workspace/{$workSpaceId}");

        if ($response->successful()) {

            dd($response->json());
            return response()->json([
                'success' => true,
                'projects' => $response->json(),
            ]);
        }

        return response()->json([
            'status' => 'error',
            'code' => $response->status(),
            'message' => $response->body(),
        ], $response->status());
       
    }

    function callPrimaveraWithBasicAuth(){

        $username = env('PRIMAVERA_USERNAME');
        $password = env('PRIMAVERA_PASSWORD');
        $baseUrl = 'https://primavera-au1.oraclecloud.com/primediscovery/apitoken/request';

        $encode = base64_encode("{$username}:{$password}");
        
        // dd($encode);

        $client = new Client();

        try {
            $response = $client->post("{$baseUrl}/primediscovery/apitoken/request", [
                'query' => [
                    'scope' => "{$baseUrl}/api"
                ],
                'headers' => [
                    'Authorization' => 'Basic ' . $encode,
                    'Accept'        => 'application/json',
                ],
            ]);

            $status = $response->getStatusCode();
            $body = $response->getBody()->getContents();


            if ($status === 200) {
                return json_decode($body, true);
            }

            return [
                'status' => $response->getStatusCode(),
                'body'   => $body,
            ];
        } catch (RequestException $e) {
            return [
                'status' => $e,
                'message' => $e->getMessage(),
            ];
        }
    }
    public function exportP6XERProjectv2(){

        $basicAuth =  $this->requestPrimaveraToken();

        if(!$basicAuth['success']){
            return $basicAuth;
        }

        $projectId = 624401;
        $accessToken = $basicAuth['data']['accessToken'];
        $serverUrl = env('PRIMAVERA_API_URL');

        
        $response = Http::withToken($accessToken)
            ->acceptJson()
            ->get("{$serverUrl}/api/export/xer", [
                'projectId' => $projectId,
            ]);

        if ($response->successful()) {
            return response()->json([
                'status' => 'success',
                'data' => $response->json(),
            ]);
        }

        return response()->json([
            'status' => 'error',
            'code' => $response->status(),
            'message' => $response->body(),
        ], $response->status());
    }
 
    public function checkExportJobStatusAndDownload($jobId){

        $basicAuth = $this->requestPrimaveraToken();

        if (!$basicAuth['success']) {
            return $basicAuth;
        }

        $accessToken = $basicAuth['data']['accessToken'];
        $serverUrl = env('PRIMAVERA_API_URL');

        $response = Http::withToken($accessToken)
            ->get("{$serverUrl}/api/restapi/action/jobStatus/{$jobId}");

        
        // echo json_encode($response->json());

        if (!$response->successful()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to get job status',
                'details' => $response->json() ?: $response->body()
            ], $response->status());
        }

        $jobStatus = $response->json()['jobStatus'] ?? null;
    
        if ($jobStatus === 'COMPLETED') {
            // 2. Job completed — proceed to download
            return $this->downloadXERFile($jobId);
        }

        return response()->json([
            'status' => 'pending',
            'message' => "Job not yet completed. Current status: $jobStatus",
            'data' => $response->json()
        ]);
    }
    
    public function downloadXERFile(int $jobId){
            
        $authResponse = $this->requestPrimaveraToken();

        if (!$authResponse['success']) {
            return $authResponse;
        }

        $accessToken = $authResponse['data']['accessToken'];
        $serverUrl = env('PRIMAVERA_API_URL');

        $client = new \GuzzleHttp\Client();

        try {
            $response = $client->request('GET', "{$serverUrl}/api/restapi/action/download/job/{$jobId}?doEncode=false", [
                'headers' => [
                   'Authorization' => "Bearer {$accessToken}",
                   'Accept' => 'application/xml', 

                ],
            ]);

            // Save the .xer content directly
            $xerFilename = "project_{$jobId}.xer";
            $networkPath = 'http://180.232.65.149/ACC_Files/s1/' . $xerFilename;

          

            // Storage::disk('public')->put($xerFilename, $response->getBody()->getContents());
            file_put_contents($networkPath, $response->getBody()->getContents());
            return response()->json([
                'status' => 'success',
                'filename' => $xerFilename,
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Download failed',
                'details' => $e->getMessage(),
            ], 500);
        }
    }

    public function downloadXERFileOld(int $jobId){
        $authResponse = $this->requestPrimaveraToken();

        if (!$authResponse['success']) {
            return $authResponse;
        }

        $accessToken = $authResponse['data']['accessToken'];
        $serverUrl = env('PRIMAVERA_API_URL');

        $client = new \GuzzleHttp\Client();
        try {
            $response = $client->request('GET', "{$serverUrl}/api/restapi/action/download/job/{$jobId}?doEncode=false", [
                'headers' => [
                    'Authorization' => "Bearer {$accessToken}",
                    'Accept' => 'application/xml', // Required even if ZIP is returned
                ],
            ]);

            // Save to temporary ZIP file
            $tempPath = storage_path("app/temp/");
            if (!file_exists($tempPath)) {
                mkdir($tempPath, 0755, true);
            }

            $zipFilePath = $tempPath . "export_{$jobId}.xer";
            file_put_contents($zipFilePath, $response->getBody()->getContents());

            // Extract ZIP
            // $zip = new ZipArchive;
            // if ($zip->open($zipFilePath) === true) {
            //     for ($i = 0; $i < $zip->numFiles; $i++) {
            //         $entryName = $zip->getNameIndex($i);
            //         if (str_ends_with($entryName, '.xer')) {
            //             $xerContent = $zip->getFromIndex($i);

            //             // Save the .xer file to public storage
            //             Storage::disk('public')->put("project_{$jobId}.xer", $xerContent);
            //             $zip->close();
            //             unlink($zipFilePath);

            //             return response()->json([
            //                 'status' => 'success',
            //                 'filename' => "project_{$jobId}.xer"
            //             ]);
            //         }
            //     }

            //     $zip->close();
            //     unlink($zipFilePath);
            //     return response()->json(['status' => 'error', 'message' => 'No .xer file found in ZIP.'], 404);
            // } else {
            //     return response()->json(['status' => 'error', 'message' => 'Failed to open ZIP.'], 500);
            // }

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Download failed',
                'details' => $e->getMessage(),
            ], 500);
        }
    }

    public function exportP6XERProject(){
        $basicAuth = $this->requestPrimaveraToken();

        if (!$basicAuth['success']) {
            return $basicAuth;
        }

        $accessToken = $basicAuth['data']['accessToken'];
        $serverUrl = env('PRIMAVERA_API_URL');

        $payload = [
            'exportCompressedFile' => false, // Optional, if required
            'workspaceCode' => 'CIM Technology', // Use your actual workspaceCode
            'projectsInfo' => [
                [
                    "projectCode" => "App-Test-1", // required
                    "projectId" => 624401,          // required
                    "projectName" => "A.test" // required
                ]
            ]
        ];
        
        $response = Http::withToken($accessToken)
            ->acceptJson()
            ->withHeaders([
                'Content-Type' => 'application/json'
            ])
            ->post("{$serverUrl}/api/restapi/action/exportP6xer", $payload);


        if ($response->successful()) {
            return response()->json([
                'status' => 'success',
                'message' => 'Project export initiated successfully.',
                'data' => $response->json(),
            ]);
        }

        return response()->json([
            'status' => 'error',
            'message' => 'Failed to export XER project.',
            'details' => $response->json(),
        ], $response->status());
    }


    
}
