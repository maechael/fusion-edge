<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class QueueLogController extends Controller
{
    public function index(){
        $logs = DB::table('jobs')->orderByDesc('id')->get();
        return view('queue-logs', compact('logs'));
    }

}
