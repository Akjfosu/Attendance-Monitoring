<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Instructor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;

class AdminRegistrationController extends Controller
{
    public function showRegistrationForm()
    {
        $employees = Instructor::select(
            'employee_id',
            DB::raw("CONCAT(first_name, ' ', last_name) as full_name")
        )->get();

        return view('admin.registration', compact('employees'));
    }

    public function register(Request $request)
    {
        $validated = $request->validate([
            'role' => 'required|string|in:super_admin,admin,instructor',
            'password' => 'required|confirmed|min:6',
            'rfid_uid' => 'nullable|string|max:255',
        ]);

        if (in_array($request->role, ['admin', 'super_admin'])) {
            $request->validate(['name' => 'required|string|max:255']);

            User::create([
                'name' => $request->name,
                'role' => $request->role,
                'password' => Hash::make($request->password),
                'rfid_uid' => $request->rfid_uid ?? null,
            ]);
        }

        if ($request->role === 'instructor') {
            $request->validate(['employee_id' => 'required|exists:instructors,employee_id']);
            $instructor = Instructor::where('employee_id', $request->employee_id)->first();
            $name = trim(($instructor->first_name ?? '') . ' ' . ($instructor->last_name ?? ''));

            // ========== FIX #1: Store the created user in a variable ==========
            $user = User::create([
                'name' => $name,
                'role' => 'instructor',
                'password' => Hash::make($request->password),
                'rfid_uid' => $request->rfid_uid ?? null,
                'employee_id' => $instructor->employee_id,
            ]);
            
            // ========== FIX #2: Link instructor to user ==========
            $instructor->user_id = $user->id;
            $instructor->save();
            // ======================================================
        }

        return redirect()->back()->with('success', 'Registration successful!');
    }

    public function edit($id)
    {
        $user = User::findOrFail($id);
        $employees = Instructor::select(
            'employee_id',
            DB::raw("CONCAT(first_name, ' ', last_name) as full_name")
        )->get();

        return view('admin.edit', compact('user', 'employees'));
    }

    public function update(Request $request, $id)
    {
        $user = User::findOrFail($id);

        $request->validate([
            'role' => 'required|string|in:super_admin,admin,instructor',
            'rfid_uid' => 'nullable|string|max:255',
            'password' => 'nullable|confirmed|min:6',
        ]);

        $user->role = $request->role;

        if (in_array($request->role, ['admin', 'super_admin'])) {
            $request->validate(['name' => 'required|string|max:255']);
            $user->name = $request->name; // only update if explicitly changed
        }

        if ($request->role === 'instructor') {
            $request->validate(['employee_id' => 'required|exists:instructors,employee_id']);
            $instructor = Instructor::where('employee_id', $request->employee_id)->first();
            $user->employee_id = $instructor->employee_id;
            $user->name = trim(($instructor->first_name ?? '') . ' ' . ($instructor->last_name ?? ''));
            
            // ========== FIX #3: Link instructor to user (in update method) ==========
            $instructor->user_id = $user->id;
            $instructor->save();
            // =========================================================================
        }

        if ($request->filled('password')) {
            $user->password = Hash::make($request->password);
        }

        // Only update RFID if provided
        if (!is_null($request->rfid_uid)) {
            $user->rfid_uid = $request->rfid_uid;
        }

        $user->save();

        return redirect()->back()->with('success', 'Account updated successfully!');
    }
}