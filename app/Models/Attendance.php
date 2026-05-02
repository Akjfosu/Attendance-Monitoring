<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Attendance extends Model
{
    use HasFactory;

    protected $fillable = ['uid', 'timestamp', 'schedule_id', 'user_role'];

    public function student()
    {
        return $this->belongsTo(Student::class, 'uid', 'rfid_tag');
    }

    public function instructor()
    {
        return $this->belongsTo(Instructor::class, 'uid', 'rfid_tag');
    }

    public function schedule()
    {
        return $this->belongsTo(Schedule::class, 'schedule_id');
    }

}
