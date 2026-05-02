<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Student extends Model
{
    protected $fillable = [
        'program_id',
        'year_level',
        'student_id',
        'first_name',
        'middle_name',
        'last_name',
        'course_id',
        'rfid_uid',
        'photo',
        'rfid_registered_at',
        'registered_by', 'is_disabled'
    ];

    protected $casts = [
    'rfid_registered_at' => 'datetime',
];

// Registered by Admin / SuperAdmin
public function registeredByUser()
{
    return $this->belongsTo(User::class, 'registered_by', 'id'); 
    // 'registered_by' column points to user_id (Admin/SuperAdmin)
}

    public function registeredByInstructor()
        {
            return $this->belongsTo(Instructor::class, 'registered_by');
        }

    public function rfidLogs()
    {
        return $this->hasMany(RfidLog::class, 'student_id', 'id');
    }

    public function courses()
    {
        return $this->belongsToMany(Course::class, 'course_student', 'student_id', 'course_id');
    }

    public function schedules()
    {
        return $this->belongsToMany(Schedule::class, 'schedule_student', 'student_id', 'schedule_id');
    }

    public function instructor()
    {
        return $this->belongsTo(Instructor::class, 'instructor_id');
    }

    public function program()
    {
        return $this->belongsTo(Program::class, 'program_id');
    }

    // ------------------- Name Accessors -------------------

    // Full name for index table: First Middle Last
    public function getFullNameAttribute()
    {
        $middle = $this->middle_name ? " {$this->middle_name}" : '';
        return "{$this->first_name}{$middle} {$this->last_name}";
    }

    // Formatted name for dropdown: Last, First Middle
    public function getFormattedNameAttribute()
    {
        $middle = $this->middle_name ? " {$this->middle_name}" : '';
        return "{$this->last_name}, {$this->first_name}{$middle}";
    }
}
