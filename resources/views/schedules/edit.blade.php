@extends('layout')

@section('title', 'Edit Schedule')

@section('content')
<div class="container mt-4">
    <h3>Edit Instructor Schedule</h3>

    @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <!-- Instructor Search -->
    <div class="mb-3 position-relative">
        <label>Search Instructor (Name or Employee ID)</label>
        <input type="text" id="instructorSearch" class="form-control"
               placeholder="Type instructor name or employee ID"
               value="{{ $assignedInstructor ? ($assignedInstructor->first_name . ' ' . $assignedInstructor->last_name) : '' }}">
        <ul id="suggestions" class="list-group mt-2 position-absolute w-100" style="display:none; z-index:10;"></ul>
    </div>

    <form id="editForm" method="POST" action="{{ route('schedules.update', $schedule->id) }}">
        @csrf
        @method('PUT')

        <input type="hidden" name="instructor_id" id="instructor_id" value="{{ $assignedInstructor->id ?? '' }}">

        <!-- Program -->
        <div class="mb-3">
            <label>Program</label>
            <select name="program_id" class="form-control" required>
                <option value="">Select Program</option>
                @foreach($programs as $program)
                    <option value="{{ $program->id }}" {{ $schedule->program_id == $program->id ? 'selected' : '' }}>
                        {{ $program->name }}
                    </option>
                @endforeach
            </select>
        </div>

        <!-- Session Schedule -->
        <h5>Session Schedule</h5>
        <div id="sessionContainer">
            @foreach($schedule->sessions as $i => $session)
            <div class="session-item border rounded p-3 mb-3">
                <input type="hidden" name="sessions[{{ $i }}][id]" value="{{ $session->id }}">
                <div class="mb-2">
                    <label>Course Code</label>
                    <select name="sessions[{{ $i }}][course_id]" class="form-control course-select" required>
                        <option value="">Select Course</option>
                        @foreach($courses as $course)
                            <option value="{{ $course->id }}" {{ $session->course_id == $course->id ? 'selected' : '' }}>
                                {{ $course->class_code }} | {{ $course->course_code }} | {{ $course->course_name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="row">
                    <div class="col-md-3">
                        <label>Day</label>
                        <select name="sessions[{{ $i }}][day]" class="form-control" required>
                            @foreach(['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'] as $day)
                                <option value="{{ $day }}" {{ $session->day == $day ? 'selected' : '' }}>{{ $day }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label>Start Time</label>
                        <input type="time" name="sessions[{{ $i }}][start_time]" value="{{ $session->start_time }}" class="form-control" required>
                    </div>
                    <div class="col-md-3">
                        <label>End Time</label>
                        <input type="time" name="sessions[{{ $i }}][end_time]" value="{{ $session->end_time }}" class="form-control" required>
                    </div>
                    <div class="col-md-3">
                        <label>Room</label>
                        <select name="sessions[{{ $i }}][room]" class="form-control" required>
                            @foreach(['101','102','103','104'] as $room)
                                <option value="{{ $room }}" {{ $session->room == $room ? 'selected' : '' }}>{{ $room }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <button type="button" class="btn btn-danger btn-sm mt-2 remove-session">Remove Session</button>
            </div>
            @endforeach
        </div>

        <div class="d-flex justify-content-between mt-3">
            <button type="button" id="addSession" class="btn btn-secondary">Add Session</button>
            <button class="btn btn-primary">Update Schedule</button>
        </div>
    </form>

    <!-- Schedule Preview -->
    <div class="mt-5">
        <h5>Instructor Schedule Preview</h5>
        <table class="table table-bordered mt-2">
            <thead>
                <tr>
                    <th>Class Code</th>
                    <th>Program</th>
                    <th>Day</th>
                    <th>Start</th>
                    <th>End</th>
                    <th>Room</th>
                    <th>Block</th>
                </tr>
            </thead>
            <tbody id="scheduleTableBody">
                @forelse($schedule->sessions as $session)
                    <tr>
                        <td>{{ optional($session->course)->class_code ?? '-' }}</td>
                        <td>{{ optional($schedule->program)->name ?? '-' }}</td>
                        <td>{{ $session->day ?? '-' }}</td>
                        <td>{{ $session->start_time ?? '-' }}</td>
                        <td>{{ $session->end_time ?? '-' }}</td>
                        <td>{{ $session->room ?? '-' }}</td>
                        <td>{{ optional($session->course->blocks->first())->block ?? 'N/A' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center">No schedules found</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<script>
const sessionContainer = document.getElementById('sessionContainer');
const addSessionBtn = document.getElementById('addSession');
let allCourses = @json($courses ?? []);
let instructorCourses = allCourses;

document.addEventListener('click', e => {
    if (e.target.classList.contains('remove-session')) {
        e.target.closest('.session-item').remove();
    }
});

function addSession(sessionData = null) {
    const index = sessionContainer.querySelectorAll('.session-item').length;
    const div = document.createElement('div');
    div.classList.add('session-item','border','rounded','p-3','mb-3');
    
    const selectedCourseId = sessionData ? sessionData.course_id : '';
    const selectedDay = sessionData ? sessionData.day : '';
    const startTime = sessionData ? sessionData.start_time : '';
    const endTime = sessionData ? sessionData.end_time : '';
    const room = sessionData ? sessionData.room : '';
    
    div.innerHTML = `
        <div class="mb-2">
            <label>Course Code</label>
            <select name="sessions[${index}][course_id]" class="form-control" required>
                <option value="">Select Course</option>
                ${instructorCourses.map(c => `<option value="${c.id}" ${c.id == selectedCourseId ? 'selected' : ''}>${c.class_code} | ${c.course_code} | ${c.course_name}</option>`).join('')}
            </select>
        </div>
        <div class="row">
            <div class="col-md-3">
                <label>Day</label>
                <select name="sessions[${index}][day]" class="form-control" required>
                    ${['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday']
                        .map(d => `<option value="${d}" ${d == selectedDay ? 'selected' : ''}>${d}</option>`).join('')}
                </select>
            </div>
            <div class="col-md-3">
                <label>Start Time</label>
                <input type="time" name="sessions[${index}][start_time]" value="${startTime}" class="form-control" required>
            </div>
            <div class="col-md-3">
                <label>End Time</label>
                <input type="time" name="sessions[${index}][end_time]" value="${endTime}" class="form-control" required>
            </div>
            <div class="col-md-3">
                <label>Room</label>
                <select name="sessions[${index}][room]" class="form-control" required>
                    ${['101','102','103','104']
                        .map(r => `<option value="${r}" ${r == room ? 'selected' : ''}>${r}</option>`).join('')}
                </select>
            </div>
        </div>
        <button type="button" class="btn btn-danger btn-sm mt-2 remove-session">Remove Session</button>
    `;
    sessionContainer.appendChild(div);
}

addSessionBtn.addEventListener('click', () => {
    addSession();
});

// Instructor search & dynamic courses
const searchInput = document.getElementById('instructorSearch');
const suggestionsBox = document.getElementById('suggestions');
const instructorIdInput = document.getElementById('instructor_id');

searchInput.addEventListener('input', async () => {
    const query = searchInput.value.trim();
    if (query.length < 2) return suggestionsBox.style.display = 'none';

    const res = await fetch(`/instructors/search-suggestions?query=${encodeURIComponent(query)}`);
    const data = await res.json();

    suggestionsBox.innerHTML = '';
    if (!data.length) return suggestionsBox.style.display = 'none';

    data.forEach(i => {
        const li = document.createElement('li');
        li.classList.add('list-group-item');
        li.textContent = `${i.first_name} ${i.last_name} (${i.employee_id})`;
        li.onclick = () => selectInstructor(i);
        suggestionsBox.appendChild(li);
    });
    suggestionsBox.style.display = 'block';
});

async function selectInstructor(instructor) {
    searchInput.value = `${instructor.first_name} ${instructor.last_name}`;
    instructorIdInput.value = instructor.id;
    suggestionsBox.style.display = 'none';

    // Fetch instructor's specific courses if needed, but keep all courses available
    try {
        const courseRes = await fetch(`/instructors/${instructor.id}/courses`);
        const instructorSpecificCourses = await courseRes.json();
        
        // Use instructor's courses if available, otherwise fall back to all courses
        instructorCourses = instructorSpecificCourses && instructorSpecificCourses.length > 0 
            ? instructorSpecificCourses 
            : allCourses;
    } catch (error) {
        // If there's an error fetching instructor courses, use all courses
        instructorCourses = allCourses;
    }

    updateAllCourseDropdowns();
}

function updateAllCourseDropdowns() {
    const courseSelects = document.querySelectorAll('select[name^="sessions"][name$="[course_id]"]');
    
    courseSelects.forEach(select => {
        const currentValue = select.value; // Remember the currently selected value
        
        // Clear all options except the first one
        while (select.options.length > 1) {
            select.remove(1);
        }
        
        // Add new options from instructorCourses
        instructorCourses.forEach(course => {
            const option = document.createElement('option');
            option.value = course.id;
            option.textContent = `${course.class_code} | ${course.course_code} | ${course.course_name}`;
            select.appendChild(option);
        });
        
        // Restore the selected value if it exists in the new courses
        if (currentValue && instructorCourses.some(c => c.id == currentValue)) {
            select.value = currentValue;
        } else {
            select.value = ''; // Reset if the previous selection is not available
        }
    });
}

// Initialize: Update dropdowns on page load with all courses
if (allCourses.length > 0) {
    instructorCourses = allCourses;
    updateAllCourseDropdowns();
}
</script>
@endsection