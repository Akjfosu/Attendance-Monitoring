@extends('layout')

@section('title', 'Manage Accounts')

@section('content')
<div class="container mt-4">
    <h3 class="fw-bold">Manage Accounts</h3>

    @if(session('success'))
        <div class="alert alert-success mt-2">{{ session('success') }}</div>
    @endif

    {{-- Search Bar --}}
    <div class="input-group mt-3 mb-3" style="max-width: 400px;">
        <input type="text" id="searchInput" class="form-control" placeholder="Search by name, role, or course">
        <button class="btn btn-dark" type="button" id="clearSearch">Clear</button>
    </div>

    {{-- Role Filter --}}
    <div class="mb-3" style="max-width: 200px;">
        <select id="roleFilter" class="form-select">
            <option value="">All Roles</option>
            <option value="super_admin">Super Admin</option>
            <option value="admin">Admin</option>
            <option value="instructor">Instructor</option>
        </select>
    </div>

    <table class="table table-bordered align-middle">
        <thead class="table-dark text-center">
            <tr>
                <th>Name</th>
                <th>Role</th>
                <th>Courses</th>
                <th width="200">Actions</th>
            </tr>
        </thead>
        <tbody id="userTable">
            @foreach($users as $user)
            <tr>
                <td>{{ $user->name }}</td>
                <td>{{ ucfirst($user->role) }}</td>
                <td>
                    @if($user->role === 'instructor' && $user->instructor)
                        {{ $user->instructor->courses->pluck('course_name')->join(', ') }}
                    @else
                        -
                    @endif
                </td>
                <td class="text-center">
                    <a href="{{ route('superadmin.edit', $user->id) }}" class="btn btn-sm btn-primary">Edit</a>
                    <form action="{{ route('superadmin.delete', $user->id) }}" method="POST" style="display:inline;">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('Delete this account?')">Delete</button>
                    </form>
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const searchInput = document.getElementById('searchInput');
    const clearBtn = document.getElementById('clearSearch');
    const roleFilter = document.getElementById('roleFilter');
    const userTable = document.getElementById('userTable');
    const coursesHeader = document.querySelector('th:nth-child(3)'); // Courses column header

    function toggleCoursesColumn() {
        const role = roleFilter.value;
        if (role !== 'instructor') {
            coursesHeader.style.display = 'none';
            document.querySelectorAll('#userTable tr').forEach(row => {
                const cell = row.querySelector('td:nth-child(3)');
                if (cell) cell.style.display = 'none';
            });
        } else {
            coursesHeader.style.display = '';
            document.querySelectorAll('#userTable tr').forEach(row => {
                const cell = row.querySelector('td:nth-child(3)');
                if (cell) cell.style.display = '';
            });
        }
    }

    function fetchUsers() {
        const query = searchInput.value.trim();
        const role = roleFilter.value;
        const url = `{{ route('superadmin.search') }}?query=${encodeURIComponent(query)}&role=${encodeURIComponent(role)}`;

        fetch(url)
            .then(res => res.json())
            .then(data => {
                userTable.innerHTML = '';
                if (!data.users || data.users.length === 0) {
                    userTable.innerHTML = `<tr><td colspan="4" class="text-center text-muted">No results found</td></tr>`;
                    toggleCoursesColumn();
                    return;
                }

                data.users.forEach(user => {
                    let courses = '-';
                    if (user.role === 'instructor' && user.instructor && user.instructor.courses.length > 0) {
                        courses = user.instructor.courses.map(c => c.course_name).join(', ');
                    }

                    userTable.innerHTML += `
                        <tr>
                            <td>${user.name}</td>
                            <td>${user.role.charAt(0).toUpperCase() + user.role.slice(1)}</td>
                            <td>${courses}</td>
                            <td class="text-center">
                                <a href="/manage-accounts/${user.id}/edit" class="btn btn-sm btn-primary">Edit</a>
                                <form action="/manage-accounts/${user.id}" method="POST" style="display:inline;">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('Delete this account?')">Delete</button>
                                </form>
                            </td>
                        </tr>
                    `;
                });

                // Hide/show courses after new data is loaded
                toggleCoursesColumn();
            })
            .catch(err => console.error(err));
    }

    searchInput.addEventListener('input', fetchUsers);
    roleFilter.addEventListener('change', fetchUsers);
    clearBtn.addEventListener('click', function() {
        searchInput.value = '';
        roleFilter.value = '';
        fetchUsers();
    });

    // Initial column state
    toggleCoursesColumn();
});
</script>
@endsection
