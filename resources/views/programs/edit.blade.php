@extends('layout')

@section('content')
<div class="container">
    <h2>Edit Program</h2>
    <form action="{{ route('programs.update', $program->id) }}" method="POST">
        @csrf
        @method('PUT')
        <div class="form-group mb-2">
            <label>Program Code</label>
            <input type="text" name="code" class="form-control" value="{{ $program->code }}" required>
        </div>
        <div class="form-group mb-2">
            <label>Program Name</label>
            <input type="text" name="name" class="form-control" value="{{ $program->name }}" required>
        </div>
        <button type="submit" class="btn btn-success mt-2">Update</button>
        <a href="{{ route('programs.index') }}" class="btn btn-secondary mt-2">Cancel</a>
    </form>
</div>
@endsection
