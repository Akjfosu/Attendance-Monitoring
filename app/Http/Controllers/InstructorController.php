<?php

namespace App\Http\Controllers;

use Maatwebsite\Excel\Facades\Excel;
use App\Models\Instructor;
use App\Models\Student;
use App\Models\Course;
use Illuminate\Http\Request;
use App\Exports\InstructorsExport;
use App\Imports\InstructorsImport;
use Illuminate\Support\Facades\Storage;

class InstructorController extends Controller
{
    public function index()
    {
        $instructors = Instructor::where('created_by', auth()->id())->get();
        return view('instructors.index', compact('instructors'));
    }

    public function getCourses($id)
    {
        $instructor = Instructor::with('courses.blocks')->findOrFail($id);

        // Return instructor courses if assigned, otherwise return all courses
        $courses = $instructor->courses->count()
            ? $instructor->courses
            : Course::with('blocks')->get();

        return response()->json(
            $courses->map(function ($course) {
                return [
                    'id' => $course->id,
                    'class_code' => $course->class_code,
                    'course_code' => $course->course_code,
                    'course_name' => $course->course_name,
                    'block' => $course->blocks->first()?->block,
                ];
            })
        );
    }

    public function create()
    {
        return view('instructors.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'employee_id' => 'required|string|unique:instructors',
            'last_name' => 'required|string|max:255',
            'first_name' => 'required|string|max:255',
            'middle_initial' => 'nullable|string|max:5',
            'photo' => 'nullable|image|mimes:jpeg,jpg,png|max:10240',
        ]);

        $rfid_uid = $request->input('rfid_uid');

        // Cross-table RFID check
        if (Student::where('rfid_uid', $rfid_uid)->exists() || Instructor::where('rfid_uid', $rfid_uid)->exists()) {
            return back()->withErrors(['rfid_uid' => 'This RFID is already taken'])->withInput();
        }

        $photoPath = $request->hasFile('photo') ? $request->file('photo')->store('instructors', 'public') : null;

        Instructor::create([
            'employee_id' => $request->employee_id,
            'last_name' => $request->last_name,
            'first_name' => $request->first_name,
            'middle_initial' => $request->middle_initial,
            'rfid_uid' => $rfid_uid,
            'photo' => $photoPath,
            'created_by' => auth()->id(),
        ]);

        return redirect()->route('instructors.index')->with('success', 'Instructor added successfully.');
    }

    public function edit(Instructor $instructor)
    {
        if ($instructor->created_by !== auth()->id()) abort(403);
        return view('instructors.edit', compact('instructor'));
    }

    public function update(Request $request, Instructor $instructor)
    {
        if ($instructor->created_by !== auth()->id()) abort(403);

        $request->validate([
            'employee_id' => 'required|string|unique:instructors,employee_id,' . $instructor->id,
            'last_name' => 'required|string|max:255',
            'first_name' => 'required|string|max:255',
            'middle_initial' => 'nullable|string|max:5',
            'photo' => 'nullable|image|mimes:jpeg,jpg,png|max:10240',
        ]);

        $rfid_uid = $request->input('rfid_uid');

        if (Student::where('rfid_uid', $rfid_uid)->exists() || 
            Instructor::where('rfid_uid', $rfid_uid)->where('id', '!=', $instructor->id)->exists()) {
            return back()->withErrors(['rfid_uid' => 'This RFID is already taken'])->withInput();
        }

        $updateData = [
            'employee_id' => $request->employee_id,
            'last_name' => $request->last_name,
            'first_name' => $request->first_name,
            'middle_initial' => $request->middle_initial,
            'rfid_uid' => $rfid_uid,
        ];

        if ($request->hasFile('photo')) {
            if ($instructor->photo) {
                Storage::disk('public')->delete($instructor->photo);
            }
            $updateData['photo'] = $request->file('photo')->store('instructors', 'public');
        }

        $instructor->update($updateData);

        return redirect()->route('instructors.index')->with('success', 'Instructor updated successfully.');
    }

    public function search(Request $request)
    {
        $query = $request->input('query');

        $instructors = Instructor::with('user')
            ->whereHas('user', function ($q) use ($query) {
                $q->where('name', 'like', "%{$query}%");
            })
            ->orWhere('employee_id', 'like', "%{$query}%")
            ->get();

        return response()->json($instructors);
    }

    public function getSchedules($id)
    {
        $schedules = \App\Models\Schedule::with('course')
            ->where('instructor_id', $id)
            ->get();

        return response()->json($schedules);
    }

    public function searchSchedule(Request $request)
    {
        $query = $request->input('query');

        $instructor = Instructor::with('user')
            ->whereHas('user', fn($q) => $q->where('name', 'like', "%{$query}%"))
            ->orWhere('employee_id', 'like', "%{$query}%")
            ->first();

        if (!$instructor) {
            return response()->json([]);
        }

        $schedules = \App\Models\Schedule::with('course')
            ->where('instructor_id', $instructor->id)
            ->get();

        return response()->json($schedules);
    }

    // Disable instructor
    public function destroy(Instructor $instructor)
    {
        if ($instructor->created_by !== auth()->id()) abort(403);

        $instructor->is_disabled = true;
        $instructor->rfid_uid = null;
        $instructor->save();

        return redirect()->route('instructors.index')->with('success', 'Instructor disabled successfully.');
    }

    // Enable instructor
    public function enable($id)
    {
        $instructor = Instructor::findOrFail($id);

        if ($instructor->created_by !== auth()->id()) abort(403);

        $instructor->is_disabled = false;
        $instructor->save();

        return redirect()->route('instructors.index')->with('success', 'Instructor enabled successfully.');
    }

    public function export()
    {
        return Excel::download(new InstructorsExport, 'instructors.xlsx');
    }

    public function import(Request $request)
    {
        $request->validate([
            'file' => 'required|mimes:xlsx,xls,csv',
        ]);

        $import = new InstructorsImport();
        Excel::import($import, $request->file('file'));

        $new = $import->getImportedCount();
        $existing = $import->getExistingCount();
        $duplicates = $import->getDuplicateNameCount();
        $duplicateNames = $import->getDuplicateNames();

        $message = "✅ Successfully imported {$new} new instructors.";
        if ($existing > 0) {
            $message .= " ⚠️ {$existing} instructors already existed (same ID).";
        }
        if ($duplicates > 0) {
            $message .= " 🚫 {$duplicates} duplicate names were skipped (same name, different ID).";
        }

        if ($duplicates > 0 && count($duplicateNames) <= 5) {
            $message .= " Skipped: " . implode(', ', $duplicateNames) . ".";
        }

        return redirect()->back()->with('success', $message);
    }

    public function registerRfid($id)
    {
        $instructor = Instructor::findOrFail($id);

        if ($instructor->created_by !== auth()->id()) abort(403);

        return view('instructors.register-rfid', compact('instructor'));
    }

    public function saveRfid(Request $request, $id)
    {
        $instructor = Instructor::findOrFail($id);

        if ($instructor->created_by !== auth()->id()) abort(403);

        $rfid_uid = $request->input('rfid_uid');

        if (Student::where('rfid_uid', $rfid_uid)->exists() || 
            Instructor::where('rfid_uid', $rfid_uid)->where('id', '!=', $instructor->id)->exists()) {
            return back()->withErrors(['rfid_uid' => 'This RFID is already taken'])->withInput();
        }

        $instructor->update([
            'rfid_uid' => $rfid_uid,
        ]);

        return redirect()->route('instructors.index')->with('success', 'RFID successfully registered for ' . $instructor->first_name . ' ' . $instructor->last_name . '.');
    }
}