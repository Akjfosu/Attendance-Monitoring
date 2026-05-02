<?php

namespace App\Exports;

use Carbon\Carbon;
use App\Models\RfidLog;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class StudentAttendanceExport implements FromCollection, WithHeadings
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

        if ($this->date) {
            $query->whereDate('time_in', $this->date);
        }

        if ($this->courseId) {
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
                $query->whereHas('schedule', fn($q) => $q->where('course_id', $this->courseId));
            }
        }

        if ($this->instructorId) {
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
                'Last Name'  => '-',
                'First Name' => '-',
                'Middle Name'=> '-',
                'Course'     => '-',
                'Time In'    => '-',
                'Time Out'   => '-',
            ]]);
        }

        // Sort alphabetically by Last Name, then First Name, then Middle Name
        $logs = $logs->sortBy(function($log) {
            $student = $log->student;
            return strtolower(
                ($student?->last_name ?? '') . '|' .
                ($student?->first_name ?? '') . '|' .
                ($student?->middle_name ?? '')
            );
        });

        return $logs->map(function($log) {
            $student = $log->student;

            $courseName = $log->schedule?->course?->course_name 
                        ?? $student?->course?->course_name 
                        ?? '-';

            return [
                'Student ID' => $student?->student_id ?? 'N/A',
                'Last Name'  => $student?->last_name ?? '-',
                'First Name' => $student?->first_name ?? '-',
                'Middle Name'=> $student?->middle_name ?? '-',
                'Course'     => $courseName,
                'Time In'    => $log->time_in ? Carbon::parse($log->time_in)->format('Y-m-d H:i') : '-',
                'Time Out'   => $log->time_out ? Carbon::parse($log->time_out)->format('Y-m-d H:i') : '-',
            ];
        });
    }

    public function headings(): array
    {
        return [
            'Student ID', 'Last Name', 'First Name', 'Middle Name', 'Course', 'Time In', 'Time Out'
        ];
    }
}