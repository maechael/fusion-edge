<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\QueueLogController;
use App\Http\Controllers\PrimaveraCloudController;
use App\Http\Controllers\PrimaveraSyncController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\ScheduleController;
use App\Http\Controllers\PrimaveraScheduleController;




/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

Route::get('/', function () {
     return redirect()->route('settings');
});

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::get('/settings', [SettingsController::class, 'index'])
    ->name('settings');

Route::middleware('auth')->group(function () {  
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::get('/queue-logs', [QueueLogController::class, 'index']);

        
    Route::get('/settings', [SettingsController::class, 'index'])
        ->name('settings');
        

});
Route::get('/primavera/test', [PrimaveraCloudController::class, 'requestApiTokenGuzzle']);


Route::apiResource('schedules', ScheduleController::class);
Route::post('/schedules/store', [ScheduleController::class, 'store']);
Route::get('/schedules/fetch', [ScheduleController::class, 'show']);
Route::get('/schedules/publish/test', [ScheduleController::class, 'publish']);
Route::post('/schedules/publish/manual', [PrimaveraScheduleController::class, 'publishNow']);
Route::get('/schedules/publish/automatic', [PrimaveraScheduleController::class, 'automaticPublish']);




Route::get('/primavera/getfolderinserver', [PrimaveraCloudController::class, 'getFoldersv2']);
Route::get('/primavera/basic-auth', [PrimaveraCloudController::class, 'requestPrimaveraToken']);
Route::get('/primavera/getworkspace', [PrimaveraCloudController::class, 'getPrimaveraWorkSpace']);
Route::get('/primavera/getproject', [PrimaveraCloudController::class, 'getPrimaveraProject']);
Route::get('/primavera/getprojectbyworkspace/{id}', [PrimaveraCloudController::class, 'getPrimaveraProjectByWorkSpaceId']);
Route::get('/primavera/exportp6xerproject', [PrimaveraCloudController::class, 'exportP6XERProject']);
Route::get('/primavera/exportp6xerprojectv2', [PrimaveraCloudController::class, 'exportP6XERProjectv2']);
Route::get('/primavera/checkjobstatus/{id}', [PrimaveraCloudController::class, 'checkExportJobStatusAndDownload']);
Route::get('/primavera/getfolders', [PrimaveraCloudController::class, 'getFolders']);

Route::get('/sync-primavera-projects', [PrimaveraSyncController::class, 'dispatchChecks']);
Route::get('/transfer-primavera-projects', [PrimaveraSyncController::class, 'dispatchTransfer']);

require __DIR__.'/auth.php';
