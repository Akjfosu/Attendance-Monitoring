@extends('layout')

@section('title', 'Edit Instructor')

@section('content')
<div class="container">
    <h2 class="mt-4 fw-bold">Edit Instructor</h2>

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

    <form method="POST" action="{{ route('instructors.update', $instructor->id) }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')

        <!-- Employee ID -->
        <div class="mb-3">
            <label class="form-label">Employee ID</label>
            <input type="text" class="form-control" name="employee_id" value="{{ $instructor->employee_id }}" required>
        </div>

        <!-- Names -->
        <div class="row mb-3">
            <div class="col-md-4">
                <label class="form-label">Last Name</label>
                <input type="text" class="form-control" name="last_name" value="{{ $instructor->last_name }}" required>
            </div>
            <div class="col-md-4">
                <label class="form-label">First Name</label>
                <input type="text" class="form-control" name="first_name" value="{{ $instructor->first_name }}" required>
            </div>
            <div class="col-md-4">
                <label class="form-label">Middle Initial</label>
                <input type="text" class="form-control" name="middle_initial" value="{{ $instructor->middle_initial }}" placeholder="M.I.">
            </div>
        </div>

        <!-- Photo -->
        <div class="mb-3">
            <label class="form-label">Photo (optional)</label>
            <div id="photoPreviewContainer" class="mb-2">
                @if($instructor->photo)
                    <img src="{{ asset('storage/' . $instructor->photo) }}" class="rounded" style="max-width:150px; max-height:150px; object-fit:cover;" id="currentPhoto">
                @endif
                <img id="photoPreview" class="rounded" style="max-width:150px; max-height:150px; object-fit:cover; display:none;">
            </div>
            <input type="file" class="form-control" name="photo" accept="image/jpeg,image/jpg,image/png" id="photoInput">
            <div class="form-text">Supported formats: JPEG, JPG, PNG (max 10MB)</div>
        </div>

        <!-- RFID UID -->
        <div class="mb-3">
            <label class="form-label">RFID UID</label>
            <input type="text" class="form-control" name="rfid_uid" value="{{ $instructor->rfid_uid }}" required>
        </div>

        <button type="submit" class="btn btn-primary">Update Instructor</button>
        <a href="{{ route('instructors.index') }}" class="btn btn-secondary">Back</a>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Photo preview (exactly like student edit form)
    const photoInput = document.getElementById('photoInput');
    const photoPreview = document.getElementById('photoPreview');
    const photoPreviewContainer = document.getElementById('photoPreviewContainer');
    const currentPhoto = document.getElementById('currentPhoto');

    photoInput.addEventListener('change', function(e) {
        const file = e.target.files[0];
        if(!file) {
            photoPreview.style.display = 'none';
            if(currentPhoto) currentPhoto.style.display = 'block';
            return;
        }
        const reader = new FileReader();
        reader.onload = function(e) {
            photoPreview.src = e.target.result;
            photoPreview.style.display = 'block';
            if(currentPhoto) currentPhoto.style.display = 'none';
        }
        reader.readAsDataURL(file);
    });
});
</script>
@endsection