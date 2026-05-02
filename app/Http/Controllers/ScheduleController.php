<?php

namespace App\Http\Controllers;

use App\Models\Schedule;
use App\Models\Course;
use App\Models\Instructor;
use App\Models\Program;
use Illuminate\Http\Request;

class ScheduleController extends Controller
{
    // Conflict checker across all instructors
    protected function hasConflict($day, $start, $end, $excludeScheduleId = null)
    {
        $query = Schedule::whereHas('sessions', function ($q) use ($day, $start, $end) {
            $q->where('day', $day)
              ->where(function ($q2) use ($start, $end) {
                $q2->where(function($q3) use ($start, $end) {
                    $q3->whereRaw('? < end_time AND ? > start_time', [$start, $end]);
                });
              });
        });

        if ($excludeScheduleId) {
            $query->where('id', '!=', $excludeScheduleId);
        }

        return $query->exists();
    }

    // Room conflict checker for the same instructor
    protected function hasRoomConflictForInstructor($instructorId, $day, $start, $end, $room, $excludeScheduleId = null)
    {
        $query = Schedule::whereHas('instructors', fn($q) => $q->where('instructors.id', $instructorId))
            ->whereHas('sessions', function ($q) use ($day, $start, $end, $room) {
                $q->where('day', $day)
                  ->where('room', $room)
                  ->where(function ($q2) use ($start, $end) {
                      $q2->whereBetween('start_time', [$start, $end])
                         ->orWhereBetween('end_time', [$start, $end])
                         ->orWhereRaw('? BETWEEN start_time AND end_time', [$start])
                         ->orWhereRaw('? BETWEEN start_time AND end_time', [$end]);
                  });
            });

        if ($excludeScheduleId) {
            $query->where('id', '!=', $excludeScheduleId);
        }

        return $query->exists();
    }

    public function index()
    {
        $user = auth()->user();

        if ($user->role === 'instructor') {
            $instructor = Instructor::where('user_id', $user->id)->first();
            $schedules = Schedule::with(['course.blocks', 'program', 'instructors.user', 'sessions'])
                ->whereHas('instructors', fn($q) => $q->where('instructors.id', $instructor->id))
                ->get();
        } else {
            $schedules = Schedule::with(['course.blocks', 'program', 'instructors.user', 'sessions'])->get();
        }

        return view('schedules.index', compact('schedules'));
    }

    public function assignInstructorsPage()
    {
        $courses = Course::with('blocks')->get();
        $programs = Program::all();
        $instructors = Instructor::with(['user', 'program', 'courses'])->get();

        return view('schedules.assignInstructors', compact('courses', 'programs', 'instructors'));
    }

        public function usedCourses()
    {
        $used = Schedule::pluck('course_id')->toArray();
        return response()->json($used);
    }

    public function store(Request $request)
    {
        $request->validate([
            'program_id' => 'required|exists:programs,id',
            'instructor_id' => 'required|exists:instructors,id',
            'sessions' => 'required|array|min:1',
            'sessions.*.course_id' => 'required|exists:courses,id',
            'sessions.*.room' => 'required|string|max:255',
            'sessions.*.day' => 'required|string',
            'sessions.*.start_time' => 'required',
            'sessions.*.end_time' => 'required',
        ]);

        // Group sessions by course_id to calculate total hours per course
        $courseHours = [];
        $courseIds = [];
        
        foreach ($request->sessions as $sessionData) {
            $courseId = $sessionData['course_id'];
            $courseIds[] = $courseId;
            
            // Calculate session duration
            $start = strtotime($sessionData['start_time']);
            $end   = strtotime($sessionData['end_time']);
            $hours = ($end - $start) / 3600;
            
            if (!isset($courseHours[$courseId])) {
                $courseHours[$courseId] = 0;
            }
            $courseHours[$courseId] += $hours;
        }
        
        // Validate each course's total hours against time_limit from CourseController
        foreach ($courseHours as $courseId => $totalHours) {
            $course = Course::find($courseId);
            
            if (!$course) {
                return back()->withErrors([
                    "Course not found."
                ])->withInput();
            }
            
            // Get total hours already scheduled for this course
            $scheduledHours = Schedule::where('course_id', $courseId)
                ->with('sessions')
                ->get()
                ->sum(function($schedule) {
                    return $schedule->sessions->sum(function($session) {
                        $start = strtotime($session->start_time);
                        $end   = strtotime($session->end_time);
                        return ($end - $start) / 3600;
                    });
                });
            
            // Add new hours to already scheduled hours
            $newTotalHours = $scheduledHours + $totalHours;
            
            if ($newTotalHours > $course->time_limit) {
                return back()->withErrors([
                    "Course '{$course->course_code}' exceeds total allowed hours ({$course->time_limit} hours). Already scheduled: {$scheduledHours} hours, trying to add: {$totalHours} hours."
                ])->withInput();
            }
        }

        // Check for duplicate course assignment to ANOTHER instructor
        foreach ($request->sessions as $sessionData) {
            $courseId = $sessionData['course_id'];
            $course = Course::find($courseId);
            
            // Check if this course is already assigned to ANY instructor
            $existingAssignment = Schedule::where('course_id', $courseId)->first();
            
            if ($existingAssignment) {
                // Check if it's assigned to a different instructor
                $isAssignedToDifferentInstructor = !$existingAssignment->instructors()
                    ->where('instructors.id', $request->instructor_id)
                    ->exists();
                    
                if ($isAssignedToDifferentInstructor) {
                    return back()->withErrors([
                        "Course '{$course->course_code}' is already assigned to another instructor."
                    ])->withInput();
                }
            }
        }

        foreach ($request->sessions as $sessionData) {

            // 🔒 3-HOUR LIMIT PER SESSION
            $start = strtotime($sessionData['start_time']);
            $end   = strtotime($sessionData['end_time']);
            $hours = ($end - $start) / 3600;

            if ($hours > 3) {
                return back()->withErrors([
                    'A single session cannot exceed 3 hours.'
                ])->withInput();
            }

            // Cross-instructor conflict
            if ($this->hasConflict($sessionData['day'], $sessionData['start_time'], $sessionData['end_time'])) {
                return redirect()->back()->withErrors([
                    'Conflict detected: The time ' . $sessionData['start_time'] . '-' . $sessionData['end_time'] . ' on ' . $sessionData['day'] . ' overlaps an existing schedule for another instructor.'
                ])->withInput();
            }

            // Same instructor room conflict
            if ($this->hasRoomConflictForInstructor(
                $request->instructor_id,
                $sessionData['day'],
                $sessionData['start_time'],
                $sessionData['end_time'],
                $sessionData['room']
            )) {
                return back()->withErrors([
                    'Room conflict: That room is used on ' . $sessionData['day'] . ' from ' . $sessionData['start_time'] . ' to ' . $sessionData['end_time'] . '. Please enter another time.'
                ])->withInput();
            }
        }

        // Create schedules for each session
        foreach ($request->sessions as $sessionData) {
            $courseId = $sessionData['course_id'];
            
            // Check if a schedule already exists for this course with this instructor
            $existingSchedule = Schedule::where('course_id', $courseId)
                ->whereHas('instructors', fn($q) => $q->where('instructors.id', $request->instructor_id))
                ->first();
            
            if ($existingSchedule) {
                // Add session to existing schedule
                $schedule = $existingSchedule;
            } else {
                // Create new schedule
                $schedule = Schedule::create([
                    'program_id' => $request->program_id,
                    'course_id'  => $courseId,
                    'room'       => $sessionData['room'],
                ]);
                
                $schedule->instructors()->syncWithoutDetaching([$request->instructor_id]);
            }

            $course = Course::with('blocks')->find($courseId);
            $block = $course->blocks->first()?->block ?? 'N/A';

            $schedule->sessions()->create([
                'course_id'  => $course->id,
                'day'        => $sessionData['day'],
                'start_time' => $sessionData['start_time'],
                'end_time'   => $sessionData['end_time'],
                'room'       => $sessionData['room'],
                'block'      => $block,
            ]);
        }

        return redirect()->route('schedules.assign.page')->with('success', 'Schedule created successfully.');
    }

    public function edit($id)
    {
        $schedule = Schedule::with(['course', 'program', 'instructors.user', 'sessions'])->findOrFail($id);
        $programs = Program::all();
        $assignedInstructor = $schedule->instructors->first();
        $courses = Course::with('blocks')->get();

        // Check if the course is already scheduled to another instructor
        $courseAlreadyScheduled = Schedule::where('course_id', $schedule->course_id)
            ->where('id', '!=', $id)
            ->whereHas('instructors', function($q) use ($assignedInstructor) {
                if ($assignedInstructor) {
                    $q->where('instructors.id', '!=', $assignedInstructor->id);
                }
            })
            ->exists();

        return view('schedules.edit', compact('schedule', 'programs', 'assignedInstructor', 'courses', 'courseAlreadyScheduled'));
    }

public function update(Request $request, $id)
{
    $schedule = Schedule::with('sessions')->findOrFail($id);
    $currentInstructor = $schedule->instructors->first();

    $request->validate([
        'program_id' => 'required|exists:programs,id',
        'instructor_id' => 'required|exists:instructors,id',
        'sessions' => 'required|array|min:1',
        'sessions.*.course_id' => 'required|exists:courses,id',
        'sessions.*.room' => 'required|string|max:255',
        'sessions.*.day' => 'required|string',
        'sessions.*.start_time' => 'required',
        'sessions.*.end_time' => 'required',
    ]);

    // Group sessions by course_id to calculate total hours per course
    $courseHours = [];
    $courseIds = [];
    
    foreach ($request->sessions as $sessionData) {
        $courseId = $sessionData['course_id'];
        $courseIds[] = $courseId;
        
        // Calculate session duration
        $start = strtotime($sessionData['start_time']);
        $end   = strtotime($sessionData['end_time']);
        $hours = ($end - $start) / 3600;
        
        if (!isset($courseHours[$courseId])) {
            $courseHours[$courseId] = 0;
        }
        $courseHours[$courseId] += $hours;
    }
    
    // Validate each course's total hours against time_limit from CourseController
    foreach ($courseHours as $courseId => $totalHours) {
        $course = Course::find($courseId);
        
        if (!$course) {
            return back()->withErrors([
                "Course not found."
            ])->withInput();
        }
        
        // Get total hours already scheduled for this course by THIS INSTRUCTOR
        $scheduledHours = Schedule::where('course_id', $courseId)
            ->whereHas('instructors', fn($q) => $q->where('instructors.id', $request->instructor_id))
            ->with('sessions')
            ->get()
            ->sum(function($schedule) use ($id) {
                // Exclude current schedule if it's being updated
                if ($schedule->id == $id) {
                    return 0;
                }
                return $schedule->sessions->sum(function($session) {
                    $start = strtotime($session->start_time);
                    $end   = strtotime($session->end_time);
                    return ($end - $start) / 3600;
                });
            });
        
        // Add new hours to already scheduled hours
        $newTotalHours = $scheduledHours + $totalHours;
        
        if ($newTotalHours > $course->time_limit) {
            return back()->withErrors([
                "Course '{$course->course_code}' exceeds total allowed hours ({$course->time_limit} hours). Already scheduled: {$scheduledHours} hours, trying to add: {$totalHours} hours."
            ])->withInput();
        }
    }

    // Check for course-instructor uniqueness ONLY if changing instructor
    if ($currentInstructor && $request->instructor_id != $currentInstructor->id) {
        foreach ($courseIds as $courseId) {
            $course = Course::find($courseId);
            
            // Check if this course is already assigned to ANOTHER instructor (not the current one)
            $existingAssignment = Schedule::where('course_id', $courseId)
                ->where('id', '!=', $id)
                ->whereHas('instructors', function($q) use ($currentInstructor) {
                    $q->where('instructors.id', '!=', $currentInstructor->id);
                })
                ->first();
            
            if ($existingAssignment) {
                return back()->withErrors([
                    "Course '{$course->course_code}' is already assigned to another instructor."
                ])->withInput();
            }
        }
    } else {
        // Same instructor - check if any new courses being added are already assigned to other instructors
        $currentCourseIds = $schedule->sessions->pluck('course_id')->toArray();
        
        foreach ($request->sessions as $index => $sessionData) {
            $courseId = $sessionData['course_id'];
            
            // If this is a NEW course being added to this schedule
            if (!in_array($courseId, $currentCourseIds)) {
                $course = Course::find($courseId);
                
                // Check if this course is already assigned to ANOTHER instructor
                $courseAlreadyScheduledToOther = Schedule::where('course_id', $courseId)
                    ->where('id', '!=', $id)
                    ->whereHas('instructors', function($q) use ($request) {
                        $q->where('instructors.id', '!=', $request->instructor_id);
                    })
                    ->exists();
                
                if ($courseAlreadyScheduledToOther) {
                    return back()->withErrors([
                        "sessions.$index.course_id" => "Course '{$course->course_code}' is already assigned to another instructor."
                    ])->withInput();
                }
            }
        }
    }

    // Get the current course IDs in this schedule BEFORE updating
    $currentCourseIds = $schedule->sessions->pluck('course_id')->toArray();

    foreach ($request->sessions as $index => $sessionData) {
        $courseId = $sessionData['course_id'];
        
        // 🔒 3-HOUR LIMIT PER SESSION
        $start = strtotime($sessionData['start_time']);
        $end   = strtotime($sessionData['end_time']);
        $hours = ($end - $start) / 3600;

        if ($hours > 3) {
            return back()->withErrors([
                "sessions.$index.course_id" => 'A single session cannot exceed 3 hours.'
            ])->withInput();
        }

        // Cross-instructor conflict (excluding current schedule)
        if ($this->hasConflict($sessionData['day'], $sessionData['start_time'], $sessionData['end_time'], $schedule->id)) {
            return back()->withErrors([
                "sessions.$index.course_id" => 'Conflict detected: The time ' . $sessionData['start_time'] . '-' . $sessionData['end_time'] . ' on ' . $sessionData['day'] . ' overlaps an existing schedule for another instructor.'
            ])->withInput();
        }

        // Same instructor room conflict (excluding current schedule)
        if ($this->hasRoomConflictForInstructor(
            $request->instructor_id,
            $sessionData['day'],
            $sessionData['start_time'],
            $sessionData['end_time'],
            $sessionData['room'],
            $schedule->id
        )) {
            return back()->withErrors([
                "sessions.$index.course_id" => 'Room conflict: That room is used on ' . $sessionData['day'] . ' from ' . $sessionData['start_time'] . ' to ' . $sessionData['end_time'] . '. Please enter another time.'
            ])->withInput();
        }
    }

    // Update main schedule
    $firstSession = collect($request->sessions)->first();
    $schedule->update([
        'program_id' => $request->program_id,
        'course_id'  => $firstSession['course_id'],
        'room'       => $firstSession['room'],
    ]);

    $schedule->instructors()->sync([$request->instructor_id]);

    // Update sessions
    $submittedSessionIds = collect($request->sessions)->pluck('id')->filter()->all();
    $schedule->sessions()->whereNotIn('id', $submittedSessionIds)->delete();

    foreach ($request->sessions as $sessionData) {
        $course = Course::with('blocks')->find($sessionData['course_id']);
        $block = $course->blocks->first()?->block ?? 'N/A';

        if (!empty($sessionData['id'])) {
            $existing = $schedule->sessions()->find($sessionData['id']);
            if ($existing) {
                $existing->update([
                    'course_id'  => $course->id,
                    'day'        => $sessionData['day'],
                    'start_time' => $sessionData['start_time'],
                    'end_time'   => $sessionData['end_time'],
                    'room'       => $sessionData['room'],
                    'block'      => $block,
                ]);
            }
        } else {
            $schedule->sessions()->create([
                'course_id'  => $course->id,
                'day'        => $sessionData['day'],
                'start_time' => $sessionData['start_time'],
                'end_time'   => $sessionData['end_time'],
                'room'       => $sessionData['room'],
                'block'      => $block,
            ]);
        }
    }

    return redirect()->route('schedules.index')->with('success', 'Schedule updated successfully.');
}

    public function getInstructorSchedules($instructorId)
    {
        $schedules = Schedule::with(['sessions', 'course.blocks', 'program'])
            ->whereHas('instructors', fn($q) => $q->where('instructors.id', $instructorId))
            ->get()
            ->map(function ($schedule) {
                $session = $schedule->sessions->first();
                return [
                    'id' => $session->id ?? null,
                    'course_id' => $session->course_id ?? null,
                    'course_code' => $schedule->course->course_code ?? '-',
                    'program_name' => $schedule->program->name ?? '-',
                    'day' => $session->day ?? '-',
                    'start_time' => $session->start_time ?? '-',
                    'end_time' => $session->end_time ?? '-',
                    'room' => $session->room ?? '-',
                    'block' => $session->block ?? '-',
                ];
            });

        return response()->json($schedules);
    }

    public function searchInstructorById($id)
    {
        $instructor = Instructor::find($id);

        if (!$instructor) {
            return response()->json([]);
        }

        $schedules = Schedule::with(['course', 'program', 'sessions'])
            ->whereHas('instructors', fn($q) => $q->where('instructors.id', $instructor->id))
            ->get()
            ->map(function ($schedule) {
                $session = $schedule->sessions->first();
                return [
                    'course_code' => $schedule->course->course_code ?? '-',
                    'program_name' => $schedule->program->name ?? '-',
                    'day' => $session->day ?? '-',
                    'start_time' => $session->start_time ?? '-',
                    'end_time' => $session->end_time ?? '-',
                    'room' => $session->room ?? '-',
                ];
            });

        return response()->json($schedules);
    }
    

    public function searchSuggestions(Request $request)
    {
        $query = $request->input('query');

        $instructors = Instructor::where('first_name', 'like', "%{$query}%")
            ->orWhere('last_name', 'like', "%{$query}%")
            ->orWhere('employee_id', 'like', "%{$query}%")
            ->limit(10)
            ->get(['id', 'first_name', 'last_name', 'employee_id']);

        return response()->json($instructors);
    }

    public function destroy($id)
    {
        $schedule = Schedule::with('sessions', 'instructors')->findOrFail($id);

        $schedule->sessions()->delete();
        $schedule->instructors()->detach();
        $schedule->delete();

        return redirect()->route('schedules.index')->with('success', 'Schedule deleted successfully.');
    }
}