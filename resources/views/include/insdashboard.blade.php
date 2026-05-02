@extends('inslayout')
@section('title', 'Instructor Dashboard')

@section('content')
<div class="container-fluid">
    <div class="welcome-message">
        <h2>Welcome, {{ auth()->user()->name }}!</h2>
        <p>You are logged in as an instructor.</p>
    </div>
    
    <!-- Instructor Dashboard Content -->
    <div class="row mt-4">
        <div class="col-md-4">
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title">Register RFID</h5>
                    <p class="card-text">Register students' RFID cards for attendance tracking.</p>
                    <a href="{{ route('register.index') }}" class="btn btn-primary">Go to Registration</a>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title">View Attendance</h5>
                    <p class="card-text">Check and manage student attendance records.</p>
                    <a href="{{ route('attendance') }}" class="btn btn-primary">View Attendance</a>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title">Reports</h5>
                    <p class="card-text">Generate attendance reports and analytics.</p>
                    <a href="#" class="btn btn-primary">Generate Reports</a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection