<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Program;
use App\Models\Student;
use App\Models\Instructor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;
use App\Imports\StudentsImport;
use App\Exports\StudentsExport;

class StudentController extends Controller
{
    private function normalizeRole()
    {
        return strtolower(str_replace([' ', '_'], '', auth()->user()->role ?? ''));
    }

    private function isAdmin()
    {
        $role = $this->normalizeRole();
        return in_array($role, ['admin', 'superadmin']);
    }

    private function isSuperAdmin()
    {
        $role = $this->normalizeRole();
        return $role === 'superadmin';
    }

    // List students
    public function index(Request $request)
    {
        $search = $request->input('search');
        $courseFilter = $request->input('course_id');
        $yearFilter = $request->input('year_level');
        $programFilter = $request->input('program_id');

        $students = Student::with(['courses', 'program', 'registeredByInstructor'])
            ->when($search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('student_id', 'like', "%{$search}%")
                      ->orWhere('first_name', 'like', "%{$search}%")
                      ->orWhere('middle_name', 'like', "%{$search}%")
                      ->orWhere('last_name', 'like', "%{$search}%");
                });
            })
            ->when($courseFilter, fn($q) => $q->whereHas('courses', fn($c) => $c->where('courses.id', $courseFilter)))
            ->when($yearFilter, fn($q) => $q->where('year_level', $yearFilter))
            ->when($programFilter, fn($q) => $q->where('program_id', $programFilter))
            ->latest()
            ->get();

        $courses = Course::all();
        $programs = Program::all();
        $years = ['1st Year', '2nd Year', '3rd Year', '4th Year'];

        return view('students.index', compact(
            'students', 'courses', 'programs', 'years',
            'search', 'courseFilter', 'yearFilter', 'programFilter'
        ));
    }

    // Create student
   public function create()
{
    if (!$this->isAdmin()) abort(403);

    // Get only courses that have at least one schedule session
    $courses = Course::whereHas('schedules.sessions')->get();
    
    $programs = Program::all();
    $years = ['1st Year', '2nd Year', '3rd Year', '4th Year'];

    return view('students.create', compact('courses', 'programs', 'years'));
}

    // Store student
    public function store(Request $request)
    {
        if (!$this->isAdmin()) abort(403);

        $rules = [
            'student_id' => 'required|string|unique:students',
            'first_name' => 'required|string|max:255',
            'middle_name'=> 'nullable|string|max:255',
            'last_name'  => 'required|string|max:255',
            'year_level' => 'required|string',
            'program_id' => 'required|exists:programs,id',
            'courses'    => 'required|array',
            'courses.*'  => 'exists:courses,id',
            'photo'      => 'nullable|image|mimes:jpg,jpeg,png|max:10240',
        ];

        if ($this->isSuperAdmin()) {
            $rules['rfid_uid'] = 'nullable|string';
        }

        $request->validate($rules);

        $rfid_uid = $this->isSuperAdmin() ? $request->input('rfid_uid') : null;

        if ($rfid_uid && (Student::where('rfid_uid', $rfid_uid)->exists() || Instructor::where('rfid_uid', $rfid_uid)->exists())) {
            return back()->withErrors(['rfid_uid' => 'This RFID is already taken'])->withInput();
        }

        $photoPath = $request->hasFile('photo') ? $request->file('photo')->store('student_photos', 'public') : null;

        // Determine who registered
        $registeredBy = null;
        $registeredByType = null;
        if (auth()->user()->role === 'Instructor') {
            $instructor = Instructor::where('user_id', auth()->id())->first();
            $registeredBy = $instructor->id ?? null;
            $registeredByType = 'instructor';
        } else {
            // Admin or SuperAdmin
            $registeredBy = null; // Admin has no FK
            $registeredByType = 'admin';
        }

        $student = Student::create([
            'student_id'         => $request->student_id,
            'first_name'         => $request->first_name,
            'middle_name'        => $request->middle_name,
            'last_name'          => $request->last_name,
            'year_level'         => $request->year_level,
            'program_id'         => $request->program_id,
            'rfid_uid'           => $rfid_uid,
            'rfid_registered_at' => $rfid_uid ? now() : null,
            'photo'              => $photoPath,
            'registered_by'      => $registeredBy,
            'registered_by_type' => $registeredByType,
        ]);

        $student->courses()->sync($request->courses);

        return redirect()->route('students.index')->with('success', 'Student added successfully!');
    }

    // Edit student
    public function edit($id)
{
    if (!$this->isAdmin()) abort(403);

    $student = Student::with('courses')->findOrFail($id);
    
    // Get courses that have schedule sessions PLUS courses already assigned to this student
    $courses = Course::whereHas('schedules.sessions')
        ->orWhereIn('id', $student->courses->pluck('id'))
        ->distinct()
        ->with(['schedules.sessions']) // ADD THIS LINE
        ->get();
    
    $programs = Program::all();
    $years = ['1st Year', '2nd Year', '3rd Year', '4th Year'];

    return view('students.edit', compact('student', 'courses', 'programs', 'years'));
}

    // Update student
    public function update(Request $request, $id)
    {
        if (!$this->isAdmin()) abort(403);

        $student = Student::findOrFail($id);

        // validation rules...
        $rules = [
            'student_id' => 'required|string|unique:students,student_id,' . $id,
            'first_name' => 'required|string|max:255',
            'middle_name'=> 'nullable|string|max:255',
            'last_name'  => 'required|string|max:255',
            'year_level' => 'required|string',
            'program_id' => 'required|exists:programs,id',
            'courses'    => 'required|array',
            'courses.*'  => 'exists:courses,id',
            'photo'      => 'nullable|image|mimes:jpg,jpeg,png|max:10240',
        ];

        if ($this->isSuperAdmin()) {
            $rules['rfid_uid'] = 'nullable|string';
        }

        $request->validate($rules);

        $rfid_uid = $this->isSuperAdmin() ? $request->input('rfid_uid') : $student->rfid_uid;

        if ($rfid_uid && (Student::where('rfid_uid', $rfid_uid)->where('id', '!=', $id)->exists()
            || Instructor::where('rfid_uid', $rfid_uid)->exists())) {
            return back()->withErrors(['rfid_uid' => 'This RFID is already taken'])->withInput();
        }

        if ($request->hasFile('photo')) {
            if ($student->photo && Storage::disk('public')->exists($student->photo)) {
                Storage::disk('public')->delete($student->photo);
            }
            $student->photo = $request->file('photo')->store('student_photos', 'public');
        }

        // Update RFID info and who registered it
        if ($rfid_uid) {
            if (auth()->user()->role === 'Instructor') {
                $instructor = Instructor::where('user_id', auth()->id())->first();
                $student->registered_by = $instructor->id ?? null;
                $student->registered_by_type = 'instructor';
            } else {
                $student->registered_by = null; // Admin has no FK
                $student->registered_by_type = 'admin';
            }

            $student->rfid_registered_at = now();
            $student->rfid_uid = $rfid_uid;
        }

        $student->update([
            'student_id'   => $request->student_id,
            'first_name'   => $request->first_name,
            'middle_name'  => $request->middle_name,
            'last_name'    => $request->last_name,
            'year_level'   => $request->year_level,
            'program_id'   => $request->program_id,
            'photo'        => $student->photo,
            'rfid_uid'     => $student->rfid_uid,
            'rfid_registered_at' => $student->rfid_registered_at,
            'registered_by'      => $student->registered_by,
            'registered_by_type' => $student->registered_by_type,
        ]);

        $student->courses()->sync($request->courses);

        return redirect()->route('students.index')->with('success', 'Student updated successfully!');
    }

    // Disable student (single)
    public function destroy($id)
    {
        if (!$this->isAdmin()) abort(403);

        $student = Student::findOrFail($id);

        $student->is_disabled = true;
        $student->rfid_uid = null;
        $student->save();

        return redirect()->route('students.index')->with('success', 'Student has been disabled successfully!');
    }

        // Bulk delete students - FIXED VERSION
    public function bulkDelete(Request $request)
    {
        if (!$this->isAdmin()) abort(403);
        
        $request->validate([
            'student_ids' => 'required|string'
        ]);
        
        $studentIds = explode(',', $request->student_ids);
        
        // Validate each ID
        $validIds = [];
        foreach ($studentIds as $id) {
            if (is_numeric($id) && Student::where('id', $id)->exists()) {
                $validIds[] = (int)$id;
            }
        }
        
        if (empty($validIds)) {
            return redirect()->route('students.index')
                ->with('error', 'No valid students selected for deletion.');
        }
        
        try {
            // ACTUALLY DELETE THE STUDENTS (not disable)
            $count = Student::whereIn('id', $validIds)->delete();
            
            if ($count > 0) {
                return redirect()->route('students.index')
                    ->with('success', "{$count} student(s) have been deleted successfully!");
            }
            
            return redirect()->route('students.index')
                ->with('error', 'No students were deleted.');
                
        } catch (\Exception $e) {
            return redirect()->route('students.index')
                ->with('error', 'Error deleting students: ' . $e->getMessage());
        }
    }

    // Enable student
    public function enable($id)
    {
        if (!$this->isAdmin()) abort(403);

        $student = Student::findOrFail($id);
        $student->is_disabled = false;
        $student->save();

        return redirect()->route('students.index')->with('success', 'Student enabled successfully!');
    }

    // RFID Logs
    public function rfidLogs(Request $request)
    {
        $instructorFilter = $request->input('instructor_id');

        $students = Student::with(['registeredByInstructor', 'registeredByUser'])
            ->whereNotNull('rfid_uid')
            ->when($instructorFilter, fn($q) => $q->where('registered_by', $instructorFilter))
            ->orderBy('rfid_registered_at', 'desc')
            ->get();

        $instructors = Instructor::all();

        return view('admin.rfid_logs', compact('students', 'instructors', 'instructorFilter'));
    }

    // Import students - UPDATED WITH PROPER ERROR HANDLING
    // Import students - UPDATED WITH BETTER ERROR MESSAGES
public function import(Request $request)
{
    $request->validate([
        'file' => 'required|mimes:xlsx,xls',
    ]);

    try {
        $import = new StudentsImport();
        Excel::import($import, $request->file('file'));

        $new = $import->getImportedCount();
        $existing = $import->getExistingCount();
        $duplicates = $import->getDuplicateNameCount();
        $missingClassCodes = $import->getMissingClassCodes();

        $message = "✅ Successfully imported {$new} new students.";
        
        if ($existing > 0) {
            $message .= " ⚠️ {$existing} students already existed (same ID).";
        }
        if ($duplicates > 0) {
            $message .= " 🚫 {$duplicates} duplicate names were skipped (same name, different ID).";
        }
        
        // IMPROVED: Clearer error messages for missing class codes
        if (!empty($missingClassCodes)) {
            $missingCount = count($missingClassCodes);
            $sampleCodes = implode(', ', array_slice($missingClassCodes, 0, 5));
            $message .= " ❌ {$missingCount} class code(s) were skipped: {$sampleCodes}";
            if ($missingCount > 5) {
                $message .= " and " . ($missingCount - 5) . " more...";
            }
        }

        return redirect()->back()->with('success', $message);

    } catch (\Exception $e) {
        return redirect()->back()->with('error', 'Import failed: ' . $e->getMessage());
    }
}

    // Export students
    public function export()
    {
        return Excel::download(new StudentsExport, 'students.xlsx');
    }
}