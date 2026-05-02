@extends('layout')

@section('content')
<div class="container">
    <h2>Schedule Calendar</h2>
    <a href="{{ route('schedules.create') }}" class="btn btn-primary mb-3">Add Schedule</a>
    <a href="{{ route('schedules.index') }}" class="btn btn-secondary mb-3">View Table</a>

    <div id="calendar"></div>
</div>

<!-- FullCalendar CSS/JS -->
<link href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/main.min.css" rel="stylesheet" />
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/main.min.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var calendarEl = document.getElementById('calendar');

    var calendar = new FullCalendar.Calendar(calendarEl, {
        initialView: 'timeGridWeek',
        slotMinTime: "07:00:00",
        slotMaxTime: "21:00:00",
        events: "{{ route('calendar.events') }}",
        editable: false,
        selectable: false,
        eventClick: function(info) {
            alert('Schedule: ' + info.event.title);
        }
    });

    calendar.render();
});
</script>
@endsection
