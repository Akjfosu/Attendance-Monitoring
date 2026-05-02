<?php

namespace App\Imports;

use App\Models\Course;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\SkipsOnError;
use Throwable;

class CoursesImport implements ToModel, WithHeadingRow, SkipsOnError
{
    public function model(array $row)
    {
        // Skip if course_code or class_code is missing
        if (empty($row['course_code']) || empty($row['class_code'])) {
            return null;
        }

        // Update if exists, otherwise create new
        return Course::updateOrCreate(
            [
                'course_code' => trim($row['course_code']),
                'class_code'  => trim($row['class_code']),
            ],
            [
                'course_name' => trim($row['course_name'] ?? ''),
                'block'       => trim($row['block'] ?? ''),
            ]
        );
    }

    public function onError(Throwable $error)
    {
        // Optional: log or silently skip errors
    }
}
