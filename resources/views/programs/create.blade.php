@extends('layout')

@section('content')
<div class="container">
    <h2>Add Program</h2>
    <form action="{{ route('programs.store') }}" method="POST" class="mb-4">
        @csrf
        <div class="form-group mb-2">
            <label>Program Code</label>
            <input type="text" name="code" class="form-control" required>
        </div>
        <div class="form-group mb-2">
            <label>Program Name</label>
            <input type="text" name="name" class="form-control" required>
        </div>
        <button type="submit" class="btn btn-success mt-2">Save</button>
        <a href="{{ route('programs.index') }}" class="btn btn-secondary mt-2">Cancel</a>
    </form>
</div>
@endsection
