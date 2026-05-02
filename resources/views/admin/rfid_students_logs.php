@extends('layout')

@section('content')
<h2>RFID Logs</h2>

<form method="GET" action="{{ route('admin.rfid.logs') }}">
    <input type="date" name="date" value="{{ $dateFilter ?? '' }}">
    <select name="instructor_id">
        <option value="">All Instructors</option>
        @foreach($instructors as $instr)
            <option value="{{ $instr->id }}" {{ ($instr->id ?? '') == ($instructorFilter ?? '') ? 'selected' : '' }}>
                {{ $instr->employee_id }} - {{ $instr->last_name }}, {{ $instr->first_name }}
            </option>
        @endforeach
    </select>
    <button type="submit">Filter</button>
</form>

<table>
    <thead>
        <tr>
            <th>Time In</th>
            <th>Time Out</th>
            <th>Student Name</th>
            <th>Instructor Name</th>
            <th>Course</th>
        </tr>
    </thead>
    <tbody>
        @foreach($logs as $log)
        <tr>
            <td>{{ $log->time_in }}</td>
            <td>{{ $log->time_out ?? '-' }}</td>
            <td>
                {{ $log->student->last_name ?? 'N/A' }}, {{ $log->student->first_name ?? '' }}
            </td>
            <td>
                {{ $log->instructor->last_name ?? 'N/A' }}, {{ $log->instructor->first_name ?? '' }}
            </td>
            <td>{{ $log->schedule->sessions->first()->course->course_name ?? 'N/A' }}</td>
        </tr>
        @endforeach
    </tbody>
</table>

@endsection
