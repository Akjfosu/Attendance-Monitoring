@extends('layout')

@section('title', 'Edit Account')

@section('content')
<div class="container mt-4" style="max-width: 600px;">
    <h3 class="fw-bold mb-3">Edit Account</h3>

    <form action="{{ route('superadmin.update', $user->id) }}" method="POST">
        @csrf
        <div class="mb-3">
            <label class="form-label">Full Name</label>
            <input type="text" name="name" value="{{ $user->name }}" class="form-control" required>
        </div>

        <div class="mb-3">
            <label class="form-label">Username (letters/numbers only)</label>
            <input type="text" name="email" value="{{ $user->email }}" class="form-control" required>
        </div>

        <div class="mb-3">
            <label class="form-label">New Password (leave blank if unchanged)</label>
            <input type="password" name="password" class="form-control">
        </div>

        <div class="mb-3">
            <label class="form-label">Role</label>
            <select name="role" class="form-control" required>
                <option value="super_admin" {{ $user->role == 'super_admin' ? 'selected' : '' }}>Super Admin</option>
                <option value="admin" {{ $user->role == 'admin' ? 'selected' : '' }}>Admin</option>
                <option value="instructor" {{ $user->role == 'instructor' ? 'selected' : '' }}>Instructor</option>
            </select>
        </div>

        <div class="d-flex justify-content-between">
            <button type="submit" class="btn btn-success">Update</button>
            <a href="{{ route('superadmin.manage') }}" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>
@endsection
