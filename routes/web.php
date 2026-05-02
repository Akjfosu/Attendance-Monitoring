<?php

use App\Http\Controllers\InstructorController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Login;
use App\Http\Controllers\CourseController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\RFIDController;
use App\Http\Controllers\ScheduleController;
use App\Http\Controllers\AttendanceExportController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ProgramController;
use App\Http\Controllers\RfidControllerStudents;
use App\Http\Controllers\AccountController;
use App\Http\Controllers\AdminRegistrationController;
use App\Http\Middleware\VerifyCsrfToken;

// Authentication Routes
Route::get('/login', [Login::class, 'login'])->name('login');
Route::post('/login', [Login::class, 'loginPost'])->name('login.post');
//Route::get('/register', [Login::class, 'registration'])->name('registration');
//Route::post('/register', [Login::class, 'registrationPost'])->name('registration.post');
Route::get('/logout', [Login::class, 'logout'])->name('logout');

Route::get('/admin/registration', [AdminRegistrationController::class, 'showRegistrationForm'])->name('admin.registration');
Route::post('/admin/registration', [AdminRegistrationController::class, 'register'])->name('admin.registration.post');

Route::middleware(['auth', 'role:admin,super_admin'])->group(function () {
    Route::get('/admin/register', [Login::class, 'registration'])->name('admin.registration');
    Route::post('/admin/register', [Login::class, 'registrationPost'])->name('admin.registration.post');
});

Route::middleware(['auth'])->group(function () {
    Route::get('admin/rfid-students-logs', [StudentController::class, 'rfidLogs'])->name('admin.rfid.logs');
});


Route::get('/register', [AdminRegistrationController::class, 'showRegistrationForm'])
    ->name('admin.registration');

Route::post('/register', [AdminRegistrationController::class, 'register'])
    ->name('admin.registration.post');


Route::get('/admin/register', [AdminRegistrationController::class, 'showRegistrationForm'])->name('admin.register');
Route::post('/admin/register', [AdminRegistrationController::class, 'register'])->name('admin.store');

Route::get('/admin/edit/{id}', [AdminRegistrationController::class, 'edit'])->name('admin.edit');
Route::put('/admin/update/{id}', [AdminRegistrationController::class, 'update'])->name('admin.update');



Route::get('/admin/register', [AdminRegistrationController::class, 'showRegistrationForm'])
    ->name('admin.registration');
Route::post('/admin/register', [AdminRegistrationController::class, 'register'])
    ->name('admin.registration.post');

//Route::get('/register', [Login::class, 'registration'])->name('admin.registration');
//Route::post('/register', [Login::class, 'registrationPost'])->name('admin.registration.post');


// Home Page (Authenticated)
Route::middleware(['auth'])->group(function () {
    Route::get('/home', [HomeController::class, 'index'])->name('home');
});

// Dashboard Redirect (Role-Based)
Route::middleware(['auth'])->get('/dashboard', function () {
    if (auth()->user()->role === 'admin' || auth()->user()->role === 'super_admin') {
        return redirect()->route('admin.dashboard');
    } elseif (auth()->user()->role === 'instructor') {
        return redirect()->route('instructor.dashboard');
    }
})->name('dashboard');

// Admin & Super Admin Dashboard
Route::middleware(['auth', 'role:admin,super_admin'])->group(function () {
    Route::get('/admin/dashboard', [DashboardController::class, 'adminDashboard'])->name('admin.dashboard');
    Route::get('/manage-users', function () {
        return view('admin.manage-users');
    })->name('manage-users');
});

Route::get('/schedules/search-instructors', [ScheduleController::class, 'searchSuggestions'])
    ->name('schedules.search.instructors');

Route::get('/schedules/courses-by-instructor/{instructor}', [App\Http\Controllers\ScheduleController::class, 'getCoursesByInstructor'])
    ->name('schedules.coursesByInstructor');


// Account role for super admin only
Route::middleware(['auth', 'role:super_admin'])->group(function () {
    Route::get('/admin/users', [UserController::class, 'index'])->name('users.index');
    Route::get('/admin/users/{id}/edit', [UserController::class, 'edit'])->name('users.edit');
    Route::post('/admin/users/{id}/update', [UserController::class, 'update'])->name('users.update');
    Route::delete('/admin/users/{id}', [UserController::class, 'destroy'])->name('users.destroy');
});

Route::get('/manage-accounts', [AccountController::class, 'index'])->name('superadmin.manage');
Route::post('/manage-accounts/{id}/update', [AccountController::class, 'update'])->name('superadmin.update');
Route::put('manage-accounts/{id}/update', [AccountController::class, 'update'])->name('superadmin.update');

Route::middleware(['auth'])->group(function () {
    Route::middleware(['role:super_admin'])->group(function () {
        Route::get('/manage-accounts', [AccountController::class, 'index'])->name('superadmin.manage');
        Route::get('/manage-accounts/{id}/edit', [AccountController::class, 'edit'])->name('superadmin.edit');
        Route::post('/manage-accounts/{id}/update', [AccountController::class, 'update'])->name('superadmin.update');
        Route::delete('/manage-accounts/{id}', [AccountController::class, 'destroy'])->name('superadmin.delete');
    });
});

Route::prefix('manage-accounts')->name('superadmin.')->group(function () {
    Route::get('/', [AccountController::class, 'index'])->name('manage');
    Route::get('/{id}/edit', [AccountController::class, 'edit'])->name('edit');
    Route::put('/{id}', [AccountController::class, 'update'])->name('update');
    Route::delete('/{id}', [AccountController::class, 'destroy'])->name('delete');
    Route::get('/search', [AccountController::class, 'search'])->name('search');
});

// SUPER ADMIN + ADMIN
Route::middleware(['auth', 'role:super_admin,admin'])->group(function () {
    Route::resource('students', StudentController::class)->except(['show']);
    Route::post('/students/bulk-delete', [StudentController::class, 'bulkDelete'])->name('students.bulk-delete');
});

// Instructor Dashboard
Route::middleware(['auth', 'role:instructor'])->group(function () {
    Route::get('/instructor/dashboard', [DashboardController::class, 'instructorDashboard'])->name('instructor.dashboard');
});

// Instructor home (only instructors)
Route::get('/home', [InstructorController::class, 'index'])
    ->name('home')
    ->middleware(['auth', 'role:instructor']);

Route::get('/instructors/dashboard', function () {
    return view('instructors.dashboard');
})->name('instructors.dashboard')->middleware(['auth', 'role:instructor']);

Route::get('/instructor/rfid', [App\Http\Controllers\RFIDControllerStudents::class, 'index'])->name('instructor.rfid.index');
Route::post('/instructor/rfid', [App\Http\Controllers\RFIDControllerStudents::class, 'store'])->name('instructor.rfid.store');

// Attendance Routes
Route::middleware(['auth'])->group(function () {
    Route::get('/attendance', [AttendanceController::class, 'index'])->name('attendance');
    Route::post('/attendance', [AttendanceController::class, 'store'])->name('attendance.store');
    Route::get('/attendance/download', [AttendanceController::class, 'download'])->name('attendance.download');
    Route::get('/attendance/export/{date}', [AttendanceController::class, 'exportAttendance'])->name('attendance.export');
    Route::get('/attendance/download/students', [AttendanceExportController::class, 'downloadStudents'])->name('attendance.download.students');
    Route::get('/attendance/download/instructors', [AttendanceExportController::class, 'downloadInstructors'])->name('attendance.download.instructors');
});

Route::get('/calendar-events', [ScheduleController::class, 'calendarEvents'])->name('calendar.events');

// Attendance Export
Route::middleware(['auth'])->group(function () {
    Route::get('/download-attendance', [RFIDController::class, 'AttendanceExport'])->name('export.attendance');
});

// Instructor Attendance
Route::middleware(['auth', 'role:instructor'])->group(function () {
    Route::get('/instructor/attendance', [RFIDController::class, 'index'])->name('instructor.attendance');
    Route::get('/instructor/attendance/download', [RFIDController::class, 'exportAttendance'])->name('instructor.attendance.download');
});

// Show the new RFID registration page
Route::get('/instructor/rfid/register', [RfidControllerStudents::class, 'showRegisterForm'])
    ->name('instructor.rfid.register');
Route::post('/instructor/rfid/store', [RfidControllerStudents::class, 'store'])->name('instructor.rfid.store');
Route::get('/instructor/rfid/register', [RfidControllerStudents::class, 'index'])->name('instructor.rfid.register');
Route::get('/instructor/rfid', [RfidControllerStudents::class, 'index'])->name('instructor.rfid.index');
Route::post('/instructor/rfid/store', [RfidControllerStudents::class, 'store'])->name('instructor.rfid.store');

Route::prefix('instructor')->middleware(['auth'])->group(function () {
    Route::get('rfid', [RfidControllerStudents::class, 'index'])->name('instructor.rfid.index');
    Route::get('rfid/register', [RfidControllerStudents::class, 'showRegisterForm'])->name('instructor.rfid.register');
    Route::post('rfid/store', [RfidControllerStudents::class, 'store'])->name('instructor.rfid.store');
});

// Student Routes
Route::middleware(['auth', 'role:super_admin,admin'])->group(function () {
    Route::get('/students', [StudentController::class, 'index'])->name('students.index');
    Route::get('/students/live-search', [StudentController::class, 'liveSearch'])->name('students.liveSearch');
    Route::get('/students/create', [StudentController::class, 'create'])->name('students.create');
    Route::post('/students', [StudentController::class, 'store'])->name('students.store');
    Route::get('/students/{id}/edit', [StudentController::class, 'edit'])->name('students.edit');
    Route::put('/students/{id}', [StudentController::class, 'update'])->name('students.update');
    Route::patch('/students/{student}/rfid', [StudentController::class, 'updateRfid'])->name('students.updateRfid');
    Route::delete('/students/{id}', [StudentController::class, 'destroy'])->name('students.destroy');
    Route::post('/students/import', [StudentController::class, 'import'])->name('students.import');
    Route::get('/students/export', [StudentController::class, 'export'])->name('students.export');
});

Route::post('students/{id}/enable', [StudentController::class, 'enable'])->name('students.enable');

Route::get('/students/live-search', [App\Http\Controllers\StudentController::class, 'liveSearch'])->name('students.liveSearch');

// Instructor Management
Route::middleware(['auth', 'role:super_admin,admin'])->group(function () {
    Route::get('/instructors', [InstructorController::class, 'index'])->name('instructors.index');
    Route::get('/instructors/create', [InstructorController::class, 'create'])->name('instructors.create');
    Route::post('/instructors', [InstructorController::class, 'store'])->name('instructors.store');
});

Route::middleware(['auth'])->group(function () {
    Route::get('/rfid/register', [RfidControllerStudents::class, 'rfidForm'])->name('rfid.form');
    Route::post('/rfid/register', [RfidControllerStudents::class, 'rfidRegister'])->name('rfid.register');
});

Route::middleware(['auth', 'role:instructor'])->group(function () {
    Route::get('/instructor/rfid', [RfidControllerStudents::class, 'index'])->name('instructor.rfid.index');
    Route::post('/instructor/rfid', [RfidControllerStudents::class, 'store'])->name('instructor.rfid.store');
});

// Course Management
Route::middleware(['auth', 'role:super_admin,admin'])->group(function () {
    Route::get('/courses', [CourseController::class, 'index'])->name('courses.index');
    Route::get('/courses/create', [CourseController::class, 'create'])->name('courses.create');
    Route::post('/courses', [CourseController::class, 'store'])->name('courses.store');
});

Route::post('/courses/store-ajax', [CourseController::class, 'storeAjax'])->name('courses.store.ajax');

Route::get('/courses/export', [CourseController::class, 'export'])->name('courses.export');
Route::post('/courses/import', [CourseController::class, 'import'])->name('courses.import');
Route::resource('courses', CourseController::class);

Route::resource('courses', CourseController::class)->except(['show']);
Route::get('/courses', [CourseController::class, 'index'])->name('courses.index');
Route::get('/courses/create', [CourseController::class, 'create'])->name('courses.create');
Route::post('/courses', [CourseController::class, 'store'])->name('courses.store');
Route::get('/courses/{id}/assign-block', [CourseController::class, 'assignBlockPage'])->name('courses.assignBlockPage');
Route::post('/courses/{id}/assign-block', [CourseController::class, 'assignBlock'])->name('courses.assignBlock');
Route::get('/courses/{course}/edit', [CourseController::class, 'edit'])->name('courses.edit');
Route::put('/courses/{course}', [CourseController::class, 'update'])->name('courses.update');
Route::delete('/courses/{courseId}/block/{blockId}', [CourseController::class, 'removeBlock'])->name('courses.removeBlock');
Route::delete('/courses/{course}', [CourseController::class, 'destroy'])->name('courses.destroy');
Route::post('/courses/assign-instructor', [CourseController::class, 'assignInstructor'])
    ->name('courses.assignInstructor');

Route::post('/courses/unassign-instructor', [CourseController::class, 'unassignInstructor'])->name('courses.unassignInstructor');

// Schedules
Route::middleware(['auth'])->group(function () {
    Route::get('/schedules', [ScheduleController::class, 'index'])->name('schedules.index');
    Route::get('/schedules/assign', [ScheduleController::class, 'assignInstructorsPage'])->name('schedules.assign.page');
    Route::get('/schedules/search-suggestions', [ScheduleController::class, 'searchSuggestions']);
     Route::get('/schedules/instructor/{id}', [ScheduleController::class, 'getInstructorSchedules']);
    Route::get('/schedules/instructor/{id}', [ScheduleController::class, 'getInstructorById']);
    Route::post('/schedules/store', [ScheduleController::class, 'store'])->name('schedules.store');
    Route::post('/schedules/{id}/assign', [ScheduleController::class, 'assignInstructors'])->name('schedules.assign');
    Route::delete('/schedules/{id}', [ScheduleController::class, 'destroy'])->name('schedules.destroy');
});

Route::get('/schedules/{schedule}/edit', [ScheduleController::class, 'edit'])->name('schedules.edit');
Route::put('/schedules/{schedule}', [ScheduleController::class, 'update'])->name('schedules.update');


Route::get('/instructor/{id}/schedules', [ScheduleController::class, 'getInstructorSchedules']);
Route::get('/instructor/{id}/schedules', [InstructorController::class, 'getSchedules']);
Route::get('/instructors/search', [App\Http\Controllers\InstructorController::class, 'search'])->name('instructors.search');
Route::get('/instructors/search', [ScheduleController::class, 'searchInstructors'])->name('instructors.search');
Route::get('/schedules/{id}/assign-instructor', [ScheduleController::class, 'assignInstructor'])->name('schedules.assignInstructor');
Route::post('/schedules/{id}/assign-instructors', [ScheduleController::class, 'assignInstructors'])->name('schedules.assignInstructors');
Route::get('/instructors/all', [App\Http\Controllers\InstructorController::class, 'getAll'])->name('instructors.all');
Route::get('/instructors/search-suggestions', [ScheduleController::class, 'searchSuggestions']);
Route::get('/instructors/{id}/schedule', [ScheduleController::class, 'searchInstructorById']);

Route::get('/instructors/{id}/courses', [InstructorController::class, 'getCourses']);

Route::get('/schedules/used-courses', [ScheduleController::class, 'usedCourses']);


// Instructor RFID registration
Route::get('/instructors/{id}/register-rfid', [App\Http\Controllers\InstructorController::class, 'registerRfid'])->name('instructors.registerRfid');
Route::post('/instructors/{id}/save-rfid', [App\Http\Controllers\InstructorController::class, 'saveRfid'])->name('instructors.saveRfid');

Route::get('/instructors/search', [InstructorController::class, 'search']);
Route::get('/instructor/{id}/schedules', [InstructorController::class, 'getSchedules']);
Route::get('/instructor/search-schedule', [InstructorController::class, 'searchSchedule']);
Route::get('/schedules/search-instructor', [ScheduleController::class, 'searchInstructorSchedule'])->name('schedules.searchInstructor');
Route::get('/schedules/search-suggestions', [ScheduleController::class, 'searchSuggestions'])->name('schedules.searchSuggestions');
Route::get('/schedules/search-instructor-by-id/{id}', [ScheduleController::class, 'searchInstructorById'])->name('schedules.searchInstructorById');

Route::post('/instructors/import', [InstructorController::class, 'import'])->name('instructors.import');
Route::get('/instructors/export', [InstructorController::class, 'export'])->name('instructors.export');

Route::post('/instructors/{id}/enable', [InstructorController::class, 'enable'])->name('instructors.enable');


Route::middleware(['auth'])->group(function () {
    Route::resource('instructors', InstructorController::class);
});


Route::prefix('instructor/rfid')->group(function () {
    Route::get('/', [RFIDControllerStudents::class, 'index'])->name('instructor.rfid.register'); // list all students
    Route::get('/register-form', [RFIDControllerStudents::class, 'showRegisterForm'])->name('instructor.rfid.register.form'); // form for unregistered students
    Route::post('/store', [RFIDControllerStudents::class, 'store'])->name('instructor.rfid.store'); // store RFID
});

Route::middleware(['auth', 'role:instructor'])->group(function () {
    // Main RFID registration page
    Route::get('/register-rfid', [RfidControllerStudents::class, 'index'])->name('register.index');

    // Form page for RFID registration
    Route::get('/register-rfid/form', [RfidControllerStudents::class, 'form'])->name('register.form');

    // Save RFID registration
    Route::post('/register-rfid', [RfidControllerStudents::class, 'store'])->name('register.store');
});

// ✅ Excel Import/Export (must be before wildcard)
Route::get('/programs/export', [ProgramController::class, 'export'])->name('programs.export');
Route::post('/programs/import', [ProgramController::class, 'import'])->name('programs.import');

// ✅ CRUD routes
Route::get('/programs', [ProgramController::class, 'index'])->name('programs.index');
Route::get('/programs/create', [ProgramController::class, 'create'])->name('programs.create');
Route::post('/programs', [ProgramController::class, 'store'])->name('programs.store');
Route::get('/programs/{program}/edit', [ProgramController::class, 'edit'])->name('programs.edit');
Route::put('/programs/{program}', [ProgramController::class, 'update'])->name('programs.update');
Route::delete('/programs/{program}', [ProgramController::class, 'destroy'])->name('programs.destroy');
Route::get('/programs/{program}', [ProgramController::class, 'show'])->name('programs.show');

// ✅ FIXED SCANNER ROUTE (now under instructor prefix)
Route::withoutMiddleware(['auth', VerifyCsrfToken::class])->group(function () {
    Route::get('/instructor/rfid-scan', [RFIDController::class, 'index'])->name('rfid.scan');
    Route::post('/instructor/rfid-scan', [RFIDController::class, 'store'])->name('rfid.scan.store');
});

Route::withoutMiddleware(['auth', VerifyCsrfToken::class])->group(function () {
    Route::get('/rfid', [RFIDController::class, 'index'])->name('rfid.index');
    Route::post('/rfid', [RFIDController::class, 'store'])->name('rfid.store');
});

// ✅ NEW ROUTES for register_rfid_form.blade.php and register_rfid.blade.php
Route::middleware(['auth', 'role:instructor'])->group(function () {
    Route::get('/register-rfid-form', [RfidControllerStudents::class, 'showRegisterForm'])->name('register.rfid.form');
    Route::post('/register-rfid', [RfidControllerStudents::class, 'store'])->name('register.rfid.store');
});
