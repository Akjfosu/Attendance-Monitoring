@extends('layout')

@section('title', 'Schedules')

@section('content')
@php
    $scheduleCount = $schedules->count();
@endphp

<style>
    .scrollable-table {
        max-height: 550px;
        overflow-y: auto;
        border: 1px solid #ddd;
        border-radius: 8px;
    }

    table thead th {
        position: sticky;
        top: 0;
        background: #343a40;
        color: #fff;
        z-index: 2;
    }

    table tbody tr:hover {
        background-color: #f8f9fa;
    }

    .table {
        border-radius: 8px;
        overflow: hidden;
    }

    .alert-success {
        border-left: 5px solid #28a745;
    }

    .badge {
        font-size: 0.85rem;
    }

    .btn-sm {
        padding: 4px 8px;
        font-size: 0.85rem;
    }
</style>

<div class="container mt-4">
    <h2 class="mb-4 fw-bold">Schedules</h2>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <a href="{{ route('schedules.assign.page') }}" class="btn btn-success mb-3">
        Add Schedule & Assign Instructors
    </a>

    <div class="{{ $scheduleCount > 10 ? 'scrollable-table' : '' }} table-responsive">
        <table class="table table-bordered align-middle text-center mb-0">
            <thead class="table-dark">
                <tr>
                    <th>Program</th>
                    <th>Instructor</th>
                    <th>Schedules (with Course Description)</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($schedules as $schedule)
                    <tr>
                        {{-- ✅ Program --}}
                        <td>{{ $schedule->program?->name ?? 'N/A' }}</td>

                        {{-- ✅ Instructors --}}
                        <td style="max-width: 180px;">
                            @if($schedule->instructors->count())
                                <div style="max-height: 80px; overflow-y: auto;">
                                    @foreach($schedule->instructors as $instructor)
                                        @php
                                            $name = $instructor->user?->name 
                                                ?? trim("{$instructor->first_name} {$instructor->last_name}");
                                        @endphp
                                        <span class="badge bg-primary text-light mb-1 d-block text-truncate" style="width: 100%;">
                                            {{ $name ?: 'Unnamed' }}
                                        </span>
                                    @endforeach
                                </div>
                            @else
                                <span class="text-muted">None</span>
                            @endif
                        </td>

                        {{-- ✅ Schedule + Course Description + Room + Class Code --}}
                        <td style="max-width: 320px; vertical-align: middle;">
                            @php
                                $rooms = $schedule->room ? explode(',', $schedule->room) : [];
                            @endphp

                            @if($schedule->sessions->count())
                                <div style="max-height: 150px; overflow-y: auto;">
                                    @foreach($schedule->sessions as $session)
                                        @php
                                            $blockName = $session->block 
                                                ?: ($session->course && $session->course->blocks->first() 
                                                    ? $session->course->blocks->first()->block 
                                                    : ($schedule->course && $schedule->course->blocks->first() 
                                                        ? $schedule->course->blocks->first()->block 
                                                        : 'N/A'));
                                        @endphp

                                        <div class="border rounded p-2 mb-2 bg-light text-start">
                                            {{-- Course Description --}}
                                            <span class="badge bg-primary text-light d-block mb-1">
                                                {{ $session->course?->course_name ?? 'Unknown Course' }}
                                            </span>

                                            {{-- Day & Time --}}
                                            <div class="fw-bold text-dark">
                                                {{ ucfirst($session->day) }}:
                                                {{ date('h:i A', strtotime($session->start_time)) }} -
                                                {{ date('h:i A', strtotime($session->end_time)) }}
                                            </div>

                                            {{-- Block --}}
                                            <span class="badge bg-info text-dark mt-1 d-block">
                                                Block: {{ $blockName }}
                                            </span>

                                            {{-- Room(s) --}}
                                            @if(count($rooms))
                                                @foreach($rooms as $room)
                                                    <span class="badge bg-secondary text-light d-block mt-1 text-truncate" style="width: 100%;">
                                                        Room: {{ trim($room) }}
                                                    </span>
                                                @endforeach
                                            @else
                                                <span class="text-muted d-block mt-1">Room: N/A</span>
                                            @endif

                                            {{-- Class Code --}}
                                            @if($session->course?->class_code)
                                                <span class="badge bg-success text-light d-block mt-1 text-truncate" style="width: 100%;">
                                                    Class Code: {{ $session->course->class_code }}
                                                </span>
                                            @else
                                                <span class="text-muted d-block mt-1">Class Code: N/A</span>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <span class="text-muted">No sessions</span>
                            @endif
                        </td>

                        {{-- ✅ Actions --}}
                        <td class="d-flex gap-1 justify-content-center">
                            <a href="{{ route('schedules.edit', $schedule->id) }}" class="btn btn-sm btn-warning">Edit</a>
                            <form action="{{ route('schedules.destroy', $schedule->id) }}" method="POST" onsubmit="return confirm('Delete this schedule?')">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-danger btn-sm">Delete</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="text-muted">No schedules found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection