@extends('layout')

@section('content')
<div class="container mt-4">
    <h3 class="fw-bold mb-4">Register RFID for Instructor</h3>

    <div class="card p-4 shadow-sm">
        <p><strong>Name:</strong> {{ $instructor->last_name }}, {{ $instructor->first_name }} {{ $instructor->middle_initial }}</p>
        <p><strong>Employee ID:</strong> {{ $instructor->employee_id }}</p>

        <form method="POST" action="{{ route('instructors.saveRfid', $instructor->id) }}">
            @csrf
            <div class="form-group mb-3">
                <label for="rfid_uid">RFID UID</label>
                <input type="text" name="rfid_uid" id="rfid_uid" class="form-control" placeholder="Enter or scan RFID" required>
                @error('rfid_uid') 
                    <span class="text-danger">{{ $message }}</span> 
                @enderror
            </div>

            <div class="d-flex justify-content-between">
                <a href="{{ route('instructors.index') }}" class="btn btn-secondary">Back</a>
                <button type="submit" class="btn btn-primary">Save RFID</button>
            </div>
        </form>
    </div>
</div>
@endsection
