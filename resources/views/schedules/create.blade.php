@extends('layout')

@section('content')
<div class="container mt-4">
    <h3>Create Schedule</h3>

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

    <form id="assignForm" method="POST" action="{{ route('schedules.store') }}">
        @csrf
        <!-- REMOVED: instructor_id hidden field since we don't need instructor -->

        <!-- Program -->
        <div class="mb-3">
            <label>Program</label>
            <select name="program_id" id="programSelect" class="form-control" required>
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

    <!-- Preview -->
    <div class="mt-5">
        <h5>Schedule Preview</h5>
        <table class="table table-bordered mt-2">
            <thead>
                <tr>
                    <th>Class Code</th>
                    <th>Program</th>
                    <th>Day</th>
                    <th>Start</th>
                    <th>End</th>
                    <th>Room</th>
                </tr>
            </thead>
            <tbody id="scheduleTableBody">
                <tr><td colspan="6" class="text-center">No data</td></tr>
            </tbody>
        </table>
    </div>
</div>

<script>
const programSelect = document.getElementById('programSelect');
const sessionContainer = document.getElementById('sessionContainer');
const scheduleTableBody = document.getElementById('scheduleTableBody');
const addSessionBtn = document.getElementById('addSession');
const saveBtn = document.getElementById('saveBtn');
let availableCourses = @json($courses);

// Enable form when program is selected
programSelect.addEventListener('change', function() {
    const programId = this.value;
    
    if (programId) {
        addSessionBtn.disabled = false;
        saveBtn.disabled = false;
        
        // Clear existing sessions
        sessionContainer.innerHTML = '';
        
        // Load courses for this program
        loadProgramCourses(programId);
        
        // Add first session
        addSession();
    } else {
        addSessionBtn.disabled = true;
        saveBtn.disabled = true;
        sessionContainer.innerHTML = '';
    }
});

async function loadProgramCourses(programId) {
    try {
        const res = await fetch(`/programs/${programId}/courses`);
        availableCourses = await res.json();
    } catch (error) {
        console.error('Error loading program courses:', error);
        availableCourses = @json($courses); // Fallback to original courses
    }
}

function addSession() {
    const index = sessionContainer.querySelectorAll('.session-item').length;
    const div = document.createElement('div');
    div.classList.add('session-item', 'border', 'rounded', 'p-3', 'mb-3');
    
    div.innerHTML = `
        <div class="mb-2">
            <label>Course</label>
            <select name="sessions[${index}][course_id]" class="form-control course-select" required>
                <option value="">Select a Course</option>
                ${availableCourses.map(c => `<option value="${c.id}" data-class-code="${c.class_code || ''}">${c.class_code} - ${c.course_name}</option>`).join('')}
            </select>
        </div>
        <div class="row">
            <div class="col-md-2">
                <label>Day</label>
                <select name="sessions[${index}][day]" class="form-control" required>
                    ${['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'].map(d => `<option value="${d}">${d}</option>`).join('')}
                </select>
            </div>
            <div class="col-md-2">
                <label>Start Time</label>
                <input type="time" name="sessions[${index}][start_time]" class="form-control" required>
            </div>
            <div class="col-md-2">
                <label>End Time</label>
                <input type="time" name="sessions[${index}][end_time]" class="form-control" required>
            </div>
            <div class="col-md-3">
                <label>Room</label>
                <select name="sessions[${index}][room]" class="form-control" required>
                    ${['101', '102', '103', '201', '202', '203', 'Lab 1', 'Lab 2', 'Auditorium'].map(r => `<option value="${r}">${r}</option>`).join('')}
                </select>
            </div>
            <div class="col-md-3">
                <label>Class Code</label>
                <input type="text" name="sessions[${index}][class_code]" class="form-control class-code-input" readonly required>
            </div>
        </div>
        <button type="button" class="btn btn-danger btn-sm mt-2 remove-session">Remove Session</button>
    `;
    sessionContainer.appendChild(div);

    // Add event listener to sync class code when course changes
    const courseSelect = div.querySelector('.course-select');
    const classCodeInput = div.querySelector('.class-code-input');
    
    courseSelect.addEventListener('change', function() {
        const selectedOption = this.options[this.selectedIndex];
        const classCode = selectedOption.getAttribute('data-class-code');
        
        // Auto-fill the class code input when course is selected
        if (classCode) {
            classCodeInput.value = classCode;
        } else {
            classCodeInput.value = ''; // Clear if no class code
        }
    });
}

// Event Delegation for remove session
document.addEventListener('click', e => {
    if (e.target.classList.contains('remove-session')) {
        e.target.closest('.session-item').remove();
    }
});

addSessionBtn.addEventListener('click', addSession);
</script>
@endsection