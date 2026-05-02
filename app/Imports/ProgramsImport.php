<?php

namespace App\Imports;

use App\Models\Program;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\SkipsOnError;
use Throwable;

class ProgramsImport implements ToModel, WithHeadingRow, SkipsOnError
{
    public function model(array $row)
    {
        // Skip empty rows
        if (empty($row['program_code']) || empty($row['program_name'])) {
            return null;
        }

        // Update if exists, otherwise create new
        return Program::updateOrCreate(
            ['code' => $row['program_code']], // unique field
            ['name' => $row['program_name']]
        );
    }

    public function onError(Throwable $error)
    {
        // You can log or ignore errors here safely
    }
}
