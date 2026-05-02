<?php

namespace App\Imports;

use App\Models\Instructor;
use Illuminate\Support\Facades\Auth;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Illuminate\Support\Collection;
use Throwable;

class InstructorsImport implements ToCollection, WithHeadingRow
{
    public int $importedCount = 0;
    public int $existingCount = 0;
    public int $duplicateNameCount = 0;
    public array $duplicateNames = [];

    public function collection(Collection $rows)
    {
        foreach ($rows as $row) {
            if (empty($row['employee_id']) || empty($row['first_name']) || empty($row['last_name'])) {
                continue;
            }

            $employeeId = trim($row['employee_id']);
            $firstName = strtolower(trim($row['first_name']));
            $middleInitial = strtolower(trim($row['middle_initial'] ?? ''));
            $lastName = strtolower(trim($row['last_name']));

            // 1. Check by employee ID
            $existingInstructor = Instructor::where('employee_id', $employeeId)->first();
            if ($existingInstructor) {
                $this->existingCount++;
                continue;
            }

            // 2. Check for same name (case-insensitive)
            $duplicateByName = Instructor::whereRaw('LOWER(first_name) = ? AND LOWER(last_name) = ? AND LOWER(middle_initial) = ?', [
                $firstName,
                $lastName,
                $middleInitial,
            ])->first();

            if ($duplicateByName) {
                $this->duplicateNameCount++;
                $this->duplicateNames[] = ucfirst($firstName) . ' ' . ucfirst($lastName);
                continue;
            }

            // 3. Create new instructor
            Instructor::create([
                'employee_id'    => $employeeId,
                'first_name'     => ucfirst($firstName),
                'middle_initial' => strtoupper($middleInitial),
                'last_name'      => ucfirst($lastName),
                'created_by'     => Auth::id(),
            ]);

            $this->importedCount++;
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

    public function getDuplicateNames(): array
    {
        return $this->duplicateNames;
    }

    public function onError(Throwable $error)
    {
        // You can log or silently skip errors here
    }
}
