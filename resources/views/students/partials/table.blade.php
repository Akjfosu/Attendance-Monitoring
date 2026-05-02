@php
    $role = strtolower(str_replace([' ', '_'], '', auth()->user()->role ?? ''));
@endphp

<tbody>
@forelse($students as $student)
    <tr>
        <td>
            @if($student->photo)
                <img src="{{ asset('storage/' . $student->photo) }}" alt="Photo" width="60" height="60" class="rounded">
            @else
                <span class="text-muted">N/A</span>
            @endif
        </td>

        {{-- Year --}}
        <td>{{ $student->year_level ?? 'N/A' }}</td>

        {{-- ✅ Block (new) --}}
        <td>{{ $student->block ?? 'N/A' }}</td>

        <td>{{ $student->student_id }}</td>
        <td>{{ $student->name }}</td>
        <td>{{ $student->email }}</td>
        <td>{{ $student->course ? $student->course->course_name : 'N/A' }}</td>
        <td>
            @if($role === 'superadmin')
                {{ $student->rfid_uid ?? '—' }}
            @else
                <span class="text-muted">Hidden</span>
            @endif
        </td>
        <td>
            @if(in_array($role, ['admin', 'superadmin']))
                <a href="{{ route('students.edit', $student->id) }}" class="btn btn-sm btn-warning">Edit</a>
                <form action="{{ route('students.destroy', $student->id) }}" method="POST" style="display:inline;">
                    @csrf
                    @method('DELETE')
                    <button class="btn btn-sm btn-danger" onclick="return confirm('Are you sure?')">Delete</button>
                </form>
            @endif
        </td>
    </tr>
@empty
    <tr>
        <td colspan="9" class="text-center text-muted py-3">No students found.</td>
    </tr>
@endforelse
</tbody>
