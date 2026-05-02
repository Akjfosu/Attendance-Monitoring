<?php

namespace App\Exports;

use App\Models\Instructor;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class InstructorsExport implements FromCollection, WithHeadings
{
    public function collection()
    {
        return Instructor::select('employee_id', 'last_name', 'first_name', 'middle_initial')->get();
    }

    public function headings(): array
    {
        return ['Employee ID', 'Last Name', 'First Name', 'Middle Initial'];
    }
}
