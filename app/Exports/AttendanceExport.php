<?php

namespace App\Exports;

use Carbon\Carbon;
use App\Models\RfidLog;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class AttendanceExport implements FromCollection, WithHeadings
{
    protected $date;
    protected $courseId;
    protected $instructorId;

    public function __construct($date = null, $courseId = null, $instructorId = null)
    {
        $this->date = $date;
        $this->courseId = $courseId;
        $this->instructorId = $instructorId;
    }

    public function collection(): Collection
    {
        $query = RfidLog::whereNotNull('student_id')->with(['student', 'schedule.course']);

        if (!empty($this->date)) {
            $query->whereDate('time_in', $this->date);
        }

        if (!empty($this->courseId)) {
            if (is_null($this->instructorId)) {
                // ADMIN: Try both schedule course AND student course
                $query->where(function($q) {
                    $q->whereHas('schedule', function($scheduleQuery) {
                        $scheduleQuery->where('course_id', $this->courseId);
                    })
                    ->orWhereHas('student', function($studentQuery) {
                        $studentQuery->where('course_id', $this->courseId);
                    });
                });
            } else {
                // INSTRUCTOR: Only through schedule
                $query->whereHas('schedule', function ($q) {
                    $q->where('course_id', $this->courseId);
                });
            }
        }

        if (!empty($this->instructorId)) {
            $query->whereHas('schedule', function($q) {
                $q->whereHas('instructors', function($instructorQuery) {
                    $instructorQuery->where('instructors.id', $this->instructorId);
                });
            });
        }

        $logs = $query->get();

        if ($logs->isEmpty()) {
            return collect([[
                'Student ID' => 'NO DATA',
                'UID'        => '-',
                'Name'       => '-',
                'Course'     => '-',
                'Time In'    => '-',
                'Time Out'   => '-',
            ]]);
        }

        return $logs->map(function ($log) {
            $courseName = $log->schedule?->course?->course_name 
                        ?? $log->student?->course?->course_name 
                        ?? '-';
            
            return [
                'Student ID' => $log->student?->student_id ?? $log->student?->id ?? 'N/A',
                'UID'        => $log->uid,
                'Name'       => ($log->student?->first_name ?? '') . ' ' . ($log->student?->last_name ?? 'Unknown'),
                'Course'     => $courseName,
                'Time In'    => $log->time_in ? Carbon::parse($log->time_in)->timezone('Asia/Manila')->format('Y-m-d H:i:s') : '-',
                'Time Out'   => $log->time_out ? Carbon::parse($log->time_out)->timezone('Asia/Manila')->format('Y-m-d H:i:s') : '-',
            ];
        });
    }

    public function headings(): array
    {
        return ['Student ID', 'UID', 'Name', 'Course', 'Time In', 'Time Out'];
    }
}