@extends('layout')

@section('title', 'Edit Account')

@section('content')
<div class="container mt-5" style="max-width: 600px;">
    @if($errors->any())
        @foreach($errors->all() as $error)
            <div class="alert alert-danger">{{ $error }}</div>
        @endforeach
    @endif

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <form action="{{ route('superadmin.update', $user->id) }}" method="POST" id="editForm">
        @csrf
        @method('PUT')

        {{-- Role --}}
        <div class="mb-3">
            <label class="form-label">Select Role</label>
            <select name="role" id="roleSelect" class="form-control" required>
                <option value="">Select Role</option>
                <option value="super_admin" {{ $user->role == 'super_admin' ? 'selected' : '' }}>Super Admin</option>
                <option value="admin" {{ $user->role == 'admin' ? 'selected' : '' }}>Admin</option>
                <option value="instructor" {{ $user->role == 'instructor' ? 'selected' : '' }}>Instructor</option>
            </select>
        </div>

        {{-- Instructor Section --}}
        <div id="instructorSection" style="display: {{ $user->role === 'instructor' ? 'block' : 'none' }};">
            <div class="mb-3">
                <label class="form-label">Search Employee ID</label>
                <input type="text" id="employeeSearch" class="form-control" placeholder="Type to search...">
                <select name="employee_id" id="employeeSelect" class="form-control mt-2" size="5">
                    @foreach($employees as $employee)
                        <option value="{{ $employee->employee_id }}"
                            data-name="{{ $employee->full_name }}"
                            @if($user->instructor && $user->instructor->employee_id == $employee->employee_id) selected @endif>
                            {{ $employee->employee_id }} - {{ $employee->full_name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="mb-3">
                <label class="form-label">Full Name</label>
                <input type="text" id="employeeName" name="name"
                    value="{{ $user->instructor ? trim($user->instructor->first_name.' '.$user->instructor->last_name) : $user->name }}"
                    class="form-control" readonly style="background-color:#f9f9f9;">
            </div>
        </div>

        {{-- Admin / Super Admin Section --}}
        <div id="adminSection" style="display: {{ in_array($user->role, ['admin', 'super_admin']) ? 'block' : 'none' }};">
            <div class="mb-3">
                <label class="form-label">Full Name</label>
                <input type="text" class="form-control" name="name"
                    value="{{ $user->name }}" placeholder="Enter Full Name">
            </div>
        </div>

        {{-- Password Fields --}}
        <div id="passwordFields" class="mb-3" style="display: none;">
            <label class="form-label">New Password (leave blank if unchanged)</label>
            <input type="password" class="form-control mb-2" name="password">
            <label class="form-label">Confirm Password</label>
            <input type="password" class="form-control" name="password_confirmation">
        </div>

        {{-- RFID Field --}}
        <div id="rfidField" class="mb-3" style="display: none;">
            <label class="form-label">RFID UID</label>
            <input type="text" class="form-control" name="rfid_uid"
                value="{{ $user->rfid_uid ?? '' }}"
                placeholder="Enter RFID UID (optional)">
        </div>

        <button type="submit" class="btn btn-primary w-100">Update Account</button>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const roleSelect = document.getElementById('roleSelect');
    const instructorSection = document.getElementById('instructorSection');
    const adminSection = document.getElementById('adminSection');
    const rfidField = document.getElementById('rfidField');
    const passwordFields = document.getElementById('passwordFields');
    const employeeSelect = document.getElementById('employeeSelect');
    const employeeSearch = document.getElementById('employeeSearch');
    const employeeName = document.getElementById('employeeName');

    const employeeOptions = Array.from(employeeSelect.options);
    let currentIndex = -1;

    function toggleSections() {
        const role = roleSelect.value;

        // Hide all by default
        instructorSection.style.display = 'none';
        adminSection.style.display = 'none';
        rfidField.style.display = 'none';
        passwordFields.style.display = 'none';

        if (role === 'instructor') {
            instructorSection.style.display = 'block';
            passwordFields.style.display = 'block'; // password only
        } 
        else if (role === 'admin' || role === 'super_admin') {
            adminSection.style.display = 'block';
            passwordFields.style.display = 'block';
            rfidField.style.display = 'block';
        }
    }

    // Run initially on load
    toggleSections();

    // When changing role
    roleSelect.addEventListener('change', toggleSections);

    // Filter employees
    function filterEmployee(query) {
        const q = query.toLowerCase();
        employeeSelect.innerHTML = '';
        employeeOptions.forEach(opt => {
            if (opt.text.toLowerCase().includes(q)) {
                employeeSelect.appendChild(opt);
            }
        });
        currentIndex = -1;
        employeeName.value = '';
    }

    employeeSearch.addEventListener('input', function() {
        filterEmployee(this.value);
    });

    // Keyboard navigation
    employeeSearch.addEventListener('keydown', function(e) {
        const options = employeeSelect.options;
        if (!options.length) return;

        if (e.key === 'ArrowDown') {
            e.preventDefault();
            currentIndex = (currentIndex + 1) % options.length;
            options[currentIndex].selected = true;
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            currentIndex = (currentIndex - 1 + options.length) % options.length;
            options[currentIndex].selected = true;
        } else if (e.key === 'Enter') {
            e.preventDefault();
            const selected = options[currentIndex];
            if (selected) {
                employeeName.value = selected.dataset.name || '';
            }
        }
    });

    // Update full name on select
    employeeSelect.addEventListener('change', function() {
        const selected = this.options[this.selectedIndex];
        employeeName.value = selected ? selected.dataset.name : '';
    });
});
</script>
@endsection
