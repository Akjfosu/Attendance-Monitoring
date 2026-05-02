<?php

namespace App\Exports;

use App\Models\Program;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class ProgramsExport implements FromCollection, WithHeadings
{
    public function collection()
    {
        return Program::select('code', 'name', 'created_at')->get();
    }

    public function headings(): array
    {
        return ['Program Code', 'Program Name', 'Created At'];
    }
}
