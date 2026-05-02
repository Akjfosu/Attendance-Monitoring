<?php

namespace App\Http\Controllers;

use App\Models\Instructor;
use App\Models\Student;
use App\Models\Schedule;
use App\Models\RfidLog;
use App\Models\User;
use App\Exports\AttendanceExport;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Http\Request;
use Carbon\Carbon;

class RFIDController extends Controller
{
    public function index()
    {
        $now = Carbon::now('Asia/Manila');
        $time = $now->format('H:i:s');
        $day = strtolower($now->format('l'));
        $today = $now->toDateString();
        $graceMinutes = 5;

        // AUTO TIME-OUT PAST LOGS
        $pastLogs = RfidLog::whereNull('time_out')
            ->whereDate('time_in', $today)
            ->get();

        foreach ($pastLogs as $log) {
            if (!$log->schedule) {
                continue;
            }
            
            $session = $log->schedule->sessions->first();
            if (!$session) continue;

            $sessionEnd = Carbon::parse($today . ' ' . $session->end_time);
            $graceEnd = $sessionEnd->copy()->addMinutes($graceMinutes);

            if ($now->greaterThan($graceEnd)) {
                $log->update(['time_out' => $graceEnd]);
            }
        }

        // Force auto timeout for expired schedules
        $expiredSchedules = Schedule::whereHas('sessions', function ($q) use ($day, $time) {
                $q->whereRaw('LOWER(day) = ?', [$day])
                  ->where('end_time', '<', $time);
            })
            ->with('sessions')
            ->get();

        foreach ($expiredSchedules as $expired) {
            $session = $expired->sessions->first();
            if (!$session) continue;
            $sessionEnd = Carbon::parse($today . ' ' . $session->end_time);

            $openLogs = RfidLog::where('schedule_id', $expired->id)
                ->whereNull('time_out')
                ->whereNotNull('student_id')
                ->whereDate('time_in', $today)
                ->get();

            foreach ($openLogs as $log) {
                $log->update(['time_out' => $sessionEnd]);
            }
        }

        // Fetch active schedules
        $currentSchedules = Schedule::whereHas('sessions', function ($q) use ($day, $time, $graceMinutes) {
                $q->whereRaw('LOWER(day) = ?', [$day])
                  ->where('start_time', '<=', $time)
                  ->whereRaw("ADDTIME(end_time, '00:{$graceMinutes}:00') >= ?", [$time]);
            })
            ->with([
                'sessions' => function ($q) use ($day, $time, $graceMinutes) {
                    $q->whereRaw('LOWER(day) = ?', [$day])
                      ->where('start_time', '<=', $time)
                      ->whereRaw("ADDTIME(end_time, '00:{$graceMinutes}:00') >= ?", [$time])
                      ->with('course');
                },
                'instructors.user',
                'program'
            ])
            ->get();

        $currentSchedule = $currentSchedules->first();

        $recentLogs = RfidLog::with(['student', 'instructor', 'schedule.sessions.course'])
            ->whereDate('time_in', $today)
            ->orderBy('updated_at', 'desc')
            ->take(50)
            ->get();

        return view('rfid', [
            'currentSchedules' => $currentSchedules,
            'currentSchedule' => $currentSchedule,
            'recentLogs' => $recentLogs,
        ]);
    }

    public function exportAttendance(Request $request)
    {
        $date = $request->input('date') ?? now()->toDateString();
        return Excel::download(new AttendanceExport($date), 'attendance.xlsx');
    }

    public function store(Request $request)
    {
        $rfid = $request->input('rfid');
        $now = Carbon::now('Asia/Manila');
        $time = $now->format('H:i:s');
        $day = strtolower($now->format('l'));
        $today = $now->toDateString();
        $graceMinutes = 5;

        // ========== FIXED ADMIN/SUPER ADMIN SECTION ==========
        $user = User::where('rfid_uid', $rfid)->first();
        if ($user && in_array(strtolower($user->role), ['admin', 'super_admin', 'super admin'])) {
            $role = ucfirst(str_replace('_', ' ', $user->role));
            
            // ✅ FIXED: Better display name logic for different admin types
            if (strtolower($user->role) === 'super_admin' || strtolower($user->role) === 'super admin') {
                $displayName = 'Super Admin';
            } else {
                $displayName = 'Admin';
            }

            // ✅ FIXED: Find the instructor record we created for admin
// ✅ FIXED: Find OR CREATE instructor record for admin
$adminInstructor = Instructor::where('rfid_uid', $rfid)->first();

if (!$adminInstructor) {
    // Auto-create instructor record if doesn't exist
    $adminInstructor = Instructor::create([
        'employee_id' => 'ADMIN_' . $user->id,
        'created_by' => 1, // or $user->id
        'first_name' => 'Admin',
        'last_name' => 'User', 
        'rfid_uid' => $rfid,
        'created_at' => now(),
        'updated_at' => now()
    ]);
}

            // ✅ FIXED: Look for admin logs USING THE INSTRUCTOR_ID
            $log = RfidLog::where('uid', $rfid)
                ->where('instructor_id', $adminInstructor->id)
                ->whereDate('time_in', $today)
                ->whereNull('time_out')
                ->first();

            $statusAction = $log ? 'Timed Out' : 'Timed In';
            $statusClass = $log ? 'status-timeout' : 'status-success';

            // ✅ FIXED: Include instructor_id when creating new logs
            if ($log) {
                $log->update(['time_out' => $now]);
            } else {
                RfidLog::create([
                    'uid' => $rfid,
                    'instructor_id' => $adminInstructor->id,
                    'time_in' => $now
                ]);
            }

            $this->sendAsyncTrigger(['id' => $adminInstructor->id]);

            return back()->with('success', "✅ {$displayName} {$statusAction}")
                ->with([
                    'current_scan' => true,
                    'current_scan_type' => 'admin',
                    'current_scan_id' => $adminInstructor->id,
                    'current_scan_name' => $displayName,
                    'current_scan_student_id' => null,
                    'current_scan_course' => null,
                    'current_scan_photo' => null,
                    'current_scan_action' => $statusAction,
                    'current_scan_time' => $now->format('h:i A'),
                    'current_scan_status_class' => $statusClass,
                    'current_scan_status_text' => $statusAction
                ]);
        }
        // ========== END OF FIX ==========

        // INSTRUCTOR / STUDENT
        $instructor = Instructor::where('rfid_uid', $rfid)->first();
        $student = Student::where('rfid_uid', $rfid)->first();

        if ($instructor) {
            $person = $instructor;
            $isInstructor = true;
            $idField = 'instructor_id';
            $name = "{$instructor->last_name}, {$instructor->first_name}" . ($instructor->middle_initial ? ' ' . strtoupper($instructor->middle_initial) . '.' : '');
        } elseif ($student) {
            $person = $student;
            $isInstructor = false;
            $idField = 'student_id';
            $name = "{$student->last_name}, {$student->first_name}" . ($student->middle_initial ? ' ' . strtoupper($student->middle_initial) . '.' : '');
        } else {
            return back()->with('error', '❌ Unknown RFID');
        }

        // ✅ NEW: CHECK IF THIS IS AN ADMIN INSTRUCTOR (BY PASS SCHEDULE VALIDATION)
        $user = $person->user ?? null;
        $isAdminInstructor = $user && in_array(strtolower($user->role), ['admin', 'super_admin', 'super admin']);
        
        // ✅ FIXED: ADMIN INSTRUCTORS BYPASS SCHEDULE VALIDATION
        if (!$isAdminInstructor) {
            // ACTIVE SCHEDULE VALIDATION (only for non-admin instructors and students)
            $schedules = Schedule::whereHas('sessions', function ($q) use ($person, $isInstructor, $day, $time, $graceMinutes) {
                $q->whereRaw('LOWER(day) = ?', [$day])
                  ->where('start_time', '<=', $time)
                  ->whereRaw("ADDTIME(end_time, '00:{$graceMinutes}:00') >= ?", [$time]);
            })
            ->when($isInstructor, fn($q) => $q->whereHas('instructors', fn($x) => $x->where('instructor_id', $person->id)))
            ->when(!$isInstructor, fn($q) => $q->whereHas('sessions', fn($x) => $x->whereIn('course_id', $person->courses->pluck('id')->toArray())))
            ->with(['sessions.course', 'instructors.user'])
            ->get();

            if ($schedules->isEmpty()) {
                return back()->with('error', "⛔ No active schedule for " . ($isInstructor ? 'Instructor' : 'Student') . " {$name}")
                    ->with([
                        'current_scan' => true,
                        'current_scan_type' => $isInstructor ? 'instructor' : 'student',
                        'current_scan_id' => $person->id,
                        'current_scan_name' => $name,
                        'current_scan_student_id' => $isInstructor ? null : $person->student_id,
                        'current_scan_course' => null,
                        'current_scan_photo' => $person->photo,
                        'current_scan_action' => 'No Active Schedule',
                        'current_scan_time' => $now->format('h:i A'),
                        'current_scan_status_class' => 'status-error',
                        'current_scan_status_text' => 'No Active Schedule'
                    ]);
            }
        } else {
            // ✅ FIXED: FOR ADMIN INSTRUCTORS, ALLOW SCANNING WITHOUT SPECIFIC SCHEDULE
            $schedules = Schedule::whereHas('sessions', function ($q) use ($day, $time, $graceMinutes) {
                $q->whereRaw('LOWER(day) = ?', [$day])
                  ->where('start_time', '<=', $time)
                  ->whereRaw("ADDTIME(end_time, '00:{$graceMinutes}:00') >= ?", [$time]);
            })
            ->with(['sessions.course', 'instructors.user'])
            ->get();

            // If no schedules found at all, create a dummy collection to allow scanning
            if ($schedules->isEmpty()) {
                $schedules = collect([(object)['id' => null]]);
            }
        }

        // PROCESS SCAN
        foreach ($schedules as $schedule) {
            $session = $schedule->sessions->first() ?? null;
            $courseName = $session?->course->course_name ?? ($isAdminInstructor ? 'Administrative Access' : 'N/A');

            // ✅ FIXED: SKIP INSTRUCTOR VALIDATION FOR ADMIN INSTRUCTORS
            if (!$isInstructor && !$isAdminInstructor) {
                $instructorNotIn = [];

                foreach ($schedules as $schedule) {
                    $assignedInstructorIds = $schedule->instructors->pluck('id')->toArray();

                    foreach ($schedule->sessions as $session) {
                        $courseName = $session->course->course_name ?? 'N/A';

                        $hasAssignedInstructorIn = RfidLog::where('schedule_id', $schedule->id)
                            ->whereIn('instructor_id', $assignedInstructorIds)
                            ->whereDate('time_in', $today)
                            ->exists();

                        if (!$hasAssignedInstructorIn) {
                            $instructorNotIn[] = $courseName;
                        }
                    }
                }

                if (!empty($instructorNotIn)) {
                    $courseList = implode(', ', $instructorNotIn);
                    return back()->with('error', "⛔ Cannot time in yet. Instructor hasn't scanned for: {$courseList}.")
                        ->with([
                            'current_scan' => true,
                            'current_scan_type' => 'student',
                            'current_scan_id' => $person->id,
                            'current_scan_name' => $name,
                            'current_scan_student_id' => $person->student_id,
                            'current_scan_course' => $courseList,
                            'current_scan_photo' => $person->photo,
                            'current_scan_action' => 'Instructor not yet scanned',
                            'current_scan_time' => $now->format('h:i A'),
                            'current_scan_status_class' => 'status-error',
                            'current_scan_status_text' => 'Instructor not yet scanned'
                        ]);
                }
            }

            $latestLog = RfidLog::where($idField, $person->id)
                ->when($schedule && $schedule->id, fn($q) => $q->where('schedule_id', $schedule->id))
                ->whereDate('time_in', $today)
                ->latest('id')
                ->first();

            // ✅ FIXED: HANDLE SCHEDULE-LESS LOGS FOR ADMIN INSTRUCTORS
            $sessionEnd = $session ? Carbon::parse($today . ' ' . $session->end_time) : $now->copy()->addHours(2);
            $graceEnd = $sessionEnd->copy()->addMinutes($graceMinutes);

            $nextSchedule = $schedule && $schedule->id ? Schedule::whereHas('sessions', function($q) use ($day, $time, $person, $isInstructor) {
                $q->whereRaw('LOWER(day) = ?', [$day])
                  ->where('start_time', '>', $time);
            })
            ->when($isInstructor, fn($q) => $q->whereHas('instructors', fn($x) => $x->where('instructor_id', $person->id)))
            ->when(!$isInstructor, fn($q) => $q->whereHas('sessions', fn($x) => $x->whereIn('course_id', $person->courses->pluck('id')->toArray())))
            ->with('sessions')
            ->get()
            ->sortBy(fn($s) => $s->sessions->min('start_time'))
            ->first() : null;

            $effectiveTimeout = $nextSchedule ? $now : ($now->lessThanOrEqualTo($graceEnd) ? $now : $graceEnd);

            if (!$latestLog || $latestLog->time_out) {
                // Time in
                RfidLog::create([
                    'uid' => $rfid,
                    $idField => $person->id,
                    'schedule_id' => $schedule->id ?? null,
                    'time_in' => $now,
                ]);
                $statusAction = $now->lessThanOrEqualTo($graceEnd)
                    ? 'Has gone inside'
                    : 'Has gone inside (past schedule, within grace)';
                $statusClass = 'status-success';
            } else {
                // Time out
                $latestLog->update(['time_out' => $effectiveTimeout]);
                $statusAction = $effectiveTimeout == $now ? 'Has gone outside' : 'Has gone outside (auto timeout)';
                $statusClass = $effectiveTimeout == $now ? 'status-success' : 'status-timeout';
            }

            $this->sendAsyncTrigger(['id' => $person->id]);

            // ✅ FIXED: BETTER SUCCESS MESSAGES FOR ADMIN INSTRUCTORS
            $successMessage = $isAdminInstructor 
                ? "✅ Admin {$statusAction}"
                : "✅ " . ($isInstructor ? 'Instructor' : 'Student') . " {$name} {$statusAction} for {$courseName}";

            $displayName = $isAdminInstructor ? 'Admin' : $name;

            return back()->with('success', $successMessage)
                ->with([
                    'current_scan' => true,
                    'current_scan_type' => $isInstructor ? 'instructor' : 'student',
                    'current_scan_id' => $person->id,
                    'current_scan_name' => $displayName,
                    'current_scan_student_id' => $isInstructor ? null : $person->student_id,
                    'current_scan_course' => $courseName,
                    'current_scan_photo' => $person->photo,
                    'current_scan_action' => $statusAction,
                    'current_scan_time' => $now->format('h:i A'),
                    'current_scan_status_class' => $statusClass,
                    'current_scan_status_text' => $statusAction
                ]);
        }

        return back()->with('error', '❌ Unknown RFID');
    }

    private function sendAsyncTrigger(array $data)
    {
        $id = $data['id'] ?? 'unknown';
        $url = "http://192.168.137.35/ul?id={$id}";

        if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
            pclose(popen("start /B curl -s {$url}", "r"));
        } else {
            exec("curl -s {$url} > /dev/null 2>&1 &");
        }
    }
}