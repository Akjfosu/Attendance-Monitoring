@extends('layout')

@section('title', 'Edit Student')

@section('content')
<div class="container">
    <h2 class="mt-4 fw-bold">Edit Student</h2>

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

    <form action="{{ route('students.update', $student->id) }}" method="POST" enctype="multipart/form-data">
        @csrf
        @method('PUT')

        <!-- Program -->
        <div class="mb-3">
            <label class="form-label">Program</label>
            <select name="program_id" class="form-control" required>
                <option value="">Select Program</option>
                @foreach($programs as $program)
                    <option value="{{ $program->id }}" {{ $student->program_id == $program->id ? 'selected' : '' }}>
                        {{ $program->name }}
                    </option>
                @endforeach
            </select>
        </div>

        <!-- Year Level -->
        <div class="mb-3">
            <label class="form-label">Year Level</label>
            <select class="form-control" name="year_level" required>
                <option value="">Select Year Level</option>
                @foreach($years as $year)
                    <option value="{{ $year }}" {{ $student->year_level == $year ? 'selected' : '' }}>{{ $year }}</option>
                @endforeach
            </select>
        </div>

        <!-- Student ID -->
        <div class="mb-3">
            <label class="form-label">Student ID</label>
            <input type="text" class="form-control" name="student_id" value="{{ $student->student_id }}" required>
        </div>

        <!-- Names -->
        <div class="row mb-3">
            <div class="col-md-4">
                <label class="form-label">Last Name</label>
                <input type="text" class="form-control" name="last_name" value="{{ $student->last_name }}" required>
            </div>
            <div class="col-md-4">
                <label class="form-label">First Name</label>
                <input type="text" class="form-control" name="first_name" value="{{ $student->first_name }}" required>
            </div>
            <div class="col-md-4">
                <label class="form-label">Middle Name</label>
                <input type="text" class="form-control" name="middle_name" value="{{ $student->middle_name }}">
            </div>
        </div>

        <!-- Courses -->
        <div id="courses-container">
            @if($student->courses->count() > 0)
                @foreach($student->courses as $studentCourse)
                <div class="mb-3 course-select d-flex gap-2 align-items-center">
                    <select class="form-control" name="courses[]" required>
                        <option value="">Select Course</option>
                        @foreach($courses as $c)
                            <option value="{{ $c->id }}" {{ $c->id == $studentCourse->id ? 'selected' : '' }}>
                                {{ $c->class_code }} - {{ $c->course_name }}
                            </option>
                        @endforeach
                    </select>
                    <button type="button" class="btn btn-danger btn-sm remove-course">Remove</button>
                </div>
                @endforeach
            @else
                <div class="mb-3 course-select d-flex gap-2 align-items-center">
                    <select class="form-control" name="courses[]" required>
                        <option value="">Select Course</option>
                        @foreach($courses as $c)
                            <option value="{{ $c->id }}">{{ $c->class_code }} - {{ $c->course_name }}</option>
                        @endforeach
                    </select>
                    <button type="button" class="btn btn-danger btn-sm remove-course">Remove</button>
                </div>
            @endif
        </div>

        <button type="button" id="addCourseBtn" class="btn btn-secondary mb-3">Select Another Course</button>

        <!-- Photo -->
        <div class="mb-3">
            <label class="form-label">Photo (optional)</label>
            <div id="photoPreviewContainer" class="mb-2">
                @if($student->photo)
                    <img src="{{ asset('storage/' . $student->photo) }}" class="rounded" style="max-width:150px; max-height:150px; object-fit:cover;" id="currentPhoto">
                @endif
                <img id="photoPreview" class="rounded" style="max-width:150px; max-height:150px; object-fit:cover; display:none;">
            </div>
            <input type="file" class="form-control" name="photo" accept="image/jpeg,image/jpg,image/png" id="photoInput">
            <div class="form-text">Supported formats: JPEG, JPG, PNG (max 2MB)</div>
        </div>

        <!-- RFID UID -->
        @if(auth()->user()->role === 'super_admin' || auth()->user()->role === 'instructor')
            <div class="mb-3">
                <label class="form-label">RFID UID</label>
                <input type="text" class="form-control" name="rfid_uid" value="{{ $student->rfid_uid }}" placeholder="Scan RFID">
            </div>
        @endif

        <button type="submit" class="btn btn-primary">Update Student</button>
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
    const currentPhoto = document.getElementById('currentPhoto');

    photoInput.addEventListener('change', function(e) {
        const file = e.target.files[0];
        if(!file) {
            photoPreview.style.display = 'none';
            if(currentPhoto) currentPhoto.style.display = 'block';
            return;
        }
        const reader = new FileReader();
        reader.onload = function(e) {
            photoPreview.src = e.target.result;
            photoPreview.style.display = 'block';
            if(currentPhoto) currentPhoto.style.display = 'none';
        }
        reader.readAsDataURL(file);
    });
});
</script>
@endsection