<?php

namespace App\Exports;

use Carbon\Carbon;
use App\Models\RfidLog;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Illuminate\Support\Facades\Auth;

class InstructorAttendanceExport implements FromCollection, WithHeadings
{
    protected $date;

    public function __construct($date = null)
    {
        $this->date = $date;
    }

    public function collection(): Collection
    {
        $user = Auth::user();

        $query = RfidLog::with('instructor')
                        ->whereNotNull('instructor_id'); // Only include logs with instructor_id

        // If the logged-in user is an instructor, only fetch their logs
        if ($user->role === 'instructor' && $user->instructor) {
            $query->where('instructor_id', $user->instructor->id);
        }

        // Apply date filter if provided
        if ($this->date) {
            $query->whereDate('time_in', $this->date);
        }

        $logs = $query->get();

        if ($logs->isEmpty()) {
            return collect([[
                'Last Name'   => '-',
                'First Name'  => '-',
                'Middle Name' => '-',
                'Time In'     => '-',
                'Time Out'    => '-',
            ]]);
        }

        // Sort alphabetically by Last Name → First Name → Middle Name
        $logs = $logs->sortBy(function ($log) {
            $instructor = $log->instructor;
            return strtolower(
                ($instructor?->last_name ?? '') . '|' .
                ($instructor?->first_name ?? '') . '|' .
                ($instructor?->middle_initial ?? '')
            );
        });

        return $logs->map(function ($log) {
            $instructor = $log->instructor;

            return [
                'Last Name'   => $instructor?->last_name ?? '-',
                'First Name'  => $instructor?->first_name ?? '-',
                'Middle Name' => $instructor?->middle_initial ?? '-',
                'Time In'     => $log->time_in ? Carbon::parse($log->time_in)->format('Y-m-d H:i') : '-',
                'Time Out'    => $log->time_out ? Carbon::parse($log->time_out)->format('Y-m-d H:i') : '-',
            ];
        });
    }

    public function headings(): array
    {
        return ['Last Name', 'First Name', 'Middle Name', 'Time In', 'Time Out'];
    }
}
