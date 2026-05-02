<?php

namespace App\Exports;

use App\Models\Course;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class CoursesExport implements FromCollection, WithHeadings
{
    public function collection()
    {
        return Course::select('id', 'class_code', 'course_code', 'course_name', 'block', 'created_at')->get();
    }

    public function headings(): array
    {
        return ['ID', 'Class Code','Course Code', 'Course Name', 'Block', 'Created At'];
    }
}
