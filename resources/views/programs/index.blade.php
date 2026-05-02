@extends('layout')

@section('content')
<style>
    .action-buttons {
        display: flex;
        gap: 8px;
        flex-wrap: wrap;
    }
</style>

<div class="container" style="padding: 30px;">
    {{-- ✅ Success Message --}}
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show mb-3">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- ✅ Import / Export Buttons --}}
    <div class="d-flex justify-content-between align-items-center mb-4">
        <a href="{{ route('programs.create') }}" class="btn btn-outline-primary">Add Program</a>
        
        <div class="import-export-group d-flex align-items-center gap-3">
            <form action="{{ route('programs.import') }}" method="POST" enctype="multipart/form-data" class="d-flex align-items-center gap-2">
                @csrf
                <input type="file" name="file" accept=".xlsx, .xls" required class="form-control" style="width: 250px;">
                <button type="submit" class="btn btn-success">Import Excel</button>
            </form>
            <a href="{{ route('programs.export') }}" class="btn btn-secondary">Export Excel</a>
        </div>
    </div>

    <h4 class="mb-3">Registered Programs</h4>

    {{-- ✅ Programs Table --}}
    <div class="table-responsive">
        <table class="table table-bordered align-middle mb-0">
            <thead class="table-dark">
                <tr>
                    <th>Program Code</th>
                    <th>Program Name</th>
                    <th style="width: 180px;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($programs as $program)
                    <tr>
                        <td>{{ $program->code }}</td>
                        <td>{{ $program->name }}</td>
                        <td>
                            <div class="action-buttons">
                                <a href="{{ route('programs.edit', $program->id) }}" class="btn btn-sm btn-warning">Edit</a>
                                <form action="{{ route('programs.destroy', $program->id) }}" method="POST"
                                    onsubmit="return confirm('Delete this program?');">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-sm btn-danger">Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3" class="text-center">No programs added yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection