@extends('layout')

@section('title', 'Instructors')

@section('content')
@php
    $instructorCount = $instructors->count();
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
        background: #212529;
        color: #fff;
        z-index: 2;
    }

    table tbody tr:hover {
        background-color: #f9f9f9;
    }

    .table img {
        object-fit: cover;
        border-radius: 8px;
    }

    .alert-success {
        border-left: 5px solid #28a745;
    }

    .btn-sm {
        padding: 4px 8px;
        font-size: 0.85rem;
    }
    
    /* Added for better button spacing */
    .action-buttons {
        display: flex;
        gap: 10px;
        align-items: center;
    }
    
    .import-export-group {
        display: flex;
        gap: 15px;
        align-items: center;
    }
    
    .file-input-container {
        display: flex;
        gap: 10px;
        align-items: center;
    }
</style>

<div class="container" style="padding: 30px;">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <a href="{{ route('instructors.create') }}" class="btn btn-outline-primary">Add Instructor</a>

        <div class="import-export-group">
            <form action="{{ route('instructors.import') }}" method="POST" enctype="multipart/form-data" class="file-input-container">
                @csrf
                <input type="file" name="file" accept=".xlsx,.csv" required class="form-control" style="width: 250px;">
                <button type="submit" class="btn btn-success">Import Excel</button>
            </form>
            <a href="{{ route('instructors.export') }}" class="btn btn-secondary">Export Excel</a>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <h4 class="mb-3">Registered Instructors</h4>

    <div class="{{ $instructorCount > 10 ? 'scrollable-table' : '' }} table-responsive">
        <table class="table table-bordered align-middle text-center mb-0">
            <thead class="table-dark">
                <tr>
                    <th>Photo</th>
                    <th>Employee ID</th>
                    <th>Full Name</th>
                    <th>RFID UID</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($instructors as $inst)
                    <tr>
                        <td>
                            @if($inst->photo)
                                <img src="{{ asset('storage/' . $inst->photo) }}" width="60" height="60" class="rounded">
                            @else
                                <span class="text-muted">N/A</span>
                            @endif
                        </td>
                        <td>{{ $inst->employee_id }}</td>
                        <td>{{ $inst->last_name }}, {{ $inst->first_name }} {{ $inst->middle_initial }}</td>
                        <td>
                            @if($inst->rfid_uid)
                                <span class="badge bg-success">{{ $inst->rfid_uid }}</span>
                            @else
                                <span class="badge bg-warning text-dark">Not Registered</span>
                            @endif
                        </td>
                        <td class="action-buttons">
                            <a href="{{ route('instructors.registerRfid', $inst->id) }}" class="btn btn-sm btn-info">Register RFID</a>
                            <a href="{{ route('instructors.edit', $inst->id) }}" class="btn btn-sm btn-warning">Edit</a>

                            @if(!$inst->is_disabled)
                                <form action="{{ route('instructors.destroy', $inst->id) }}" method="POST" class="d-inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" onclick="return confirm('Disable this instructor?')" class="btn btn-sm btn-danger">Disable</button>
                                </form>
                            @else
                                <form action="{{ route('instructors.enable', $inst->id) }}" method="POST" class="d-inline">
                                    @csrf
                                    <button type="submit" onclick="return confirm('Enable this instructor?')" class="btn btn-sm btn-success">Enable</button>
                                </form>
                                <span class="badge bg-secondary">Disabled</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center">No instructors added yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection