<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Exports\StudentAttendanceExport;
use App\Exports\InstructorAttendanceExport;
use App\Models\Instructor; // ← ADDED THIS IMPORT
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Support\Facades\Auth;

class AttendanceExportController extends Controller
{
    // Export student logs
    public function downloadStudents(Request $request)
    {
        $date = $request->input('date');

        // FIX: get the actual course from the schedule being viewed
        $courseId = $request->input('course_id') ?: $request->input('selected_course');

        // ============================================================
        // 🚨 FIXED: OLD CODE WAS BROKEN FOR NEW INSTRUCTORS
        // ============================================================
        // OLD: ❌ $instructorId = Auth::user()->instructor->id ?? null;
        // Problem: New instructors don't have ->instructor relationship yet
        // ============================================================
        
        // ✅ NEW: Use the same logic as your AttendanceController
        $instructorId = $this->getInstructorId(auth()->user());
        // ============================================================

        return Excel::download(
            new StudentAttendanceExport($date, $courseId, $instructorId),
            'student_attendance.xlsx'
        );
    }

    // Export instructor logs
    public function downloadInstructors(Request $request)
    {
        $date = $request->input('date');

        // FIX: same course fix
        $courseId = $request->input('course_id') ?: $request->input('selected_course');

        // ============================================================
        // 🚨 FIXED: SAME ISSUE HERE FOR INSTRUCTOR EXPORTS
        // ============================================================
        // OLD: ❌ $instructorId = Auth::user()->instructor->id ?? null;
        // ============================================================
        
        // ✅ NEW: Use the same logic as your AttendanceController
        $instructorId = $this->getInstructorId(auth()->user());
        // ============================================================

        return Excel::download(
            new InstructorAttendanceExport($date, $courseId, $instructorId),
            'instructor_attendance.xlsx'
        );
    }

    // ================================================================
    // ✅ ADDED: COPY OF getInstructorId() FROM AttendanceController
    // This is the SAME method you already have in AttendanceController
    // ================================================================
    /**
     * AUTOMATIC LINKING: Get instructor ID with auto-linking
     * This matches exactly what your AttendanceController uses
     */
    private function getInstructorId($user)
    {
        // Method 1: Try direct relationship first
        if ($user->instructor) {
            return $user->instructor->id;
        }

        // Method 2: Try to find instructor by user_id
        $instructor = Instructor::where('user_id', $user->id)->first();
        if ($instructor) {
            return $instructor->id;
        }

        // Method 3: Try to find instructor by employee_id (most reliable)
        if ($user->employee_id) {
            $instructor = Instructor::where('employee_id', $user->employee_id)->first();
            if ($instructor) {
                // Auto-link for future use
                $instructor->user_id = $user->id;
                $instructor->save();
                return $instructor->id;
            }
        }

        // Method 4: Try to find by name matching
        $instructor = Instructor::where('first_name', 'LIKE', '%' . $user->name . '%')
                        ->orWhere('last_name', 'LIKE', '%' . $user->name . '%')
                        ->first();
        if ($instructor && !$instructor->user_id) {
            // Auto-link for future use
            $instructor->user_id = $user->id;
            $instructor->save();
            return $instructor->id;
        }

        return null;
    }
    // ================================================================
}