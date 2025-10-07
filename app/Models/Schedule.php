<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Schedule extends Model
{
    use HasFactory;

    protected $fillable = [
        'workspace_id',
        'project_id',
        'time',
        'type',
        'user_created',
    ];

    // A schedule can have many days (weekly schedules)
    public function days()
    {
        return $this->hasMany(ScheduleDay::class);
    }
}
