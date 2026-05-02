@extends('inslayout')

@section('title', 'Register Student RFID')

@section('content')
<div class="container mt-4">
    <h3 class="fw-bold">Register Student RFID</h3>

    <div class="mb-3">
        <a href="{{ route('instructor.rfid.register.form') }}" class="btn btn-primary">
            Add RFID for Unregistered Students
        </a>
    </div>

    @if(session('success'))
        <div class="alert alert-success mt-2">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger mt-2">{{ session('error') }}</div>
    @endif

    <div class="row mb-3">
        <div class="col-md-6">
            <label class="form-label fw-bold">Select Course:</label>
            <select class="form-select" id="courseFilter">
                <option value="all">All Courses</option>
                @foreach($courses as $course)
                    <option value="{{ $course->id }}">{{ $course->course_name }} ({{ $course->course_code }})</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-6">
            <label class="form-label fw-bold">Search Students:</label>
            <input type="text" id="searchInput" class="form-control" placeholder="Search by name, ID, etc...">
        </div>
    </div>

    <div id="courseInfo" class="alert alert-info">
        Showing: <strong>All Courses ({{ $courses->count() }} courses)</strong> | Students: <strong>{{ $students->count() }}</strong>
    </div>

    @if($courses->count() > 0)
        @foreach($courses as $course)
            @php
                // Only show students who are actually enrolled in this specific course
                $courseStudents = $students->filter(function($student) use ($course) {
                    return $student->courses->contains('id', $course->id);
                });
            @endphp

            <div class="course-table mb-4" data-course="{{ $course->id }}">
                <div class="card-header bg-primary text-white mb-2">
                    <h6>{{ $course->course_name }} ({{ $course->course_code }}) - {{ $courseStudents->count() }} students</h6>
                </div>

                @if($courseStudents->count() > 0)
                    <div class="table-responsive">
                        <table class="table table-bordered align-middle">
                            <thead class="table-dark text-center">
                                <tr>
                                    <th>Photo</th>
                                    <th>Year</th>
                                    <th>Student ID</th>
                                    <th>Name</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($courseStudents as $student)
                                    <tr>
                                        <td class="text-center">
                                            @if($student->photo)
                                                <img src="{{ asset('storage/' . $student->photo) }}" width="50" class="rounded">
                                            @else
                                                N/A
                                            @endif
                                        </td>
                                        <td class="text-center">{{ $student->year_level }}</td>
                                        <td class="text-center">{{ $student->student_id }}</td>
                                        <td>{{ $student->full_name }}</td>
                                        <td class="text-center">
                                            @if($student->rfid_uid)
                                                <span class="badge bg-success">Registered</span>
                                            @else
                                                <span class="badge bg-danger">Not Registered</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="alert alert-warning text-center">No students enrolled in this course.</div>
                @endif
            </div>
        @endforeach
    @else
        <div class="alert alert-warning text-center">
            <h5>No courses assigned</h5>
            <p>You don't have any courses assigned to you yet.</p>
        </div>
    @endif

    <div id="noCoursesMessage" class="alert alert-warning text-center" style="display:none;">
        <h5>No students found.</h5>
        <p>Check your course assignments or search criteria.</p>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const searchInput = document.getElementById('searchInput');
    const courseFilter = document.getElementById('courseFilter');
    const courseTables = document.querySelectorAll('.course-table');
    const noCoursesMessage = document.getElementById('noCoursesMessage');
    const courseInfo = document.getElementById('courseInfo');

    function filterCourses() {
        const selectedCourse = courseFilter.value;
        const searchTerm = searchInput.value.toLowerCase();
        let totalVisibleTables = 0;
        let totalVisibleStudents = 0;

        courseTables.forEach(table => {
            const courseId = table.dataset.course;
            const rows = table.querySelectorAll('tbody tr');
            let visibleRows = 0;

            // Filter by course selection
            if (selectedCourse !== 'all' && courseId !== selectedCourse) {
                table.style.display = 'none';
                return;
            }

            // Filter by search term
            rows.forEach(row => {
                const studentName = row.cells[3].textContent.toLowerCase();
                const studentId = row.cells[2].textContent.toLowerCase();
                
                if (studentName.includes(searchTerm) || studentId.includes(searchTerm)) {
                    row.style.display = '';
                    visibleRows++;
                } else {
                    row.style.display = 'none';
                }
            });

            // Show/hide table based on visible rows
            if (visibleRows > 0) {
                table.style.display = 'block';
                totalVisibleTables++;
                totalVisibleStudents += visibleRows;
            } else {
                table.style.display = 'none';
            }
        });

        // Update course info
        const selectedCourseText = selectedCourse === 'all' 
            ? `All Courses (${courseTables.length} courses)` 
            : courseFilter.options[courseFilter.selectedIndex].text;
        
        courseInfo.innerHTML = `Showing: <strong>${selectedCourseText}</strong> | Students: <strong>${totalVisibleStudents}</strong>`;

        // Show no results message
        noCoursesMessage.style.display = totalVisibleTables === 0 ? 'block' : 'none';
    }

    searchInput.addEventListener('input', filterCourses);
    courseFilter.addEventListener('change', filterCourses);
    
    // Initial filter
    filterCourses();
});
</script>
@endsection