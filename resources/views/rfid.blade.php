<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>RFID Scan</title>
<style>
    /* ====== Your CSS ====== */
    body {
        font-family: Arial, sans-serif;
        background: linear-gradient(135deg, #1f1c2c, #3a2f4d);
        background-size: cover;
        background-attachment: fixed;
        margin: 0;
        padding: 0;
        display: flex;
        min-height: 100vh;
        color: #e6e6e6;
    }

    .sidebar {
        width: 30%;
        background: rgba(25, 25, 35, 0.6);
        backdrop-filter: blur(10px);
        padding: 20px;
        overflow-y: auto;
        display: flex;
        flex-direction: column;
    }

    .sidebar h2 {
        text-align: center;
        font-size: 1.5em;
        margin-bottom: 15px;
        color: #ffd369;
        position: sticky;
        top: 0;
        background: rgba(25, 25, 35, 0.9);
        padding: 10px;
        margin: -10px -10px 15px -10px;
        z-index: 10;
    }

    .schedule-info {
        background: rgba(255, 211, 105, 0.1);
        border: 1px solid #ffd369;
        border-radius: 8px;
        padding: 10px;
        margin-bottom: 15px;
        text-align: center;
        position: sticky;
        top: 60px;
        z-index: 5;
    }

    .schedule-info .course-name {
        font-weight: bold;
        color: #ffd369;
        font-size: 1.1em;
    }

    .schedule-info .schedule-time {
        font-size: 0.9em;
        color: #e6e6e6;
    }

    .logs-container {
        flex: 1;
        overflow-y: auto;
        max-height: calc(100vh - 200px);
        padding-right: 5px;
    }

    .logs-container::-webkit-scrollbar {
        width: 6px;
    }

    .logs-container::-webkit-scrollbar-track {
        background: rgba(255, 255, 255, 0.1);
        border-radius: 3px;
    }

    .logs-container::-webkit-scrollbar-thumb {
        background: #ffd369;
        border-radius: 3px;
    }

    .logs-container::-webkit-scrollbar-thumb:hover {
        background: #ffb829;
    }

    .log-card {
        display: flex;
        align-items: center;
        background: rgba(255, 255, 255, 0.08);
        padding: 12px;
        border-radius: 10px;
        margin-bottom: 10px;
        box-shadow: 0 3px 6px rgba(0,0,0,0.4);
        transition: transform 0.2s ease, background 0.2s ease;
    }

    .log-card:hover {
        transform: translateY(-2px);
        background: rgba(255, 255, 255, 0.12);
    }

    .log-card img {
        width: 50px;
        height: 50px;
        border-radius: 50%;
        object-fit: cover;
        margin-right: 12px;
        border: 2px solid #ffd369;
        flex-shrink: 0;
    }

    .log-card-content {
        flex: 1;
        min-width: 0;
    }

    .log-card strong {
        color: #ffd369;
        display: block;
        margin-bottom: 4px;
        font-size: 0.95em;
    }

    .log-card small {
        color: #e6e6e6;
        font-size: 0.85em;
        line-height: 1.4;
    }

    .log-card .time-info {
        margin-top: 4px;
        font-size: 0.8em;
        color: #ccc;
    }

    .log-card .status-active {
        color: #90ee90;
        font-weight: bold;
    }

    .log-card .status-completed {
        color: #ffd369;
    }

    .main {
        width: 70%;
        display: flex;
        flex-direction: column;
        justify-content: center;
        align-items: center;
        padding: 20px;
    }

    h1 {
        font-size: 2.5em;
        color: #f5f5f5;
        margin-bottom: 25px;
        text-shadow: 0 2px 8px rgba(0, 0, 0, 0.5);
    }

    form {
        display: flex;
        flex-direction: column;
        align-items: center;
        background: rgba(255, 255, 255, 0.06);
        backdrop-filter: blur(12px);
        padding: 25px;
        border-radius: 15px;
        box-shadow: 0 8px 25px rgba(0, 0, 0, 0.4);
        width: 100%;
        max-width: 360px;
        margin-bottom: 30px;
        border: 1px solid rgba(255, 255, 255, 0.1);
    }

    input[type="text"] {
        padding: 12px;
        font-size: 1.1em;
        width: 100%;
        border: none;
        border-radius: 8px;
        margin-bottom: 15px;
        outline: none;
        background: rgba(255, 255, 255, 0.85);
        transition: all 0.3s ease;
        color: #333;
    }

    input[type="text"]:focus {
        background: rgba(255, 255, 255, 1);
        box-shadow: 0 0 10px rgba(255, 211, 105, 0.7);
    }

    button {
        padding: 12px;
        background: linear-gradient(135deg, #ffd369, #ff7b54);
        color: #222;
        font-weight: bold;
        border: none;
        border-radius: 8px;
        font-size: 1.1em;
        cursor: pointer;
        transition: all 0.3s ease;
        width: 100%;
    }

    button:hover {
        background: linear-gradient(135deg, #ff7b54, #ffd369);
        transform: translateY(-2px);
    }

    button:disabled {
        background: #777;
        cursor: not-allowed;
        color: #ccc;
    }

    #countdown {
        font-size: 18px;
        margin-top: 20px;
        font-weight: bold;
        text-shadow: 0 1px 4px rgba(0, 0, 0, 0.6);
        color: #ffd369;
    }

    .session-message {
        font-size: 1.1em;
        padding: 10px;
        border-radius: 10px;
        margin-bottom: 15px;
        text-align: center;
    }

    .success {
        background: rgba(40, 167, 69, 0.2);
        border: 1px solid rgba(40, 167, 69, 0.5);
    }

    .error {
        background: rgba(220, 53, 69, 0.2);
        border: 1px solid rgba(220, 53, 69, 0.5);
    }

    .current-scan {
        background: rgba(255, 255, 255, 0.1);
        backdrop-filter: blur(12px);
        padding: 25px;
        border-radius: 15px;
        margin-bottom: 25px;
        width: 100%;
        max-width: 400px;
        border: 2px solid #ffd369;
        text-align: center;
        animation: fadeIn 0.5s ease-in-out;
    }

    .current-scan h3 {
        color: #ffd369;
        margin-bottom: 15px;
        font-size: 1.4em;
        border-bottom: 1px solid #ffd369;
        padding-bottom: 8px;
    }

    .current-user {
        display: flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 15px;
    }

    .current-user img {
        width: 70px;
        height: 70px;
        border-radius: 50%;
        object-fit: cover;
        margin-right: 15px;
        border: 3px solid #ffd369;
    }

    .user-info {
        text-align: left;
    }

    .user-info strong {
        color: #ffd369;
        display: block;
        font-size: 1.2em;
        margin-bottom: 5px;
    }

    .user-details {
        color: #e6e6e6;
        font-size: 0.95em;
        line-height: 1.4;
    }

    .scan-time {
        color: #ffd369;
        font-size: 1em;
        margin-top: 10px;
        font-weight: bold;
    }

    .scan-status {
        padding: 8px 15px;
        border-radius: 20px;
        font-weight: bold;
        font-size: 0.9em;
        display: inline-block;
        margin-top: 10px;
    }

    .status-success {
        background: rgba(40, 167, 69, 0.3);
        color: #90ee90;
    }

    .status-timeout {
        background: rgba(255, 193, 7, 0.3);
        color: #ffd369;
    }

    .status-error {
        background: rgba(220, 53, 69, 0.3);
        color: #ff9aa2;
    }

    .instruction {
        color: #ffd369;
        font-style: italic;
        margin-top: 10px;
        font-size: 0.9em;
    }

    .no-schedule {
        text-align: center;
        padding: 20px;
        color: #ff9aa2;
        font-style: italic;
    }

    .no-scans {
        text-align: center;
        padding: 30px 20px;
        color: #ccc;
        font-style: italic;
    }

    .scans-count {
        text-align: center;
        font-size: 0.9em;
        color: #ffd369;
        margin-bottom: 10px;
        font-style: italic;
    }

    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(-10px); }
        to { opacity: 1; transform: translateY(0); }
    }

    @media (max-width: 768px) {
        body {
            flex-direction: column;
        }

        .sidebar,
        .main {
            width: 100%;
        }

        .logs-container {
            max-height: 300px;
        }
    }
</style>
</head>
<body>

<div class="sidebar">
    <h2>Recent Scans</h2>

    @if(isset($currentSchedule) && $currentSchedule)
        <div class="schedule-info">
            <div class="course-name">
                {{ $currentSchedule->sessions->first()->course->course_name ?? 'Current Lab' }}
            </div>
            <div class="schedule-time">
                {{ \Carbon\Carbon::now('Asia/Manila')->format('l') }} • 
                {{ \Carbon\Carbon::now('Asia/Manila')->format('h:i A') }}
            </div>
        </div>
    @else
        <div class="no-schedule">No active session at this time.</div>
    @endif

    <div class="logs-container">
        @if($recentLogs->isEmpty())
            <div class="no-scans">
                <p>No scans yet for the current session.</p>
            </div>
        @else
            <div class="scans-count">Showing {{ $recentLogs->count() }} scans</div>

        @foreach($recentLogs as $log)
            @php
                $user = $log->instructor ?? $log->student;
                $isInstructor = isset($log->instructor);
                $photo = $user->photo ?? null;
                $lastName = $user->last_name ?? 'Unknown';
                $firstName = $user->first_name ?? '';
                $middle = $user->middle_initial ?? '';
                $id = $isInstructor ? '' : ($log->student->student_id ?? '');
            @endphp

            <div class="log-card">
                <img src="{{ $photo ? asset('storage/' . $photo) : asset('images/default_images.png') }}" alt="User Photo">

                <div class="log-card-content">
                    <strong>
                        @if($isInstructor)
                            Instructor: {{ $lastName }}, {{ $firstName }} {{ $middle ? strtoupper($middle) . '.' : '' }}
                        @else
                            Student: {{ $lastName }}, {{ $firstName }} {{ $middle ? strtoupper($middle) . '.' : '' }}
                        @endif
                    </strong>

                    @if(!$isInstructor)
                        <small><strong>ID:</strong> {{ $id }}</small>
                    @endif

                    <div class="time-info">
                        Time In: {{ \Carbon\Carbon::parse($log->time_in)->format('h:i A') }}
                        @if($log->time_out)
                            • Time Out: {{ \Carbon\Carbon::parse($log->time_out)->format('h:i A') }}
                            <span class="status-completed">✓ Completed</span>
                        @else
                            <span class="status-active">● Active</span>
                        @endif
                    </div>
                </div>
            </div>
        @endforeach

        @endif
    </div>
</div>


<div class="main">
    @if(session('success'))
        <div class="session-message success">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="session-message error">{{ session('error') }}</div>
    @endif

    <h1>RFID Scanner</h1>

    @if(session('current_scan'))
        <div class="current-scan">
            <h3>Your Information</h3>
            <div class="current-user">
                <img src="{{ session('current_scan_photo') ? asset('storage/' . session('current_scan_photo')) : asset('images/default_images.png') }}" alt="User Photo">
                <div class="user-info">
                    <strong>{{ session('current_scan_name') }}</strong>
                    <div class="user-details">
                        @if(session('current_scan_type') === 'instructor')
                            <div>Instructor</div>
                        @else
                            <div>Student ID: {{ session('current_scan_student_id') ?? 'N/A' }}</div>
                        @endif
                        <div>Course: {{ session('current_scan_course') ?? 'N/A' }}</div>
                    </div>
                </div>
            </div>
            <div class="scan-time">{{ session('current_scan_action') }} at {{ session('current_scan_time') }}</div>
            <div class="scan-status {{ session('current_scan_status_class') }}">
                {{ session('current_scan_status_text') }}
            </div>
        </div>
    @endif

    <form method="POST" action="{{ route('rfid.store') }}" id="rfidForm">
        @csrf
        <input type="text" name="rfid" id="rfidInput" autofocus placeholder="Scan your RFID card here">
        <button type="submit" id="submitButton" disabled>Submit</button>
    </form>

    <div id="countdown"></div>
</div>

<script>
const rfidInput = document.getElementById('rfidInput');
const submitButton = document.getElementById('submitButton');
const form = document.getElementById('rfidForm');
const countdownEl = document.getElementById('countdown');

@if(session('last_instructor_scan'))
    countdownEl.innerText = "✅ Instructor session active.";
    submitButton.disabled = false;
@else
    countdownEl.innerText = "";
    submitButton.disabled = true;
@endif

rfidInput.addEventListener('input', () => {
    if (rfidInput.value.length >= 10) {
        setTimeout(() => {
            form.submit();
            rfidInput.value = "";
        }, 200);
    }
});

document.addEventListener('DOMContentLoaded', function() {
    @if(session('current_scan'))
        const id = "{{ session('current_scan_id') }}";
        const url = `http://192.168.137.35/ul?id=${id}`;
        const popup = window.open(url, '_blank');
        if (popup) popup.close();
    @endif
});

function keepFocus() {
    if (document.activeElement !== rfidInput) rfidInput.focus();
}
setInterval(keepFocus, 200);
window.addEventListener('load', () => rfidInput.focus());
</script>

</body>
</html>
