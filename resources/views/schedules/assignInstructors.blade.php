@extends('layout')

@section('content')
<div class="container mt-4">
    <h3>Assign Instructor Schedule</h3>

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
        <input type="text" id="instructorSearch" class="form-control" placeholder="Type instructor name or employee ID">
        <ul id="suggestions" class="list-group mt-2 position-absolute w-100" style="display:none; z-index:10;"></ul>
    </div>

    <form id="assignForm" method="POST" action="{{ route('schedules.store') }}">
        @csrf
        <input type="hidden" name="instructor_id" id="instructor_id">

        <!-- Program -->
        <div class="mb-3">
            <label>Program</label>
            <select name="program_id" class="form-control" required>
                <option value="">Select a Program</option>
                @foreach($programs as $program)
                    <option value="{{ $program->id }}">{{ $program->name }}</option>
                @endforeach
            </select>
        </div>

        <!-- Session Schedule -->
        <h5>Session Schedule</h5>
        <div id="sessionContainer"></div>

        <div class="d-flex justify-content-between mt-3">
            <button type="button" id="addSession" class="btn btn-secondary" disabled>Add Session</button>
            <button class="btn btn-primary" id="saveBtn" disabled>Save Schedule</button>
        </div>
    </form>

    <!-- Preview Table -->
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
                <tr><td colspan="7" class="text-center">No data</td></tr>
            </tbody>
        </table>
    </div>
</div>

<script>
const searchInput = document.getElementById('instructorSearch');
const suggestionsBox = document.getElementById('suggestions');
const instructorIdInput = document.getElementById('instructor_id');
const sessionContainer = document.getElementById('sessionContainer');
const scheduleTableBody = document.getElementById('scheduleTableBody');
const addSessionBtn = document.getElementById('addSession');
const saveBtn = document.getElementById('saveBtn');

let instructorCourses = [];
let usedCourseIds = [];

// Fetch used courses initially
async function fetchUsedCourses() {
    const res = await fetch('/schedules/used-courses');
    usedCourseIds = await res.json();
}

// Add session row
function addSession(sessionData = null) {
    if (!instructorCourses.length) return alert('Please select an instructor first.');

    const index = sessionContainer.querySelectorAll('.session-item').length;
    const div = document.createElement('div');
    div.classList.add('session-item', 'border', 'rounded', 'p-3', 'mb-3');

    const selectedCourseId = sessionData ? sessionData.course_id : '';
    const selectedDay = sessionData ? sessionData.day : '';
    const startTime = sessionData ? sessionData.start_time : '';
    const endTime = sessionData ? sessionData.end_time : '';
    const room = sessionData ? sessionData.room : '';

    // Filter courses to exclude already used ones
    const availableCourses = instructorCourses.filter(c => !usedCourseIds.includes(c.id) || c.id == selectedCourseId);

    div.innerHTML = `
        <div class="mb-2">
            <label>Course Code</label>
            <select name="sessions[${index}][course_id]" class="form-control" required>
                <option value="">Select a Course</option>
                ${availableCourses.map(c => `<option value="${c.id}" ${c.id == selectedCourseId ? 'selected' : ''}>${c.class_code} | ${c.course_code} | ${c.course_name}</option>`).join('')}
            </select>
        </div>
        <div class="row">
            <div class="col-md-3">
                <label>Day</label>
                <select name="sessions[${index}][day]" class="form-control" required>
                    ${['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'].map(d => `<option value="${d}" ${d == selectedDay ? 'selected' : ''}>${d}</option>`).join('')}
                </select>
            </div>
            <div class="col-md-3"><label>Start Time</label><input type="time" name="sessions[${index}][start_time]" class="form-control" value="${startTime}" required></div>
            <div class="col-md-3"><label>End Time</label><input type="time" name="sessions[${index}][end_time]" class="form-control" value="${endTime}" required></div>
            <div class="col-md-3">
                <label>Room</label>
                <select name="sessions[${index}][room]" class="form-control" required>
                    ${['101'].map(r => `<option value="${r}" ${r == room ? 'selected' : ''}>${r}</option>`).join('')}
                </select>
            </div>
        </div>
        <button type="button" class="btn btn-danger btn-sm mt-2 remove-session">Remove Session</button>
    `;
    sessionContainer.appendChild(div);
}

// Remove session
document.addEventListener('click', e => {
    if (e.target.classList.contains('remove-session')) {
        e.target.closest('.session-item').remove();
    }
});

// Add session button
addSessionBtn.addEventListener('click', () => addSession());

// Instructor search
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

// Select instructor
async function selectInstructor(instructor) {
    searchInput.value = `${instructor.first_name} ${instructor.last_name}`;
    instructorIdInput.value = instructor.id;
    suggestionsBox.style.display = 'none';

    // Fetch courses and used courses
    const courseRes = await fetch(`/instructors/${instructor.id}/courses`);
    instructorCourses = await courseRes.json();
    await fetchUsedCourses();

    addSessionBtn.disabled = false;
    saveBtn.disabled = false;

    // Fetch instructor schedules
    const scheduleRes = await fetch(`/schedules/instructor/${instructor.id}`);
    const schedules = await scheduleRes.json();

    sessionContainer.innerHTML = '';
    scheduleTableBody.innerHTML = '';

    if (schedules.length) {
        schedules.forEach(s => addSession(s));

        schedules.forEach(s => {
            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td>${s.course_code}</td>
                <td>${s.program_name}</td>
                <td>${s.day}</td>
                <td>${s.start_time}</td>
                <td>${s.end_time}</td>
                <td>${s.room}</td>
                <td>${s.block}</td>
            `;
            scheduleTableBody.appendChild(tr);
        });
    } else {
        addSession();
        scheduleTableBody.innerHTML = '<tr><td colspan="7" class="text-center">No data</td></tr>';
    }
}
</script>
@endsection
