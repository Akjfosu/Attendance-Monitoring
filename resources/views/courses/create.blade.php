@extends('layout')

@section('content')
<div class="container">
    <h2>Add New Course</h2>

    @if($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('courses.store') }}">
        @csrf

        {{-- CLASS CODE --}}
        <div class="form-group mb-3">
            <label for="class_code">Class Code</label>
            <select class="form-control" id="class_code" name="class_code">
                <option value="">-- Select existing Class Code --</option>
                @foreach($classCodes as $code)
                    <option value="{{ $code }}" {{ old('class_code') == $code ? 'selected' : '' }}>{{ $code }}</option>
                @endforeach
            </select>
            <small class="text-muted">Or type a new Class Code below:</small>
            <input type="text" class="form-control mt-2" name="custom_class_code" placeholder="Enter new Class Code">
        </div>

        {{-- COURSE CODE --}}
        <div class="form-group mb-3">
            <label for="course_code">Course Code</label>
            <select class="form-control" id="course_code" name="course_code">
                <option value="">-- Select existing Course Code --</option>
                @foreach($courseCodes as $code)
                    <option value="{{ $code }}" {{ old('course_code') == $code ? 'selected' : '' }}>{{ $code }}</option>
                @endforeach
            </select>
            <small class="text-muted">Or type a new Course Code below:</small>
            <input type="text" class="form-control mt-2" name="custom_course_code" placeholder="Enter new Course Code">
        </div>

        {{-- COURSE NAME --}}
        <div class="form-group mb-3">
            <label for="course_name">Course Description</label>
            <select class="form-control" id="course_name" name="course_name">
                <option value="">-- Select existing Course Description --</option>
                @foreach($courseNames as $name)
                    <option value="{{ $name }}" {{ old('course_name') == $name ? 'selected' : '' }}>{{ $name }}</option>
                @endforeach
            </select>
            <small class="text-muted">Or type a new Course Description below:</small>
            <input type="text" class="form-control mt-2" name="custom_course_name" placeholder="Enter new Course Description">
        </div>

        {{-- TIME LIMIT --}}
        <div class="form-group mb-3">
            <label for="time_limit">Time Limit (hours)</label>
            <input type="number" class="form-control" id="time_limit" name="time_limit" 
                value="{{ old('time_limit') }}" min="0" required>
        </div>

        <button type="submit" class="btn btn-primary mt-3">Add Course</button>
        <a href="{{ route('courses.index') }}" class="btn btn-secondary mt-3">Back</a>
    </form>
</div>
@endsection
