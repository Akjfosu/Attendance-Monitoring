@extends('layout')

@section('title', 'Add Instructor')

@section('content')
<div class="container">
    <h2 class="mt-4 fw-bold">Add Instructor</h2>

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

    <form method="POST" action="{{ route('instructors.store') }}" enctype="multipart/form-data">
        @csrf

        <!-- Employee ID -->
        <div class="mb-3">
            <label class="form-label">Employee ID</label>
            <input type="text" class="form-control" name="employee_id" placeholder="e.g., 123456" required>
        </div>

        <!-- Names -->
        <div class="row mb-3">
            <div class="col-md-4">
                <label class="form-label">Last Name</label>
                <input type="text" class="form-control" name="last_name" required>
            </div>
            <div class="col-md-4">
                <label class="form-label">First Name</label>
                <input type="text" class="form-control" name="first_name" required>
            </div>
            <div class="col-md-4">
                <label class="form-label">Middle Initial</label>
                <input type="text" class="form-control" name="middle_initial" placeholder="M.I.">
            </div>
        </div>

        <!-- Photo -->
        <div class="mb-3">
            <label class="form-label">Photo (optional)</label>
            <div id="photoPreviewContainer" class="mb-2" style="display: none;">
                <img id="photoPreview" class="rounded" style="max-width: 150px; max-height: 150px; object-fit: cover;">
            </div>
            <input type="file" class="form-control" name="photo" accept="image/jpeg,image/jpg,image/png" id="photoInput">
            <div class="form-text">Supported formats: JPEG, JPG, PNG (max 10MB)</div>
        </div>

        <!-- RFID UID -->
        <div class="mb-3">
            <label class="form-label">RFID UID</label>
            <input type="text" class="form-control" name="rfid_uid" id="rfid_uid" placeholder="Scan or enter RFID UID" required>
            <small class="form-text text-muted">Scan the RFID card or enter the UID manually.</small>
        </div>

        <button type="submit" class="btn btn-primary">Add Instructor</button>
        <a href="{{ route('instructors.index') }}" class="btn btn-secondary">Back</a>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // RFID focus
    document.getElementById('rfid_uid').focus();

    // Photo preview (exactly like student form)
    const photoInput = document.getElementById('photoInput');
    const photoPreview = document.getElementById('photoPreview');
    const photoPreviewContainer = document.getElementById('photoPreviewContainer');

    photoInput.addEventListener('change', function(e) {
        const file = e.target.files[0];
        if (!file) {
            photoPreviewContainer.style.display = 'none';
            return;
        }
        if (!file.type.match('image/jpeg') && !file.type.match('image/jpg') && !file.type.match('image/png')) {
            alert('Please select a valid image file (JPEG, JPG, PNG)');
            photoInput.value = '';
            photoPreviewContainer.style.display = 'none';
            return;
        }
        if (file.size > 10 * 1024 * 1024) { // 10MB
            alert('File size too large. Please select an image smaller than 10MB.');
            photoInput.value = '';
            photoPreviewContainer.style.display = 'none';
            return;
        }
        const reader = new FileReader();
        reader.onload = function(e) {
            photoPreview.src = e.target.result;
            photoPreviewContainer.style.display = 'block';
        }
        reader.readAsDataURL(file);
    });
});
</script>
@endsection