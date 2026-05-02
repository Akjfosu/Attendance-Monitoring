<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\RfidLog;
use App\Models\Course;
use App\Models\Instructor;
use App\Models\User;
use App\Exports\AttendanceExport;
use Maatwebsite\Excel\Facades\Excel;
use Carbon\Carbon;

class AttendanceController extends Controller
{
    public function index(Request $request)
    {
        $timeFrom = $request->input('time_from');
        $timeTo = $request->input('time_to');
        $date = $request->input('date');
        $courseId = $request->input('course_id');
        $user = auth()->user();

        // ✅ Role-based data filtering (using role column)
        if ($user->role === 'super_admin' || $user->role === 'admin') {
            // Super Admin & Admin can see ALL data
            $studentLogs = RfidLog::with([
                    'student.program', 
                    'schedule.course', 
                    'schedule.sessions'
                ])
                ->when($date, fn($q) => $q->whereDate('time_in', $date))
                ->when($timeFrom, function($q) use ($timeFrom) {
                    return $q->whereTime('time_in', '>=', $timeFrom);
                })
                ->when($timeTo, function($q) use ($timeTo) {
                    return $q->whereTime('time_in', '<=', $timeTo);
                })
                ->when($courseId, fn($q) => 
                    $q->whereHas('schedule', fn($sq) => $sq->where('course_id', $courseId))
                )
                ->whereNotNull('student_id')
                ->orderByDesc('time_in')
                ->paginate(10, ['*'], 'student_page');

            // ✅ FIXED: Added user relationship for instructors to get admin photos
            $instructorLogs = RfidLog::with([
                    'instructor.user', // ← ADDED THIS LINE
                    'schedule.course', 
                    'schedule.sessions'
                ])
                ->when($date, fn($q) => $q->whereDate('time_in', $date))
                ->when($timeFrom, function($q) use ($timeFrom) {
                    return $q->whereTime('time_in', '>=', $timeFrom);
                })
                ->when($timeTo, function($q) use ($timeTo) {
                    return $q->whereTime('time_in', '<=', $timeTo);
                })
                ->when($courseId, fn($q) => 
                    $q->whereHas('schedule', fn($sq) => $sq->where('course_id', $courseId))
                )
                ->whereNotNull('instructor_id')
                ->orderByDesc('time_in')
                ->paginate(10, ['*'], 'instructor_page');

            $courses = Course::all(); // All courses

        } elseif ($user->role === 'instructor') {
            
            // ✅ AUTOMATIC LINKING: Get instructor ID with auto-linking
            $instructorId = $this->getInstructorId($user);
            
            if (!$instructorId) {
                // If no instructor found, show empty data with clear message
                $studentLogs = collect()->paginate(10);
                $instructorLogs = collect()->paginate(10);
                $courses = collect();
                
                return view('attendance', compact('studentLogs', 'instructorLogs', 'courses'))
                    ->with('error', 'Instructor profile not found. Please contact administrator.');
            }

            // ✅ FIXED: All queries now use the pivot table relationship
            $studentLogs = RfidLog::with([
                    'student.program', 
                    'schedule.course', 
                    'schedule.sessions'
                ])
                ->whereHas('schedule', function($query) use ($instructorId) {
                    $query->whereHas('instructors', function($instructorQuery) use ($instructorId) {
                        $instructorQuery->where('instructors.id', $instructorId);
                    });
                })
                ->when($date, function($query) use ($date) {
                    return $query->whereDate('time_in', $date);
                })
                ->when($timeFrom, function($query) use ($timeFrom) {
                    return $query->whereTime('time_in', '>=', $timeFrom);
                })
                ->when($timeTo, function($query) use ($timeTo) {
                    return $query->whereTime('time_in', '<=', $timeTo);
                })
                ->when($courseId, function($query) use ($courseId, $instructorId) {
                    return $query->whereHas('schedule', function($scheduleQuery) use ($courseId, $instructorId) {
                        $scheduleQuery->where('course_id', $courseId)
                            ->whereHas('instructors', function($instructorQuery) use ($instructorId) {
                                $instructorQuery->where('instructors.id', $instructorId);
                            });
                    });
                })
                ->whereNotNull('student_id')
                ->orderByDesc('time_in')
                ->paginate(10, ['*'], 'student_page');

            // ✅ FIXED: Added user relationship for instructors
            $instructorLogs = RfidLog::with([
                    'instructor.user', // ← ADDED THIS LINE
                    'schedule.course', 
                    'schedule.sessions'
                ])
                ->whereHas('schedule', function($query) use ($instructorId) {
                    $query->whereHas('instructors', function($instructorQuery) use ($instructorId) {
                        $instructorQuery->where('instructors.id', $instructorId);
                    });
                })
                ->when($date, function($query) use ($date) {
                    return $query->whereDate('time_in', $date);
                })
                ->when($timeFrom, function($query) use ($timeFrom) {
                    return $query->whereTime('time_in', '>=', $timeFrom);
                })
                ->when($timeTo, function($query) use ($timeTo) {
                    return $query->whereTime('time_in', '<=', $timeTo);
                })
                ->when($courseId, function($query) use ($courseId, $instructorId) {
                    return $query->whereHas('schedule', function($scheduleQuery) use ($courseId, $instructorId) {
                        $scheduleQuery->where('course_id', $courseId)
                            ->whereHas('instructors', function($instructorQuery) use ($instructorId) {
                                $instructorQuery->where('instructors.id', $instructorId);
                            });
                    });
                })
                ->whereNotNull('instructor_id')
                ->orderByDesc('time_in')
                ->paginate(10, ['*'], 'instructor_page');

            $courses = Course::whereHas('schedules', function($query) use ($instructorId) {
                $query->whereHas('instructors', function($instructorQuery) use ($instructorId) {
                    $instructorQuery->where('instructors.id', $instructorId);
                });
            })->get();

        } else {
            // Fallback for other roles (if any)
            abort(403, 'Unauthorized access.');
        }

        return view('attendance', compact('studentLogs', 'instructorLogs', 'courses'));
    }

    /**
     * AUTOMATIC LINKING: Get instructor ID with auto-linking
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

   public function download(Request $request)
{
    $date = $request->input('date');
    $courseId = $request->input('course_id');
    $user = auth()->user();

    if ($user->role === 'super_admin' || $user->role === 'admin') {
        $instructorId = null;
    } elseif ($user->role === 'instructor') {
        $instructorId = $this->getInstructorId($user);
        if (!$instructorId) {
            abort(403, 'Instructor profile not found.');
        }
    } else {
        abort(403, 'Unauthorized access.');
    }

    return Excel::download(
        new AttendanceExport($date, $courseId, $instructorId),
        'attendance.xlsx'
    );
}
}
