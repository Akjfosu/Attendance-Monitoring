@extends('layout')

@section('content')
<div class="container">
    <h2>Assign Block for {{ $course->course_code }} - {{ $course->course_name }}</h2>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('courses.assignBlock', $course->id) }}">
        @csrf
        <div class="form-group mb-3">
            <label>Block</label>
            <select name="block" class="form-control" required>
                <option value="">-- Select Block --</option>
                @for($i = 1; $i <= 10; $i++)
                    <option value="{{ $i }}"
                        {{ optional($course->blocks->first())->block == $i ? 'selected' : '' }}>
                        {{ $i }}
                    </option>
                @endfor
            </select>
        </div>
        <button type="submit" class="btn btn-primary">
            {{ $course->blocks->count() ? 'Update Block' : 'Assign Block' }}
        </button>
        <a href="{{ route('courses.index') }}" class="btn btn-secondary">Back</a>
    </form>

    <h4 class="mt-4">Existing Block</h4>
    @if($course->blocks->count())
        <ul>
            <li>
                Block {{ $course->blocks->first()->block }}
                <form action="{{ route('courses.removeBlock', [$course->id, $course->blocks->first()->id]) }}"
                      method="POST" style="display:inline;">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger btn-sm">Remove</button>
                </form>
            </li>
        </ul>
    @else
        <p>No block assigned yet.</p>
    @endif
</div>
@endsection
