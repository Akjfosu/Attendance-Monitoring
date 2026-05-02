<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Instructor extends Model
{
    use HasFactory;

    protected $fillable = [
        'employee_id',
        'last_name',
        'first_name',
        'middle_initial',
        'rfid_uid',
        'program_id',
        'user_id',
        'created_by',
        'photo',
    ];

    public function program()
    {
        return $this->belongsTo(Program::class);
    }
    
    public function courses()
    {
        return $this->belongsToMany(Course::class, 'course_instructor', 'instructor_id', 'course_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function schedules()
    {
        return $this->belongsToMany(Schedule::class, 'instructor_schedule');
    }

    public function rfidLogs()
    {
        return $this->hasMany(RfidLog::class, 'instructor_id', 'id');
    }

    public function students()
    {
        return $this->hasMany(Student::class, 'instructor_id');
    }

    
}
