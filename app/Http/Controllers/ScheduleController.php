<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Schedule;
use App\Models\ScheduleDay;
use Carbon\Carbon;
use DB,Storage,Http;
use Illuminate\Support\Facades\Mail;
use App\Mail\TestMail; 
class ScheduleController extends Controller
{

    
    public function store(Request $request){

        $request->validate([
            'workspace'     => 'required|integer',
            'project'       => 'required|integer',
            'type'          => 'required|string|in:daily,weekly,custom,never',
            'time-release'  => ['required_if:type,daily,weekly,custom', 'nullable', 'date_format:H:i'],
            'day'           => 'required_if:type,weekly|string',
            'days'          => 'required_if:type,custom|array|min:1',
        ]);

        DB::beginTransaction();
        try {
            $isUpdate = false;
            $schedule = Schedule::where('project_id', $request->project)->first();

            if ($schedule) {
                $schedule->update([
                    'workspace_id'     => $request->workspace,
                    'time'             => $request->type !== 'never' ? $request['time-release'] : null,
                    'type'             => $request->type,
                    'user_created'     => auth()->id(),
                    'date_lastupdated' => now(),
                ]);

                $schedule->days()->delete();
                $isUpdate = true;
            } else {
                // create new
                $schedule = Schedule::create([
                    'workspace_id'     => $request->workspace,
                    'project_id'       => $request->project,
                    'time'             => $request->type !== 'never' ? $request['time-release'] : null,
                    'type'             => $request->type,
                    'user_created'     => auth()->id(),
                    'date_created'     => now(),
                    'date_lastupdated' => now(),
                ]);
            }

            // save schedule days
            if ($request->type === 'weekly' && $request->filled('day')) {
                ScheduleDay::create([
                    'schedule_id' => $schedule->id,
                    'day' => $this->normalizeDay($request->day),
                ]);
            }

            if ($request->type === 'custom' && $request->filled('days')) {
                foreach ($request->days as $day) {
                    ScheduleDay::create([
                        'schedule_id' => $schedule->id,
                        'day' => $this->normalizeDay($day),
                    ]);
                }
            }

            DB::commit();

            return response()->json([
                'success'     => true,
                'schedule_id' => $schedule->id,
                'message'     => $isUpdate
                    ? 'Schedule updated successfully!'
                    : 'Schedule added successfully!',
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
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
        $subFolder = 'xer_files';
        $fullPath = Storage::disk('public')->path($subFolder . DIRECTORY_SEPARATOR . $fileName);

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
            $newFilePath = $targetFolderPath . DIRECTORY_SEPARATOR . $fileName;

            // Attempt to move the file
            if (rename($fullPath, $newFilePath)) {
                return [
                    'success' => true,
                    'message' => "File moved to existing folder: {$targetFolderPath}"
                ];
            } else {
                return [
                    'success' => false,
                    'message' => "Failed to move file to existing folder."
                ];
            }

        } else {
            $basePath = env('FOLDER_BASE_PATH');  // Ensure this is defined correctly
            $targetFolderPath = $basePath . DIRECTORY_SEPARATOR . "newProjectFolder" . DIRECTORY_SEPARATOR . $folderName;

            if (!is_dir($targetFolderPath)) {
                if (!mkdir($targetFolderPath, 0777, true)) {
                    return [
                        'success' => false,
                        'message' => "Failed to create fallback folder: {$targetFolderPath}"
                    ];
                }
            }

            $newFilePath = $targetFolderPath . DIRECTORY_SEPARATOR . $fileName;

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



    public function publish(){

        $fileName = "B.S383.xer";
        $folderName = "B.S383";
        dd($this->moveFileToExistingOrNewFolder($fileName,$folderName));
        $path = "";
        $data = [
            "message" => '
            <p>New schedule <strong>{$path}</strong> has been successfully uploaded to:</p>
                <table border="1" cellspacing="0" cellpadding="8" style="border-collapse: collapse; width: 100%; max-width: 600px; font-family: Arial, sans-serif; font-size: 14px;">
                    <tr style="background-color: #f2f2f2;">
                        <td><strong>Folder</strong></td>
                        <td>New Schedules Folder</td>
                    </tr>
                    <tr>
                        <td><strong>Upload Time</strong></td>
                        <td>[Timestamp UTC]</td>
                    </tr>
                    <tr style="background-color: #f9f9f9;">
                        <td><strong>Status</strong></td>
                        <td><span style="color: #ffffff;font-weight:bold;background: #f11b1b;padding: 3px 5px;font-size: 12px;border-radius: 10px;">Not Published</span></td>
                    </tr>
                    <tr >
                        <td><strong>Logs</strong></td>
                        <td><a href="[Link to logs]" target="_blank">View Logs</a></td>
                    </tr>
                </table>
            <p style="margin-top:15px; color:#000;">
                Important: You must publish this schedule in <strong>Schedule</strong> before it becomes available.
            </p>
            <p style="color: #666; font-size: 12px;">
                This is an automated notification — please do not reply.
            </p>',
            "title"   => "New Schedule Uploaded Action Required",
            "subject" => "New Schedule Uploaded Action Required",
        ];

        Mail::to(env('EMAIL_DEFAULT'))->send(
            new TestMail("test", $data, "Successfully Published")
        );


        return "";
        // $data = [
        //     "message" => "Message",
        //     "title"   => "title Email",
        //     "subject" => "Subject Email",
        // ];
        // Mail::to('patrickanonuevo.developer@gmail.com')->send(
        //    new TestMail('test', $data, 'Test Email')
        // );


        // return "";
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

            
        dd($schedules);
        

        return "";

        $data = ['name' => 'Patrick',"message"=> "Test"];
        Mail::to('patrickanonuevo.developer@gmail.com')->send(
           new TestMail('test', $data, 'Test Email')
        );


        dd(response()->json([
            'status' => 'success',
            'message' => "Email of type '{$type}' has been sent!"
        ]));


             
        // $emailBody = "Test";
        // $response = Mail::raw($emailBody, function ($message) {
        //     $message->to('maechael108@gmail.com')
        //         ->subject('New Schedule');
        // });

        // dd($response);


        $fileName = "B.S382.xer";
        $folderName = "B.S382";
        $fullPath = Storage::disk('public')->path($fileName);
        $response = Http::withBasicAuth('tester', 'wrd/MIND143')
        ->attach(
            'file',
            file_get_contents($fullPath),
            $fileName
        )
        ->post('http://180.232.65.149/ACC_Files/upload.php', [
            'folder' => $folderName
        ]);

        dd($response->body());

    }

    public function show(Request $request){

        $schedule = Schedule::with('days')
            ->where('project_id', $request->project_id)
            ->first();

        if (! $schedule) {
            return response()->json([
                'success' => false,
                'message' => 'No schedule found'
            ]);
        }

        return response()->json([
            'success' => true,
            'data'    => [
                'id'           => $schedule->id,
                'workspace_id' => $schedule->workspace_id,
                'project_id'   => $schedule->project_id,
                'type'         => $schedule->type,
                'time'         => $schedule->time,
                'days'         => $schedule->days->map(fn($d) => [
                    'id'  => $d->id,
                    'day' => $d->day
                ])
            ]
        ]);
    }



    private function normalizeDay($day)
    {
        $map = [
            'MON' => 'Monday',
            'TUE' => 'Tuesday',
            'WED' => 'Wednesday',
            'THU' => 'Thursday',
            'FRI' => 'Friday',
            'SAT' => 'Saturday',
            'SUN' => 'Sunday',
        ];
        return $map[strtoupper($day)] ?? $day;
    }
}
