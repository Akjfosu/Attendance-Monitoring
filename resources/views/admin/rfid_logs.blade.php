@extends('layout')

@section('title', 'Register Students Logs')

@section('content')
<div class="container mt-4">
    <h2>RFID Register Logs</h2>

    <!-- Filter by Instructor -->
    <form method="GET" action="{{ route('admin.rfid.logs') }}" class="mb-3">
        <select name="instructor_id" class="form-select d-inline w-auto">
            <option value="">All Instructors</option>
            @foreach($instructors as $instr)
                <option value="{{ $instr->id }}" {{ ($instr->id ?? '') == ($instructorFilter ?? '') ? 'selected' : '' }}>
                    {{ $instr->last_name }}, {{ $instr->first_name }}
                </option>
            @endforeach
        </select>
        <button type="submit" class="btn btn-primary btn-sm">Filter</button>
    </form>

    <!-- Logs Table -->
    <table class="table table-bordered mt-3">
        <thead>
            <tr>
                <th>Student ID</th>
                <th>Full Name</th>
                <th>Registered By</th>
                <th>Time Registered</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($students as $student)
                <tr>
                    <td>{{ $student->student_id }}</td>
                    <td>{{ $student->last_name }}, {{ $student->first_name }} {{ $student->middle_name }}</td>
                    <td>
                        @if($student->registeredByInstructor)
                            {{ $student->registeredByInstructor->last_name }}, {{ $student->registeredByInstructor->first_name }} (Instructor)
                        @elseif(is_null($student->registered_by))
                            Admin
                        @else
                            N/A
                        @endif
                    </td>
                    <td>
                        @if($student->rfid_uid && $student->rfid_registered_at)
                            {{ \Carbon\Carbon::parse($student->rfid_registered_at)->timezone('Asia/Manila')->format('Y-m-d H:i:s') }}
                        @else
                            N/A
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="text-center">No registered students found.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
