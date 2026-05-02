@extends('layout')

@section('title', 'Admin Dashboard')

@section('content')
<div class="container mt-4">
    <!-- Dashboard Header with Default Photo -->
    <div class="row align-items-center mb-4">
        <div class="col-md-2 text-center">
            <!-- Default Photo for All Admins -->
            <img src="{{ asset('images/default_images.png') }}"
                 alt="{{ auth()->user()->name }}" 
                 class="img-fluid rounded-circle" 
                 style="width: 100px; height: 100px; object-fit: cover; border: 3px solid #dee2e6;">
            <div class="mt-1 small text-muted">
                {{ ucfirst(auth()->user()->role) }}
            </div>
        </div>
        <div class="col-md-10">
            <h2>Admin Dashboard</h2>
            <p class="mb-0">Welcome, {{ auth()->user()->name }}!</p>
            <small class="text-muted">{{ ucfirst(auth()->user()->role) }}</small>
        </div>
    </div>
    
    <!-- Action Cards -->
    <div class="row">
        @if(Auth::user()->role === 'super_admin')
        <div class="col-md-4 mb-3">
            <div class="card">
                <div class="card-body text-center">
                    <h5 class="card-title">Manage Accounts</h5>
                    <p class="card-text">Manage user accounts and permissions</p>
                    <a href="{{ route('superadmin.manage') }}" class="btn btn-primary">Go to Manage Accounts</a>
                </div>
            </div>
        </div>
        @endif

        @if(in_array(strtolower(str_replace([' ', '_'], '', Auth::user()->role)), ['admin', 'superadmin']))
        <div class="col-md-4 mb-3">
            <div class="card">
                <div class="card-body text-center">
                    <h5 class="card-title">Students RFID Logs</h5>
                    <p class="card-text">View and manage RFID registration logs</p>
                    <a href="{{ route('admin.rfid.logs') }}" class="btn btn-info">Go to RFID Logs</a>
                </div>
            </div>
        </div>
        @endif
    </div>
</div>
@endsection