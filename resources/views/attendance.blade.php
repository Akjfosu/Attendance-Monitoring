@extends('inslayout')

@section('title', 'Attendance')

@section('content')
<div class="container mt-4">
    <h4>Attendance Logs</h4>

    {{-- Filter Form --}}
    <form method="GET" action="{{ route('attendance') }}" class="row g-3 mb-3">
        <div class="col-md-3">
            <label for="date" class="form-label">Date</label>
            <input type="date" id="date" name="date" value="{{ request('date') }}" class="form-control">
        </div>

        {{-- Time Filters --}}
        <div class="col-md-2">
            <label for="time_from" class="form-label">Time From</label>
            <input type="time" id="time_from" name="time_from" value="{{ request('time_from') }}" class="form-control">
        </div>

        <div class="col-md-2">
            <label for="time_to" class="form-label">Time To</label>
            <input type="time" id="time_to" name="time_to" value="{{ request('time_to') }}" class="form-control">
        </div>

        <div class="col-md-3">
            <label for="course_id" class="form-label">Course</label>
            <select id="course_id" name="course_id" class="form-control">
                <option value="">All Courses</option>
                @foreach ($courses as $course)
                    <option value="{{ $course->id }}" {{ request('course_id') == $course->id ? 'selected' : '' }}>
                        {{ $course->course_name }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="col-md-2 d-flex align-items-end">
            <button type="submit" class="btn btn-primary me-2">Filter</button>
            <a href="{{ route('attendance') }}" class="btn btn-secondary">Clear</a>
        </div>
    </form>

    {{-- Export Buttons --}}
    {{-- Export Buttons --}}
<div class="mb-3">
    @php
        $user = auth()->user();
        $isAdmin = in_array($user->role, ['admin', 'super_admin']);
        $isInstructor = $user->role === 'instructor';
    @endphp

    @if($isAdmin)
        {{-- ADMIN: Basic attendance export --}}
        <a href="{{ route('attendance.download', ['date' => request('date'), 'course_id' => request('course_id')]) }}"
           class="btn btn-success me-2">
           <i class="fas fa-download"></i> Download Attendance
        </a>
        
    @elseif($isInstructor)
        {{-- INSTRUCTOR: Student details export --}}
        <a href="{{ route('attendance.download.students', ['date' => request('date'), 'course_id' => request('course_id')]) }}"
           class="btn btn-success me-2">
           <i class="fas fa-download"></i> Download Attendance
        </a>
    @endif

    {{-- Instructor logs export (for both roles) --}}
    <a href="{{ route('attendance.download.instructors', ['date' => request('date'), 'course_id' => request('course_id')]) }}"
       class="btn btn-info">
       <i class="fas fa-chalkboard-teacher"></i> Download Instructor Logs
    </a>
</div>

    {{-- Tabs --}}
    <ul class="nav nav-tabs mb-4" id="attendanceTabs" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active" id="student-tab" data-bs-toggle="tab" data-bs-target="#studentLogs" type="button" role="tab">Student Logs</button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="instructor-tab" data-bs-toggle="tab" data-bs-target="#instructorLogs" type="button" role="tab">Instructor Logs</button>
        </li>
    </ul>

    <div class="tab-content" id="attendanceTabsContent">

        {{-- Student Logs Tab --}}
        <div class="tab-pane fade show active" id="studentLogs" role="tabpanel">
            <h5>Student Attendance Logs</h5>
            <table class="table table-bordered align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Photo</th>
                        <th>Student ID</th>
                        <th>Name</th>
                        <th>Course</th>
                        <th>Day</th>
                        <th>Schedule</th>
                        <th>Time In</th>
                        <th>Time Out</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($studentLogs as $log)
                        <tr>
                           <td class="text-center">
                                @if($log->student && $log->student->photo)
                                    <img src="{{ asset('storage/'.$log->student->photo) }}" 
                                        alt="Profile" 
                                        class="rounded-circle border"
                                        style="width: 40px; height: 40px; object-fit: cover;">
                                @else
                                    <img src="{{ asset('images/default-profile.png') }}" 
                                        alt="Profile" 
                                        class="rounded-circle border"
                                        style="width: 40px; height: 40px; object-fit: cover;">
                                @endif
                            </td>

                            <td>{{ $log->student->student_id ?? $log->student->id ?? '—' }}</td>
                            <td>{{ $log->student->first_name ?? '' }} {{ $log->student->last_name ?? '' }}</td>
                            <td>{{ $log->schedule?->course->course_name ?? 'N/A' }}</td>
                            <td>
                                @if($log->schedule && $log->schedule->sessions->isNotEmpty())
                                    {{ $log->schedule->sessions->pluck('day')->join(', ') }}
                                @else
                                    —
                                @endif
                            </td>
                            <td>
                                @if($log->schedule && $log->schedule->sessions->isNotEmpty())
                                    @foreach($log->schedule->sessions as $session)
                                        {{ $session->start_time }} - {{ $session->end_time }}<br>
                                    @endforeach
                                @else
                                    —
                                @endif
                            </td>
                            <td>{{ $log->time_in ? \Carbon\Carbon::parse($log->time_in)->format('Y-m-d H:i') : '—' }}</td>
                            <td>{{ $log->time_out ? \Carbon\Carbon::parse($log->time_out)->format('Y-m-d H:i') : '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center">No student attendance records found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            {{-- ✅ FIXED: Simple Student Pagination --}}
            @if($studentLogs->hasPages())
                <div class="d-flex justify-content-between align-items-center mt-3">
                    {{-- Previous Button --}}
                    @if($studentLogs->onFirstPage())
                        <button class="btn btn-outline-secondary" disabled>« Previous</button>
                    @else
                        <a href="{{ $studentLogs->appends(request()->query())->previousPageUrl() }}#studentLogs" 
                           class="btn btn-outline-primary">« Previous</a>
                    @endif

                    {{-- Current Page Info --}}
                    <div class="text-muted">
                        Page {{ $studentLogs->currentPage() }} of {{ $studentLogs->lastPage() }}
                    </div>

                    {{-- Next Button --}}
                    @if($studentLogs->hasMorePages())
                        <a href="{{ $studentLogs->appends(request()->query())->nextPageUrl() }}#studentLogs" 
                           class="btn btn-outline-primary">Next »</a>
                    @else
                        <button class="btn btn-outline-secondary" disabled>Next »</button>
                    @endif
                </div>
            @endif
        </div>

        {{-- Instructor Logs Tab --}}
        <div class="tab-pane fade" id="instructorLogs" role="tabpanel">
            <h5>Instructor Attendance Logs</h5>
            <table class="table table-bordered align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Photo</th>
                        <th>Name</th>
                        <th>Course</th>
                        <th>Day</th>
                        <th>Schedule</th>
                        <th>Time In</th>
                        <th>Time Out</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($instructorLogs as $log)
                        <tr>
                            {{-- FIXED INSTRUCTOR PHOTO SECTION --}}
                            <td class="text-center">
                                @php
                                    // Check if this is an admin user
                                    $instructor = $log->instructor;
                                    $user = $instructor->user ?? null;
                                    $isAdmin = $user && in_array($user->role, ['admin', 'super_admin']);
                                    
                                    // Admin uses default image, regular instructors use their photo
                                    if ($isAdmin) {
                                        $photoPath = 'images/default_images.png';
                                    } else {
                                        $photoPath = $instructor->photo ? 'storage/' . $instructor->photo : 'images/default_images.png';
                                    }
                                @endphp
                                
                                <img src="{{ asset($photoPath) }}" 
                                    alt="Profile" 
                                    class="rounded-circle border"
                                    style="width: 40px; height: 40px; object-fit: cover;">
                            </td>
                            <td>
                                {{-- FIXED NAME DISPLAY FOR ADMIN --}}
                                @if($isAdmin)
                                    {{ $user->name ?? 'Admin' }}
                                @else
                                    {{ $log->instructor->first_name ?? '' }} {{ $log->instructor->last_name ?? '' }}
                                @endif
                            </td>
                            <td>{{ $log->schedule?->course->course_name ?? 'N/A' }}</td>
                            <td>
                                @if($log->schedule && $log->schedule->sessions->isNotEmpty())
                                    {{ $log->schedule->sessions->pluck('day')->join(', ') }}
                                @else
                                    —
                                @endif
                            </td>
                            <td>
                                @if($log->schedule && $log->schedule->sessions->isNotEmpty())
                                    @foreach($log->schedule->sessions as $session)
                                        {{ $session->start_time }} - {{ $session->end_time }}<br>
                                    @endforeach
                                @else
                                    —
                                @endif
                            </td>
                            <td>{{ $log->time_in ? \Carbon\Carbon::parse($log->time_in)->format('Y-m-d H:i') : '—' }}</td>
                            <td>{{ $log->time_out ? \Carbon\Carbon::parse($log->time_out)->format('Y-m-d H:i') : '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center">No instructor attendance records found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            {{-- ✅ FIXED: Simple Instructor Pagination --}}
            @if($instructorLogs->hasPages())
                <div class="d-flex justify-content-between align-items-center mt-3">
                    {{-- Previous Button --}}
                    @if($instructorLogs->onFirstPage())
                        <button class="btn btn-outline-secondary" disabled>« Previous</button>
                    @else
                        <a href="{{ $instructorLogs->appends(request()->query())->previousPageUrl() }}#instructorLogs" 
                           class="btn btn-outline-primary">« Previous</a>
                    @endif

                    {{-- Current Page Info --}}
                    <div class="text-muted">
                        Page {{ $instructorLogs->currentPage() }} of {{ $instructorLogs->lastPage() }}
                    </div>

                    {{-- Next Button --}}
                    @if($instructorLogs->hasMorePages())
                        <a href="{{ $instructorLogs->appends(request()->query())->nextPageUrl() }}#instructorLogs" 
                           class="btn btn-outline-primary">Next »</a>
                    @else
                        <button class="btn btn-outline-secondary" disabled>Next »</button>
                    @endif
                </div>
            @endif
        </div>

    </div>

    {{-- Auto-refresh --}}
    <script>
        setTimeout(() => location.reload(), 180000);
    </script>

{{-- Auto-refresh --}}
<script>
    setTimeout(() => location.reload(), 180000);
</script>

{{-- ✅ FIX: Remember active tab after pagination --}}
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Check if URL has a hash (like #instructorLogs)
    const hash = window.location.hash;
    
    if (hash) {
        // Remove the 'show active' classes from all tabs
        document.querySelectorAll('.tab-pane').forEach(tab => {
            tab.classList.remove('show', 'active');
        });
        document.querySelectorAll('.nav-link').forEach(link => {
            link.classList.remove('active');
        });
        
        // Activate the tab from the hash
        const targetTab = document.querySelector(hash);
        const targetButton = document.querySelector(`[data-bs-target="${hash}"]`);
        
        if (targetTab && targetButton) {
            targetTab.classList.add('show', 'active');
            targetButton.classList.add('active');
            
            // Also trigger Bootstrap tab show event
            const tab = new bootstrap.Tab(targetButton);
            tab.show();
        }
    }
    
    // Update URL hash when tabs are clicked
    document.querySelectorAll('button[data-bs-toggle="tab"]').forEach(button => {
        button.addEventListener('click', function() {
            const target = this.getAttribute('data-bs-target');
            if (target) {
                // Update URL hash without page reload
                history.pushState(null, null, target);
            }
        });
    });
});
</script>

</div>
@endsection