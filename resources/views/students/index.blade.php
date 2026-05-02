@extends('layout')

@section('title', 'Manage Students')

@section('content')
@php
    $role = strtolower(str_replace([' ', '_'], '', auth()->user()->role ?? ''));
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

    .action-buttons {
        white-space: nowrap;
    }

    .bulk-actions {
        display: none;
        margin-bottom: 15px;
        padding: 10px;
        background: #f8f9fa;
        border-radius: 5px;
        border: 1px solid #dee2e6;
    }
    
    .check-column {
        width: 40px;
        text-align: center;
    }
    
    .student-checkbox {
        cursor: pointer;
        width: 18px;
        height: 18px;
    }
    
    #selectAll {
        cursor: pointer;
    }
</style>

<div class="container mt-4">
    <h3 class="fw-bold">Manage Students</h3>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show mt-2">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- 🔍 Search + Filters --}}
    <form method="GET" action="{{ route('students.index') }}" class="row g-3 mt-3 mb-4 align-items-center">
        <div class="col-md-3">
            <input type="text" name="search" class="form-control" placeholder="Search by name or ID..."
                   value="{{ request('search') }}">
        </div>

        <div class="col-md-3">
            <select name="course_id" class="form-select">
                <option value="">All Courses</option>
                @foreach($courses as $course)
                    <option value="{{ $course->id }}" {{ request('course_id') == $course->id ? 'selected' : '' }}>
                        {{ $course->course_name }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="col-md-2">
            <select name="year_level" class="form-select">
                <option value="">All Years</option>
                <option value="1st Year" {{ request('year_level') == '1st Year' ? 'selected' : '' }}>1st Year</option>
                <option value="2nd Year" {{ request('year_level') == '2nd Year' ? 'selected' : '' }}>2nd Year</option>
                <option value="3rd Year" {{ request('year_level') == '3rd Year' ? 'selected' : '' }}>3rd Year</option>
                <option value="4th Year" {{ request('year_level') == '4th Year' ? 'selected' : '' }}>4th Year</option>
            </select>
        </div>

        <div class="col-md-2">
            <select name="program_id" class="form-select">
                <option value="">All Programs</option>
                @foreach($programs as $program)
                    <option value="{{ $program->id }}" {{ request('program_id') == $program->id ? 'selected' : '' }}>
                        {{ $program->name }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="col-md-2 text-end">
            <button type="submit" class="btn btn-primary mb-2">Filter</button>
            <a href="{{ route('students.index') }}" class="btn btn-secondary mb-2">Reset</a>
            @if(in_array($role, ['admin', 'superadmin']))
                <a href="{{ route('students.create') }}" class="btn btn-success mb-2">Add Student</a>
            @endif
        </div>
    </form>

    {{-- Simple Bulk Actions --}}
    <div id="bulkActions" class="bulk-actions">
        <div class="d-flex justify-content-between align-items-center">
            <div class="fw-bold">
                <span id="selectedCount">0</span> student(s) selected
            </div>
            <div>
                <button type="button" class="btn btn-danger btn-sm me-2" onclick="deleteSelectedStudents()">
                    <i class="bi bi-trash"></i> Delete Selected
                </button>
                <button type="button" class="btn btn-secondary btn-sm" onclick="clearSelection()">
                    <i class="bi bi-x-circle"></i> Cancel
                </button>
            </div>
        </div>
    </div>

    {{-- Hidden form for bulk delete --}}
    <form id="bulkDeleteForm" method="POST" action="{{ route('students.bulk-delete') }}" style="display: none;">
        @csrf
        <input type="hidden" name="student_ids" id="studentIdsInput">
    </form>

    {{-- Import/Export Buttons with IMPORT CONFIRMATION --}}
    @if(in_array($role, ['admin', 'superadmin']))
        <div class="d-flex align-items-center gap-2 mb-3">
            <form action="{{ route('students.import') }}" method="POST" enctype="multipart/form-data" 
                  class="d-inline" id="importForm" onsubmit="return confirmStudentImport()">
                @csrf
                <input type="file" name="file" class="form-control form-control-sm d-inline w-auto" required id="importFile">
                <button type="submit" class="btn btn-info btn-sm">Import Excel</button>
            </form>
            <a href="{{ route('students.export') }}" class="btn btn-success btn-sm">Export Excel</a>
        </div>
    @endif

    {{-- 🧾 Table --}}
    @php $studentCount = $students->count(); @endphp
    <div class="{{ $studentCount > 10 ? 'scrollable-table' : '' }} table-responsive position-relative">
        <table class="table table-bordered align-middle text-center mb-0">
            <thead class="table-dark">
                <tr>
                    <th class="check-column">
                        <input type="checkbox" id="selectAll" class="form-check-input">
                    </th>
                    <th>Photo</th>
                    <th>Student ID</th>
                    <th>Full Name</th>
                    <th>Year</th>
                    <th>Courses</th>
                    <th>Class Code</th>
                    <th>Program</th>
                    <th>RFID</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($students as $student)
                    @php
                        $fullName = trim(($student->last_name ?? '') . ', ' . ($student->first_name ?? '') . ' ' . ($student->middle_name ?? ''));
                    @endphp
                    <tr>
                        <td class="check-column">
                            <input type="checkbox" class="form-check-input student-checkbox" value="{{ $student->id }}">
                        </td>
                        <td>
                            @if($student->photo)
                                <img src="{{ asset('storage/' . $student->photo) }}" width="60" height="60" class="rounded" alt="Student Photo">
                            @else
                                <span class="text-muted">N/A</span>
                            @endif
                        </td>
                        <td>{{ $student->student_id ?? 'N/A' }}</td>
                        <td class="text-start">{{ $fullName ?: 'N/A' }}</td>
                        <td>{{ $student->year_level ?? 'N/A' }}</td>
                        <td>
                            @if($student->courses && $student->courses->count() > 0)
                                {{ $student->courses->pluck('course_name')->join(', ') }}
                            @else
                                N/A
                            @endif
                        </td>
                        <td>
                            @if($student->courses && $student->courses->count() > 0)
                                {{ $student->courses->pluck('class_code')->join(', ') }}
                            @else
                                N/A
                            @endif
                        </td>
                        <td>{{ $student->program->name ?? 'N/A' }}</td>
                        <td>
                            @if($student->rfid_uid)
                                <span class="badge bg-success">{{ $student->rfid_uid }}</span>
                            @else
                                <span class="badge bg-warning text-dark">Not Registered</span>
                            @endif
                        </td>
                        <td class="action-buttons">
                            @if(in_array($role, ['admin', 'superadmin']))
                                <a href="{{ route('students.edit', $student->id) }}" class="btn btn-sm btn-warning">Edit</a>

                                @if(!$student->is_disabled)
                                    <form action="{{ route('students.destroy', $student->id) }}" method="POST" class="d-inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to disable this student?')">Disable</button>
                                    </form>
                                @else
                                    <form action="{{ route('students.enable', $student->id) }}" method="POST" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-success" onclick="return confirm('Enable this student?')">Enable</button>
                                    </form>
                                @endif
                            @else
                                <span class="text-muted">View Only</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="10" class="text-center text-muted py-4">No students found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<script>
let selectedStudents = [];

function toggleSelectAll(checkbox) {
    const checkboxes = document.querySelectorAll('.student-checkbox');
    checkboxes.forEach(cb => {
        cb.checked = checkbox.checked;
        updateSelection(cb);
    });
    updateBulkActions();
}

function updateSelection(checkbox) {
    const id = parseInt(checkbox.value);
    const index = selectedStudents.indexOf(id);
    
    if (checkbox.checked && index === -1) {
        selectedStudents.push(id);
    } else if (!checkbox.checked && index !== -1) {
        selectedStudents.splice(index, 1);
    }
}

function updateBulkActions() {
    const selectedCount = selectedStudents.length;
    document.getElementById('selectedCount').textContent = selectedCount;
    
    if (selectedCount > 0) {
        document.getElementById('bulkActions').style.display = 'block';
    } else {
        document.getElementById('bulkActions').style.display = 'none';
        document.getElementById('selectAll').checked = false;
    }
    
    // Update "Select All" checkbox state
    const totalCheckboxes = document.querySelectorAll('.student-checkbox').length;
    const selectAllCheckbox = document.getElementById('selectAll');
    if (selectedCount === totalCheckboxes && totalCheckboxes > 0) {
        selectAllCheckbox.checked = true;
        selectAllCheckbox.indeterminate = false;
    } else if (selectedCount > 0) {
        selectAllCheckbox.checked = false;
        selectAllCheckbox.indeterminate = true;
    } else {
        selectAllCheckbox.checked = false;
        selectAllCheckbox.indeterminate = false;
    }
}

function clearSelection() {
    selectedStudents = [];
    document.querySelectorAll('.student-checkbox').forEach(cb => cb.checked = false);
    document.getElementById('selectAll').checked = false;
    document.getElementById('selectAll').indeterminate = false;
    updateBulkActions();
}

function deleteSelectedStudents() {
    if (selectedStudents.length === 0) return;
    
    if (confirm(`Are you sure you want to delete ${selectedStudents.length} selected student(s)?\n\nThis action cannot be undone!`)) {
        document.getElementById('studentIdsInput').value = selectedStudents.join(',');
        document.getElementById('bulkDeleteForm').submit();
    }
}

// ✅ STUDENT IMPORT CONFIRMATION FUNCTION
function confirmStudentImport() {
    const fileInput = document.getElementById('importFile');
    
    if (!fileInput || !fileInput.files[0]) {
        alert('Please select an Excel file first!');
        return false;
    }
    
    const fileName = fileInput.files[0].name;
    const fileSize = (fileInput.files[0].size / 1024 / 1024).toFixed(2); // MB
    
    return confirm(`STUDENT IMPORT CONFIRMATION\n\n` +
                   `File: ${fileName}\n` +
                   `Size: ${fileSize} MB\n\n` +
                   `Are you sure you want to import this file?\n\n` +
                   `This will:\n` +
                   `• Add new students from the file\n` +
                   `• Update existing students (same Student ID)\n` +
                   `• Assign courses with valid schedules\n` +
                   `• Skip courses without schedules\n\n` +
                   `Continue with import?`);
}

// Initialize event listeners
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.student-checkbox').forEach(checkbox => {
        checkbox.addEventListener('change', function() {
            updateSelection(this);
            updateBulkActions();
        });
    });
    
    document.getElementById('selectAll').addEventListener('change', function() {
        toggleSelectAll(this);
    });
    
    // Initial update
    updateBulkActions();
});
</script>
@endsection