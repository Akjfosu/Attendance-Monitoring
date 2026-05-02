@extends('inslayout')

@section('title', 'Add RFID Student')

@section('content')
<div class="container mt-4">
    <h3 class="fw-bold">Add RFID Student</h3>

    @if(session('success'))
        <div class="alert alert-success mt-2">{{ session('success') }}</div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger mt-2">
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @php
        // Filter unregistered students (rfid_uid = null)
        $unregisteredStudents = $students->filter(function($student) {
            return !$student->rfid_uid && $student->courses->count() > 0;
        });

        // Flatten courses from unregistered students
        $allCourses = $unregisteredStudents->pluck('courses')->flatten()->unique('id');
    @endphp

    @if($unregisteredStudents->count() > 0)
        {{-- COURSE FILTER DROPDOWN --}}
        @if($allCourses->count() > 0)
            <div class="mb-3">
                <label class="form-label fw-bold">Select Your Course:</label>
                <select class="form-select" id="courseFilter">
                    <option value="all">All My Courses</option>
                    @foreach($allCourses as $course)
                        <option value="{{ $course->course_code }}">{{ $course->course_name }} ({{ $course->course_code }})</option>
                    @endforeach
                </select>
            </div>
        @endif

        <div class="alert alert-info">
            Found <strong>{{ $unregisteredStudents->count() }}</strong> unregistered student(s)
            @if($allCourses->count() > 0)
                across <strong>{{ $allCourses->count() }}</strong> course(s)
            @endif
        </div>

        <div id="noStudentsMessage" class="alert alert-warning" style="display: none;">
            No unregistered students found for the selected course.
        </div>

        <div id="studentForm">
            <div class="card p-3 mb-3">
                <form action="{{ route('instructor.rfid.store') }}" method="POST">
                    @csrf

                    <div class="mb-2 position-relative">
                        <button type="button" class="form-control text-start" id="dropdownBtn">
                            Select Student
                        </button>
                        <div class="dropdown-content border rounded bg-white shadow-sm position-absolute w-100 mt-1" style="display:none; max-height: 200px; overflow-y:auto; z-index:1000;">
                            <input type="text" id="dropdownSearch" class="form-control mb-2" placeholder="Search student...">
                            <div id="dropdownList" class="list-group list-group-flush">
                                @foreach($unregisteredStudents as $student)
                                    @foreach($student->courses as $course)
                                        <button type="button" class="list-group-item list-group-item-action dropdown-item" 
                                            data-id="{{ $student->id }}" 
                                            data-course="{{ $course->course_code }}">
                                            <div class="d-flex justify-content-between align-items-center">
                                                <span>
                                                    <strong>{{ $student->full_name }}</strong>
                                                    <small class="text-muted d-block">{{ $student->student_id }}</small>
                                                </span>
                                                <small class="text-muted">{{ $course->course_code }}</small>
                                            </div>
                                        </button>
                                    @endforeach
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <input type="hidden" name="student_id" id="student_id">
                    <input type="text" name="rfid_uid" id="rfidInput" class="form-control mt-2" placeholder="Scan or Enter RFID" required>
                    <button class="btn btn-primary mt-2 w-100">Register RFID</button>
                </form>
            </div>
        </div>
    @else
        <div class="alert alert-success text-center">
            <h5>🎉 All Done!</h5>
            <p class="mb-0">All students in your courses already have RFID registered!</p>
        </div>
    @endif
</div>

@if($unregisteredStudents->count() > 0)
<script>
document.addEventListener('DOMContentLoaded', function() {
    const dropdownBtn = document.getElementById('dropdownBtn');
    const dropdownContent = document.querySelector('.dropdown-content');
    const dropdownSearch = document.getElementById('dropdownSearch');
    const dropdownList = document.getElementById('dropdownList');
    const studentIdInput = document.getElementById('student_id');
    const courseFilter = document.getElementById('courseFilter');
    const studentForm = document.getElementById('studentForm');
    const noStudentsMessage = document.getElementById('noStudentsMessage');

    function filterStudents() {
        const selectedCourse = courseFilter ? courseFilter.value : 'all';
        let visibleCount = 0;

        const studentItems = dropdownList.querySelectorAll('.dropdown-item');
        studentItems.forEach(item => {
            const studentCourse = item.getAttribute('data-course');
            if (selectedCourse === 'all' || studentCourse === selectedCourse) {
                item.style.display = 'block';
                visibleCount++;
            } else {
                item.style.display = 'none';
            }
        });

        if (visibleCount === 0) {
            studentForm.style.display = 'none';
            noStudentsMessage.style.display = 'block';
        } else {
            studentForm.style.display = 'block';
            noStudentsMessage.style.display = 'none';
        }

        dropdownBtn.textContent = 'Select Student';
        studentIdInput.value = '';
        dropdownContent.style.display = 'none';
    }

    if(courseFilter) {
        courseFilter.addEventListener('change', filterStudents);
    }

    dropdownBtn.addEventListener('click', function() {
        dropdownContent.style.display = dropdownContent.style.display === 'none' ? 'block' : 'none';
        dropdownSearch.value = '';
        filterList('');
        if(dropdownContent.style.display === 'block') dropdownSearch.focus();
    });

    function filterList(value) {
        const items = dropdownList.querySelectorAll('.dropdown-item');
        items.forEach(item => {
            if (item.style.display !== 'none') {
                item.style.display = item.textContent.toLowerCase().includes(value.toLowerCase()) ? 'block' : 'none';
            }
        });
    }

    dropdownSearch.addEventListener('input', function() {
        filterList(this.value);
    });

    dropdownList.addEventListener('click', function(e) {
        const dropdownItem = e.target.closest('.dropdown-item');
        if(dropdownItem) {
            const studentName = dropdownItem.querySelector('strong').textContent;
            const studentId = dropdownItem.getAttribute('data-id');
            dropdownBtn.textContent = studentName;
            studentIdInput.value = studentId;
            dropdownContent.style.display = 'none';
        }
    });

    document.getElementById('rfidInput').addEventListener('keypress', function(e) {
        if(e.key === 'Enter') {
            e.preventDefault();
            this.form.submit();
        }
    });

    document.addEventListener('click', function(e) {
        if(!dropdownContent.contains(e.target) && e.target !== dropdownBtn) {
            dropdownContent.style.display = 'none';
        }
    });

    // Initial load
    filterStudents();
});
</script>
@endif

<style>
.dropdown-content .dropdown-item {
    cursor: pointer;
    transition: background-color 0.2s;
    border: none;
    padding: 10px 15px;
    width: 100%;
    text-align: left;
    background: none;
    border-radius: 0;
}
.dropdown-content .dropdown-item:hover {
    background-color: #f8f9fa;
}
</style>
@endsection
