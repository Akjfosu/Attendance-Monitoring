<?php

namespace App\Imports;

use App\Models\Student;
use App\Models\Program;
use App\Models\Course;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class StudentsImport implements ToCollection, WithHeadingRow
{
    public int $importedCount = 0;
    public int $existingCount = 0;
    public int $duplicateNameCount = 0;
    public array $missingClassCodes = [];

    public function collection(Collection $rows)
    {
        foreach ($rows as $index => $row) {
            $rowNumber = $index + 2;

            if (empty($row['student_id']) || empty($row['first_name']) || empty($row['last_name'])) {
                continue;
            }

            $studentId  = trim($row['student_id']);
            $firstName  = trim(strtolower($row['first_name']));
            $middleName = trim(strtolower($row['middle_name'] ?? ''));
            $lastName   = trim(strtolower($row['last_name']));
            $yearLevel  = trim($row['year_level'] ?? $row['year'] ?? '1st Year');
            $programName = trim($row['program'] ?? '');
            $classCodes  = trim($row['class_code'] ?? '');

            /**
             * MULTI-COURSE VALIDATION - UPDATED: Check for schedules
             */
            $codes = collect(explode(',', $classCodes))
                ->map(fn($code) => trim($code))
                ->filter();

            $invalidFound = false;
            $coursesToAttach = []; // Store valid course IDs

            foreach ($codes as $code) {
                // CHANGED: Check if course exists
                $course = Course::where('class_code', $code)->first();
                
                if (!$course) {
                    $this->missingClassCodes[] = "Row {$rowNumber}: '{$code}' (Course not found)";
                    $invalidFound = true;
                } 
                // CHANGED: Check if course has schedules with sessions
                elseif (!$course->schedules()->whereHas('sessions')->exists()) {
                    $this->missingClassCodes[] = "Row {$rowNumber}: '{$code}' (Course has no schedule)";
                    $invalidFound = true;
                } else {
                    $coursesToAttach[] = $course->id;
                }
            }

            if ($invalidFound) {
                continue; // Skip whole row
            }

            /**
             * CHECK IF STUDENT ALREADY EXISTS
             */
            $existingStudent = Student::where('student_id', $studentId)->first();

            if ($existingStudent) {
                // Existing student → Only attach valid courses
                if (!empty($coursesToAttach)) {
                    $existingStudent->courses()->syncWithoutDetaching($coursesToAttach);
                }
                $this->existingCount++;
                continue;
            }

            /**
             * CHECK DUPLICATE BY NAME (but still allow course updating)
             */
            $duplicateByName = Student::whereRaw(
                'LOWER(first_name) = ? AND LOWER(last_name) = ? AND LOWER(middle_name) = ?',
                [$firstName, $lastName, $middleName]
            )->first();

            if ($duplicateByName) {
                // Same name, update courses only
                if (!empty($coursesToAttach)) {
                    $duplicateByName->courses()->syncWithoutDetaching($coursesToAttach);
                }
                $this->duplicateNameCount++;
                continue;
            }

            /**
             * CREATE NEW STUDENT
             */
            $program = null;
            if ($programName !== '') {
                $program = Program::firstOrCreate(
                    ['name' => $programName],
                    ['code' => strtoupper(substr(preg_replace('/\s+/', '', $programName), 0, 5))]
                );
            }

            // Create brand new student (preserving all original fields)
            $student = Student::create([
                'student_id'  => $studentId,
                'first_name'  => ucfirst($firstName),
                'middle_name' => ucfirst($middleName),
                'last_name'   => ucfirst($lastName),
                'year_level'  => $yearLevel,
                'program_id'  => $program?->id,
                'rfid_uid'    => null, // Default values preserved
                'rfid_registered_at' => null,
                'photo'       => null,
                'registered_by' => null,
                'registered_by_type' => null,
                'is_disabled' => false,
            ]);

            // Assign validated courses
            if (!empty($coursesToAttach)) {
                $student->courses()->sync($coursesToAttach);
            }

            $this->importedCount++;
        }
    }

    /**
     * MULTIPLE COURSES HANDLER - KEPT FOR BACKWARD COMPATIBILITY
     * Supports: "IT101, IT102, IT103"
     */
    private function processCoursesByClassCode(Student $student, string $classCodes): void
    {
        if (empty($classCodes) || strtoupper($classCodes) === 'N/A') {
            return;
        }

        $codes = collect(explode(',', $classCodes))
            ->map(fn($code) => trim($code))
            ->filter();

        foreach ($codes as $code) {
            $course = Course::where('class_code', $code)->first();

            if ($course) {
                // Add without removing existing ones
                $student->courses()->syncWithoutDetaching([$course->id]);
            } else {
                $this->missingClassCodes[] = $code;
            }
        }
    }

    public function getImportedCount(): int
    {
        return $this->importedCount;
    }

    public function getExistingCount(): int
    {
        return $this->existingCount;
    }

    public function getDuplicateNameCount(): int
    {
        return $this->duplicateNameCount;
    }

    public function getMissingClassCodes(): array
    {
        return array_unique($this->missingClassCodes);
    }
}