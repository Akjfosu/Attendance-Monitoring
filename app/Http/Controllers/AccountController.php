<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Instructor;
use App\Models\Course;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AccountController extends Controller
{
    public function index()
    {
        $users = User::with(['instructor.courses'])->get();
        return view('superadmin.manage', compact('users'));
    }

    public function edit($id)
    {
        $user = User::with(['instructor.courses'])->findOrFail($id);
        $courses = Course::all();
        $employees = Instructor::select(
            'employee_id',
            \DB::raw("CONCAT(first_name, ' ', last_name) as full_name")
        )->get();

        $instructorCourses = $user->instructor
            ? $user->instructor->courses->pluck('id')->toArray()
            : [];

        return view('superadmin.edit', compact('user', 'courses', 'instructorCourses', 'employees'));
    }

    public function update(Request $request, $id)
    {
        $user = User::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'password' => 'nullable|min:8|regex:/[0-9]/|regex:/[@$!%*#?&]/',
            'role' => 'required|in:super_admin,admin,instructor',
            'course_ids' => 'nullable|array',
            'course_ids.*' => 'exists:courses,id',
            'rfid_uid' => 'nullable|string',
            'employee_id' => 'nullable|exists:instructors,employee_id',
        ]);

        // Update basic user info
        $user->role = $validated['role'];

        if ($user->role !== 'instructor') {
            $user->name = $validated['name'];
        }

        if ($request->filled('password')) {
            $user->password = Hash::make($validated['password']);
        }

        // Only update RFID if changed and not duplicate
        $rfid = $validated['rfid_uid'] ?? null;
        if (!empty($rfid) && $rfid !== $user->rfid_uid) {
            $exists = User::where('rfid_uid', $rfid)
                ->where('id', '!=', $user->id)
                ->exists();

            if ($exists) {
                return redirect()->back()->withErrors(['rfid_uid' => 'This RFID UID is already assigned to another account.']);
            }

            $user->rfid_uid = $rfid;
        }

        $user->save();

        // Handle instructor linking
        $employeeId = $validated['employee_id'] ?? null; // <-- safe access
        if ($user->role === 'instructor' && $employeeId) {
            $instructor = Instructor::where('employee_id', $employeeId)->first();
            if ($instructor) {
                $instructor->user_id = $user->id;

                // Only update instructor RFID if changed and not duplicate
                if (!empty($rfid) && $rfid !== $instructor->rfid_uid) {
                    $instructorRfidExists = Instructor::where('rfid_uid', $rfid)
                        ->where('id', '!=', $instructor->id)
                        ->exists();

                    if ($instructorRfidExists) {
                        return redirect()->back()->withErrors(['rfid_uid' => 'This RFID UID is already assigned to another instructor.']);
                    }

                    $instructor->rfid_uid = $rfid;
                }

                $instructor->save();

                // Sync courses if provided
                if (!empty($validated['course_ids'])) {
                    $instructor->courses()->sync($validated['course_ids']);
                }

                // Update user's name to match instructor's full name
                $user->name = trim($instructor->first_name . ' ' . $instructor->last_name);
                $user->save();
            }
        } else {
            // If role changed from instructor, detach courses and unlink instructor
            if ($user->instructor) {
                $user->instructor->courses()->detach();
                $user->instructor->user_id = null;
                $user->instructor->save();
            }
        }

        return redirect()->route('superadmin.manage')->with('success', 'Account updated successfully.');
    }

    public function search(Request $request)
    {
        $query = trim($request->input('query', ''));
        $role = $request->input('role', '');

        $users = User::with(['instructor.courses'])
            ->when($role, fn($q) => $q->where('role', $role))
            ->when($query, function ($q) use ($query) {
                $q->where('name', 'like', "%{$query}%")
                  ->orWhereHas('instructor.courses', fn($c) => $c->where('courses.course_name', 'like', "%{$query}%"));
            })
            ->get();

        return response()->json(['users' => $users]);
    }

    public function destroy($id)
    {
        $user = User::findOrFail($id);

        if ($user->instructor) {
            $user->instructor->courses()->detach();
        }

        $user->delete();

        return redirect()->route('superadmin.manage')->with('success', 'Account deleted successfully.');
    }
}
