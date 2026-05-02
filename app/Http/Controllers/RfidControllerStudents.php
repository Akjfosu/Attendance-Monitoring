<?php

namespace App\Http\Controllers;

use App\Models\Student;
use App\Models\Instructor;
use App\Models\Schedule;
use Illuminate\Http\Request;

class RFIDControllerStudents extends Controller
{
    // Get currently logged-in instructor (or null for admin/superadmin)
    private function getInstructor()
    {
        $user = auth()->user();
        $role = strtolower($user->role ?? '');

        if (in_array($role, ['admin', 'superadmin'])) {
            return null; // unrestricted access
        }

        if ($role === 'instructor') {
            // Load instructor by logged-in user
            return Instructor::where('user_id', $user->id)->first();
        }

        abort(403, 'Unauthorized access.');
    }

    // Get all course IDs assigned to this instructor via schedules
    private function getInstructorCourseIds($instructor)
    {
        return Schedule::whereHas('instructors', fn($q) => $q->where('instructors.id', $instructor->id))
            ->pluck('course_id')
            ->unique()
            ->toArray();
    }

    // Get instructor's courses with details
    private function getInstructorCourses($instructor)
    {
        return Schedule::with('course')
            ->whereHas('instructors', fn($q) => $q->where('instructors.id', $instructor->id))
            ->get()
            ->pluck('course')
            ->unique('id')
            ->filter();
    }

    // Get students filtered by instructor's assigned courses
    private function getStudentsQuery($instructor, $onlyUnregistered = false)
    {
        $query = Student::with('courses');

        if ($instructor) {
            // Get all course IDs the instructor teaches via schedules
            $courseIds = $this->getInstructorCourseIds($instructor);

            $query->whereHas('courses', function ($q) use ($courseIds) {
                $q->whereIn('courses.id', $courseIds);
            });
        }

        if ($onlyUnregistered) {
            $query->whereNull('rfid_uid');
        }

        return $query->orderBy('last_name')->orderBy('first_name');
    }

    // Show student RFID registration page
    public function index()
    {
        $instructor = $this->getInstructor();
        
        if ($instructor) {
            // For instructors, only show their assigned courses
            $courses = $this->getInstructorCourses($instructor);
            $students = $this->getStudentsQuery($instructor)->get();
        } else {
            // For admin/superadmin, show all courses and students
            $courses = \App\Models\Course::all();
            $students = Student::with('courses')->orderBy('last_name')->orderBy('first_name')->get();
        }

        return view('instructors.register_rfid', compact('students', 'instructor', 'courses'));
    }

    // Show form to register unregistered students
    public function showRegisterForm()
    {
        $instructor = $this->getInstructor();
        
        if ($instructor) {
            $courses = $this->getInstructorCourses($instructor);
            $students = $this->getStudentsQuery($instructor, true)->get();
        } else {
            $courses = \App\Models\Course::all();
            $students = Student::with('courses')
                ->whereNull('rfid_uid')
                ->orderBy('last_name')
                ->orderBy('first_name')
                ->get();
        }

        return view('instructors.register_rfid_form', compact('students', 'instructor', 'courses'));
    }

    // Store RFID registration
    public function store(Request $request)
    {
        $request->validate([
            'student_id' => 'required|exists:students,id',
            'rfid_uid'   => 'required|string|unique:students,rfid_uid',
        ]);

        $instructor = $this->getInstructor();
        $student = Student::with('courses')->findOrFail($request->student_id);

        // Admin or SuperAdmin registering directly
        if (!$instructor) {
            $student->update([
                'rfid_uid'           => $request->rfid_uid,
                'rfid_registered_at' => now(),
                'registered_by'      => null,
            ]);

            return redirect()->route('instructor.rfid.register')
                ->with('success', 'RFID registered successfully for ' . $student->full_name);
        }

        // Ensure student is in instructor's assigned courses via schedule
        $assignedCourseIds = $this->getInstructorCourseIds($instructor);
        $studentCourseIds = $student->courses->pluck('id')->toArray();

        if (!count(array_intersect($assignedCourseIds, $studentCourseIds))) {
            return back()->with('error', 'You can only register RFID for students in your assigned courses.');
        }

        $student->update([
            'rfid_uid'           => $request->rfid_uid,
            'registered_by'      => $instructor->id,
            'rfid_registered_at' => now(),
        ]);

        return redirect()->route('instructor.rfid.register')
            ->with('success', 'RFID registered successfully for ' . $student->full_name);
    }
}