@extends('layout')

@section('title', 'Add Student')

@section('content')
<div class="container">
    <h2 class="mt-4 fw-bold">Add Student</h2>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('students.store') }}" method="POST" enctype="multipart/form-data">
        @csrf

        <!-- Program -->
        <div class="mb-3">
            <label class="form-label">Program</label>
            <select name="program_id" class="form-control" required>
                <option value="">Select Program</option>
                @foreach($programs as $program)
                    <option value="{{ $program->id }}">{{ $program->name }}</option>
                @endforeach
            </select>
        </div>

        <!-- Year Level -->
        <div class="mb-3">
            <label class="form-label">Year Level</label>
            <select class="form-control" name="year_level" required>
                <option value="">Select Year Level</option>
                @foreach($years as $year)
                    <option value="{{ $year }}">{{ $year }}</option>
                @endforeach
            </select>
        </div>

        <!-- Student ID -->
        <div class="mb-3">
            <label class="form-label">Student ID</label>
            <input type="text" class="form-control" name="student_id" placeholder="e.g., 00035655" required>
        </div>

        <!-- Names -->
        <div class="row mb-3">
            <div class="col-md-4">
                <label class="form-label">Last Name</label>
                <input type="text" class="form-control" name="last_name" required>
            </div>
            <div class="col-md-4">
                <label class="form-label">First Name</label>
                <input type="text" class="form-control" name="first_name" required>
            </div>
            <div class="col-md-4">
                <label class="form-label">Middle Name</label>
                <input type="text" class="form-control" name="middle_name">
            </div>
        </div>

        <!-- Courses -->
        <div id="courses-container">
            <div class="mb-3 course-select d-flex gap-2 align-items-center">
                <select class="form-control" name="courses[]" required>
                    <option value="">Select Course</option>
                    @foreach($courses as $course)
    <option value="{{ $course->id }}">
        {{ $course->class_code }} - {{ $course->course_name }}
        @php
            $sessionCount = $course->schedules->sum(function($schedule) {
                return $schedule->sessions->count();
            });
        @endphp
        ({{ $sessionCount }} session{{ $sessionCount != 1 ? 's' : '' }})
    </option>
@endforeach
                </select>
                <button type="button" class="btn btn-danger btn-sm remove-course">Remove</button>
            </div>
        </div>

        <button type="button" id="addCourseBtn" class="btn btn-secondary mb-3">Select Another Course</button>

        <!-- Photo -->
        <div class="mb-3">
            <label class="form-label">Photo (optional)</label>
            <div id="photoPreviewContainer" class="mb-2" style="display: none;">
                <img id="photoPreview" class="rounded" style="max-width: 150px; max-height: 150px; object-fit: cover;">
            </div>
            <input type="file" class="form-control" name="photo" accept="image/jpeg,image/jpg,image/png" id="photoInput">
            <div class="form-text">Supported formats: JPEG, JPG, PNG (max 2MB)</div>
        </div>

        <!-- RFID UID -->
        @if(auth()->user()->role === 'super_admin' || auth()->user()->role === 'instructor')
            <div class="mb-3">
                <label class="form-label">RFID UID</label>
                <input type="text" class="form-control" name="rfid_uid" placeholder="Scan RFID">
            </div>
        @endif

        <button type="submit" class="btn btn-primary">Add Student</button>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const addCourseBtn = document.getElementById('addCourseBtn');
    const coursesContainer = document.getElementById('courses-container');

    function attachRemoveListener(row) {
        const btn = row.querySelector('.remove-course');
        btn.addEventListener('click', function() {
            if(coursesContainer.querySelectorAll('.course-select').length > 1) {
                row.remove();
            } else {
                row.querySelector('select').value = '';
            }
        });
    }

    // Attach to existing rows
    document.querySelectorAll('.course-select').forEach(row => attachRemoveListener(row));

    addCourseBtn.addEventListener('click', function() {
        const firstCourse = coursesContainer.querySelector('.course-select');
        const newCourse = firstCourse.cloneNode(true);
        newCourse.querySelector('select').value = '';
        coursesContainer.appendChild(newCourse);
        attachRemoveListener(newCourse);
    });

    // Photo preview
    const photoInput = document.getElementById('photoInput');
    const photoPreview = document.getElementById('photoPreview');
    const photoPreviewContainer = document.getElementById('photoPreviewContainer');

    photoInput.addEventListener('change', function(e) {
        const file = e.target.files[0];
        if (!file) {
            photoPreviewContainer.style.display = 'none';
            return;
        }
        if (!file.type.match('image/jpeg') && !file.type.match('image/jpg') && !file.type.match('image/png')) {
            alert('Please select a valid image file (JPEG, JPG, PNG)');
            photoInput.value = '';
            photoPreviewContainer.style.display = 'none';
            return;
        }
        if (file.size > 2 * 1024 * 1024) {
            alert('File size too large. Please select an image smaller than 2MB.');
            photoInput.value = '';
            photoPreviewContainer.style.display = 'none';
            return;
        }
        const reader = new FileReader();
        reader.onload = function(e) {
            photoPreview.src = e.target.result;
            photoPreviewContainer.style.display = 'block';
        }
        reader.readAsDataURL(file);
    });
});
</script>
@endsection
