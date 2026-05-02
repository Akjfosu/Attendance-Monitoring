@extends('layout')

@section('content')
<div class="container">
    <h2>Edit Course</h2>
    <form method="POST" action="{{ route('courses.update', $course->id) }}">
        @csrf
        @method('PUT')

        <div class="form-group">
            <label for="class_code">Class Code</label>
            <input type="text" class="form-control" id="class_code" name="class_code" 
                   value="{{ $course->class_code }}" required>
        </div>

        <div class="form-group mt-3">
            <label for="course_code">Course Code</label>
            <input type="text" class="form-control" id="course_code" name="course_code" 
                   value="{{ $course->course_code }}" required>
        </div>

        <div class="form-group mt-3">
            <label for="course_name">Course Name</label>
            <input type="text" class="form-control" id="course_name" name="course_name" 
                   value="{{ $course->course_name }}" required>
        </div>

        <div class="form-group mt-3">
            <label for="time_limit">Time Limit (hours)</label>
            <input type="number" class="form-control" id="time_limit" name="time_limit" 
                value="{{ $course->time_limit }}" min="0" required>
        </div>

        <button type="submit" class="btn btn-success mt-4">Update Course</button>
        <a href="{{ route('courses.index') }}" class="btn btn-secondary mt-4">Cancel</a>
    </form>
</div>
@endsection
