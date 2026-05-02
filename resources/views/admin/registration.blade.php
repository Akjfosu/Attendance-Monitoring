@extends('layout')

@section('title', 'Registration')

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

    <form action="{{ route('admin.registration.post') }}" method="POST" id="registerForm">
        @csrf

        {{-- Role --}}
        <div class="mb-3">
            <label class="form-label">Select Role</label>
            <select name="role" id="roleSelect" class="form-control" required>
                <option value="">Select Role</option>
                <option value="super_admin">Super Admin</option>
                <option value="admin">Admin</option>
                <option value="instructor">Instructor</option>
            </select>
        </div>

        {{-- Instructor Section --}}
        <div id="instructorSection" style="display:none;">
            <div class="mb-3">
                <label class="form-label">Search Employee ID</label>
                <input type="text" id="employeeSearch" class="form-control" placeholder="Type to search...">
                <select name="employee_id" id="employeeSelect" class="form-control mt-2" size="5">
                    @foreach($employees as $employee)
                        <option value="{{ $employee->employee_id }}" data-name="{{ $employee->full_name }}">
                            {{ $employee->employee_id }} - {{ $employee->full_name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="mb-3">
                <label class="form-label">Full Name</label>
                <input type="text" id="employeeName" name="name" class="form-control" readonly style="background-color:#f9f9f9;">
            </div>
        </div>

        {{-- Admin / Super Admin --}}
        <div id="adminSection" style="display:none;">
            <div class="mb-3">
                <label class="form-label">Full Name</label>
                <input type="text" class="form-control" name="name" placeholder="Enter Full Name">
            </div>
        </div>

        {{-- Password --}}
        <div class="mb-3" id="passwordFields" style="display:none;">
            <label class="form-label">Password</label>
            <input type="password" class="form-control mb-2" name="password">
            <label class="form-label">Confirm Password</label>
            <input type="password" class="form-control" name="password_confirmation">
        </div>

        {{-- RFID UID --}}
        <div class="mb-3" id="rfidField" style="display:none;">
            <label class="form-label">RFID UID</label>
            <input type="text" class="form-control" name="rfid_uid" placeholder="Enter RFID UID (optional)">
        </div>

        <button type="submit" class="btn btn-primary w-100 mt-3">Register</button>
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

    roleSelect.addEventListener('change', function() {
        const role = this.value;

        // Hide all sections by default
        instructorSection.style.display = 'none';
        adminSection.style.display = 'none';
        rfidField.style.display = 'none';
        passwordFields.style.display = 'none';

        if (role === 'instructor') {
            instructorSection.style.display = 'block';
            passwordFields.style.display = 'block'; // password only, RFID hidden
        } 
        else if (role === 'admin' || role === 'super_admin') {
            adminSection.style.display = 'block';
            passwordFields.style.display = 'block';
            rfidField.style.display = 'block';
        }

        // Reset fields
        employeeName.value = '';
        employeeSearch.value = '';
        filterEmployee('');
    });

    employeeSearch.addEventListener('input', function() {
        filterEmployee(this.value);
    });

    function filterEmployee(query) {
        const q = query.toLowerCase();
        employeeSelect.innerHTML = '';
        employeeOptions.forEach(opt => {
            if (opt.text.toLowerCase().includes(q)) {
                employeeSelect.appendChild(opt);
            }
        });
        employeeSelect.selectedIndex = -1;
        employeeName.value = '';
    }

    employeeSelect.addEventListener('change', function() {
        const selected = this.options[this.selectedIndex];
        employeeName.value = selected ? selected.dataset.name : '';
    });
});
</script>
@endsection
