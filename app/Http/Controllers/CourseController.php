<?php

namespace App\Http\Controllers;

use App\Models\Course;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\CoursesExport;
use App\Imports\CoursesImport;

class CourseController extends Controller
{
    public function index()
    {
        $courses = Course::with('blocks')->get();
        return view('courses.index', compact('courses'));
    }

    public function create()
    {
        $courseNames = Course::select('course_name')->distinct()->pluck('course_name');
        $courseCodes = Course::select('course_code')->distinct()->pluck('course_code');
        $classCodes  = Course::select('class_code')->distinct()->pluck('class_code');

        return view('courses.create', compact('courseNames', 'courseCodes', 'classCodes'));
    }

    public function store(Request $request)
    {
        $request->merge([
            'class_code'  => $request->custom_class_code ?: $request->class_code,
            'course_code' => $request->custom_course_code ?: $request->course_code,
            'course_name' => $request->custom_course_name ?: $request->course_name,
        ]);

        $request->validate([
            'class_code'  => 'required|string|max:50|unique:courses,class_code',
            'course_code' => 'required|string|max:50',
            'course_name' => 'required|string|max:255',
        ]);

        Course::create([
            'class_code'  => $request->class_code,
            'course_code' => $request->course_code,
            'course_name' => $request->course_name,
            'time_limit'  => $request->time_limit,
        ]);


        return redirect()->route('courses.index')->with('success', 'Course added successfully!');
    }

    public function edit(Course $course)
    {
        return view('courses.edit', compact('course'));
    }

    public function update(Request $request, Course $course)
    {
        // Validation
        $request->validate([
            'course_code' => 'required|string|max:50|unique:courses,course_code,' . $course->id,
            'course_name' => 'required|string|max:255',
            'class_code'  => 'required|string|max:50|unique:courses,class_code,' . $course->id,
            'time_limit'  => 'required|numeric|min:0',
        ], [
            'course_code.unique' => 'This course code is already taken.',
            'class_code.unique'  => 'This class code is already taken.',
        ]);

        // Update record
        $course->update([
            'course_code' => $request->course_code,
            'course_name' => $request->course_name,
            'class_code'  => $request->class_code,
            'time_limit'  => $request->time_limit,
        ]);

        return redirect()->route('courses.index')->with('success', 'Course updated successfully!');
    }

    public function destroy(Course $course)
    {
        $course->delete();
        return redirect()->route('courses.index')->with('success', 'Course deleted successfully!');
    }

    public function assignBlockPage($id)
    {
        $course = Course::findOrFail($id);
        return view('courses.assign-block', compact('course'));
    }

    public function assignBlock(Request $request, $id)
    {
        $request->validate([
            'block' => 'required|integer|between:1,5',
        ]);

        $course = Course::findOrFail($id);

        // Prevent same block assignment for duplicate descriptions
        $conflict = Course::where('course_name', $course->course_name)
            ->whereHas('blocks', function ($q) use ($request) {
                $q->where('block', $request->block);
            })
            ->where('id', '!=', $course->id)
            ->first();

        if ($conflict) {
            return redirect()->back()->withErrors([
                'block' => "Block {$request->block} is already assigned to another course with the same description: Class code {$conflict->class_code} - Course Code {$conflict->course_code} - Course Description {$conflict->course_name}"
            ])->withInput();
        }

        $course->blocks()->delete();
        $course->blocks()->create(['block' => $request->block]);

        return redirect()->back()->with('success', 'Block assigned successfully!');
    }

    public function removeBlock($courseId, $blockId)
    {
        $course = Course::findOrFail($courseId);
        $block = $course->blocks()->findOrFail($blockId);
        $block->delete();

        return redirect()->back()->with('success', 'Block removed successfully!');
    }

    public function export()
    {
        return Excel::download(new CoursesExport, 'courses.xlsx');
    }

    public function import(Request $request)
    {
        $request->validate([
            'file' => 'required|mimes:xlsx,xls',
        ]);

        Excel::import(new CoursesImport, $request->file('file'));

        return redirect()->back()->with('success', 'Courses imported successfully!');
    }
}

// Inline routes for import/export
if (!app()->routesAreCached()) {
    \Illuminate\Support\Facades\Route::controller(CourseController::class)->group(function () {
        \Illuminate\Support\Facades\Route::get('/courses/export', 'export')->name('courses.export');
        \Illuminate\Support\Facades\Route::post('/courses/import', 'import')->name('courses.import');
    });
}
