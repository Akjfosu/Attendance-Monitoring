<?php

namespace App\Exports;

use App\Models\Student;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class StudentsExport implements FromCollection, WithHeadings
{
    public function collection()
    {
        return Student::with(['program', 'courses'])
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get()
            ->map(function ($student) {

                // Collect ALL class codes for the student (comma-separated)
                $classCodes = $student->courses->pluck('class_code')->implode(', ');

                if ($classCodes === '') {
                    $classCodes = 'N/A';
                }

                return [
                    'student_id'   => $student->student_id,
                    'last_name'    => $student->last_name,
                    'first_name'   => $student->first_name,
                    'middle_name'  => $student->middle_name,
                    'year_level'   => $student->year_level,
                    'program'      => optional($student->program)->name ?? 'N/A',
                    'class_code'   => $classCodes, // MULTIPLE codes exported
                ];
            });
    }

    public function headings(): array
    {
        return [
            'Student ID',
            'Last Name',
            'First Name',
            'Middle Name',
            'Year Level',
            'Program',
            'Class Code', // MULTI-CODE EXPORT
        ];
    }
}
