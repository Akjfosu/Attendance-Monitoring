<?php


namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class RfidLog extends Model
{
    protected $fillable = ['uid', 'student_id', 'instructor_id', 'schedule_id', 'time_in', 'time_out'];

    public function student()
    {
        return $this->belongsTo(Student::class, 'student_id', 'id'); // fixed I think
    }

    public function instructor()
    {
        return $this->belongsTo(\App\Models\Instructor::class, 'instructor_id');
    }


    public function schedule()
    {
        return $this->belongsTo(Schedule::class, 'schedule_id', 'id'); // ✅ fixed I think
    }

    // Force created_at & updated_at to Asia/Manila
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            $model->created_at = Carbon::now('Asia/Manila');
            $model->updated_at = Carbon::now('Asia/Manila');
        });

        static::updating(function ($model) {
            $model->updated_at = Carbon::now('Asia/Manila');
        });
    }
}

