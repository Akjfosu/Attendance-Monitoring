<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Session extends Model
{
    use HasFactory;

    protected $fillable = [
        'schedule_id',
        'course_id', 
        'day',
        'start_time',
        'end_time',
        'room',
        'block'
    ];

    // Relationship with schedule
    public function schedule()
    {
        return $this->belongsTo(Schedule::class);
    }

    // Relationship with course
    public function course()
    {
        return $this->belongsTo(Course::class);
    }
}