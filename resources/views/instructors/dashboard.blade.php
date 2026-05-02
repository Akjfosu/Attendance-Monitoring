@extends('inslayout')

@section('title', 'Faculty Dashboard')

@section('content')
<div class="container mt-4">
    <!-- Instructor Dashboard Header -->
    <div class="row align-items-center mb-4">
        <div class="col-md-2 text-center">
            @php
                // Get the instructor record for this user
                $instructor = \App\Models\Instructor::where('user_id', auth()->id())->first();
                
                // Check if instructor has a custom photo
                if ($instructor && $instructor->photo) {
                    // Instructor has custom photo
                    $photoPath = asset('storage/' . $instructor->photo);
                } else {
                    // No custom photo, use default
                    $photoPath = asset('images/default_images.png');
                }
            @endphp
            
            <img src="{{ $photoPath }}" 
                 alt="{{ auth()->user()->name }}" 
                 class="img-fluid rounded-circle" 
                 style="width: 100px; height: 100px; object-fit: cover; border: 3px solid #dee2e6;">
            <div class="mt-1 small text-muted">
                Instructor
            </div>
        </div>
        <div class="col-md-10">
            <h2>Faculty Dashboard</h2>
            <p class="mb-0">Welcome, {{ auth()->user()->name }}!</p>
            <small class="text-muted">
                @if($instructor)
                    {{ $instructor->specialization ?? $instructor->department ?? 'Faculty Member' }}
                @else
                    Faculty Member
                @endif
            </small>
        </div>
    </div>
    
    <!-- Instructor-Only Actions -->
    <div class="row">
        <!-- Add your instructor action cards here -->
    </div>
</div>
@endsection