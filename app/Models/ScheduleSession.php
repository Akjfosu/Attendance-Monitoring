<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ScheduleSession extends Model
{
    use HasFactory;

    protected $fillable = [
        'schedule_id',
        'course_id',
        'day',
        'start_time',
        'end_time',
        'room', 
        'block',
    ];

    public function schedule()
    {
        return $this->belongsTo(Schedule::class);
    }

    public function course()
    {
        return $this->belongsTo(Course::class);
    }
}
