@extends('layout')

@section('content')
@php
    $courseCount = $courses->count();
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

    .alert-success {
        border-left: 5px solid #28a745;
    }

    .alert-danger {
        border-left: 5px solid #dc3545;
    }

    table td, table th {
        vertical-align: middle !important;
    }

    .btn-sm {
        padding: 4px 8px;
        font-size: 0.85rem;
    }
    
    /* Added for consistent spacing */
    .import-export-group {
        display: flex;
        gap: 15px;
        align-items: center;
    }
    
    .action-buttons {
        display: flex;
        gap: 8px;
        flex-wrap: wrap;
    }
</style>

<div class="container" style="padding: 30px;">
    {{-- Success and Error Messages --}}
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show mb-3">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show mb-3">
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- Add, Import, Export Buttons --}}
    <div class="d-flex justify-content-between align-items-center mb-4">
        <a href="{{ route('courses.create') }}" class="btn btn-outline-primary">Add Course</a>
        
        <div class="import-export-group">
            <form action="{{ route('courses.import') }}" method="POST" enctype="multipart/form-data" class="d-flex align-items-center gap-2">
                @csrf
                <input type="file" name="file" accept=".xlsx,.xls" class="form-control" style="width: 250px;" required>
                <button type="submit" class="btn btn-success">Import Excel</button>
            </form>
            <a href="{{ route('courses.export') }}" class="btn btn-secondary">Export Excel</a>
        </div>
    </div>

    <h4 class="mb-3">Registered Courses</h4>

    {{-- Courses Table --}}
    <div class="{{ $courseCount > 5 ? 'scrollable-table' : '' }} table-responsive">
        <table class="table table-bordered align-middle mb-0">
            <thead class="table-dark">
                <tr>
                    <th>Class Code</th>
                    <th>Course Code</th>
                    <th>Course Description</th>
                    <th>Time Limit (hrs)</th>
                    <th>Block</th>
                    <th style="width:200px;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($courses as $course)
                    <tr>
                        <td>{{ $course->class_code ?? '-' }}</td>
                        <td>{{ $course->course_code }}</td>
                        <td>{{ $course->course_name }}</td>
                        <td>{{ $course->time_limit ?: '-' }}</td>
                        <td>{{ $course->blocks->count() ? $course->blocks->pluck('block')->join(', ') : '-' }}</td>
                        <td>
                            <div class="action-buttons">
                                <a href="{{ route('courses.assignBlockPage', $course->id) }}" class="btn btn-sm btn-info">Assign Block</a>
                                <a href="{{ route('courses.edit', $course->id) }}" class="btn btn-sm btn-warning">Edit</a>
                                <form action="{{ route('courses.destroy', $course->id) }}" method="POST" onsubmit="return confirm('Delete this course?');">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-sm btn-danger">Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center text-muted">No courses available.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection