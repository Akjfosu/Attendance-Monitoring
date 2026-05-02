@extends('layout')

@section('title', 'Assign Instructors')

@section('content')
<div class="container mt-4">
    <h2 class="mb-4">Assign Instructors to Schedule</h2>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <div class="card mb-4">
        <div class="card-header">
            <h5>Schedule Details</h5>
        </div>
        <div class="card-body">
            <p><strong>Program:</strong> {{ $schedule->program?->name ?? 'N/A' }}</p>
            <p><strong>Course:</strong> {{ $schedule->course?->course_name ?? 'N/A' }}</p>
            
            @if($schedule->sessions->count())
                <p><strong>Sessions:</strong></p>
                @foreach($schedule->sessions as $session)
                    <div class="border rounded p-2 mb-2">
                        <strong>{{ ucfirst($session->day) }}:</strong> 
                        {{ date('h:i A', strtotime($session->start_time)) }} - 
                        {{ date('h:i A', strtotime($session->end_time)) }}
                        <br>
                        <strong>Room:</strong> {{ $session->room ?? 'N/A' }}
                        <br>
                        <strong>Class Code:</strong> {{ $session->block ?? 'N/A' }}
                    </div>
                @endforeach
            @endif
        </div>
    </div>

    <form action="{{ route('schedules.assign', $schedule->id) }}" method="POST">
        @csrf
        
        <div class="card">
            <div class="card-header">
                <h5>Select Instructors</h5>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <label class="form-label">Assign Instructors:</label>
                    <div style="max-height: 300px; overflow-y: auto; border: 1px solid #ddd; padding: 10px; border-radius: 5px;">
                        @foreach($instructors as $instructor)
                            @php
                                $name = $instructor->user?->name 
                                    ?? trim("{$instructor->first_name} {$instructor->last_name}")
                                    ?? 'Unnamed Instructor';
                            @endphp
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" 
                                       name="instructor_ids[]" 
                                       value="{{ $instructor->id }}"
                                       id="instructor_{{ $instructor->id }}"
                                       {{ $schedule->instructors->contains($instructor->id) ? 'checked' : '' }}>
                                <label class="form-check-label" for="instructor_{{ $instructor->id }}">
                                    {{ $name }} 
                                    @if($instructor->email)
                                        ({{ $instructor->email }})
                                    @endif
                                </label>
                            </div>
                        @endforeach
                    </div>
                    @error('instructor_ids')
                        <div class="text-danger">{{ $message }}</div>
                    @enderror
                </div>
                
                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-success">Assign Instructors</button>
                    <a href="{{ route('schedules.index') }}" class="btn btn-secondary">Cancel</a>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection