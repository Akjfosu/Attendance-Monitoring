<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Schedule extends Model
{
    use HasFactory;

    protected $fillable = [
        'program_id',
        'course_id',
        'room',
        'block',
    ];

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    public function instructors()
    {
        return $this->belongsToMany(Instructor::class, 'instructor_schedule');
    }

    public function program()
    {
        return $this->belongsTo(Program::class);
    }

    public function students()
    {
        return $this->belongsToMany(Student::class, 'student_schedule', 'schedule_id', 'student_id');
    }

    public function sessions()
    {
        return $this->hasMany(ScheduleSession::class);
    }

}
