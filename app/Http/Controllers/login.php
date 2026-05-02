<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Instructor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Session;

class Login extends Controller
{
    // Show login page
    public function login()
    {
        if (Auth::check()) {
            $user = Auth::user();
            if ($user->role === 'super_admin' || $user->role === 'admin') {
                return redirect()->route('admin.dashboard');
            } elseif ($user->role === 'instructor') {
                return redirect()->route('instructor.dashboard');
            }
        }

        return view('login');
    }

    // Handle login
    public function loginPost(Request $request)
    {
        $request->validate([
            'name' => 'required|string',
            'password' => ['required', 'min:8', 'regex:/[0-9]/', 'regex:/[@$!%*#?&]/']
        ]);

        $user = User::where('name', $request->name)->first();

        if ($user && Hash::check($request->password, $user->password)) {
            Auth::login($user);

            if ($user->role === 'super_admin' || $user->role === 'admin') {
                return redirect()->route('admin.dashboard');
            } elseif ($user->role === 'instructor') {
                return redirect()->route('instructor.dashboard');
            }
        }

        return redirect()->route('login')->with('error', 'Login details are not valid');
    }

    // Show registration page
    public function registration()
    {
        $instructors = \App\Models\Instructor::whereDoesntHave('user')->get(); // only unregistered instructors
        return view('admin.registration', compact('instructors'));
    }

    // Handle registration
    public function registrationPost(Request $request)
    {
        $request->validate([
            'instructor_id' => 'required|exists:instructors,id',
            'password' => ['required', 'min:8', 'regex:/[0-9]/', 'regex:/[@$!%*#?&]/'],
            'password_confirmation' => 'required|same:password',
            'rfid_uid' => 'nullable|string|unique:users,rfid_uid', // check uniqueness in users table
        ]);

        $instructor = Instructor::findOrFail($request->instructor_id);

        // Create user with RFID stored here
        $user = User::create([
            'name' => $instructor->name,
            'password' => Hash::make($request->password),
            'role' => 'instructor',
            'program_id' => $instructor->program_id,
            'rfid_uid' => $request->rfid_uid, // ✅ store here
        ]);

        // Link instructor to the user
        $instructor->update([
            'user_id' => $user->id,
        ]);

        return redirect()->route('login')->with('success', 'Instructor registered successfully.');
    }

    // Logout
    public function logout()
    {
        Session::flush();
        Auth::logout();
        return redirect()->route('login');
    }
}
