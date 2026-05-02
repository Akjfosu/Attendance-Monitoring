<!-- Sidebar Navigation -->
<div class="sidebar bg-dark text-white vh-100 position-fixed" style="width: 280px; top: 0; left: 0; z-index: 1000; padding-top: 140px;">
    <!-- Navigation Links -->
    <div class="sidebar-content px-3 py-4">
        <ul class="nav flex-column">
            @auth
                <!-- Admin & Super Admin Links -->
                @if(in_array(auth()->user()->role, ['super_admin', 'admin']))
                    <li class="nav-item mb-2">
                        <a class="nav-link text-white py-3 px-3 rounded" href="{{ route('admin.dashboard') }}">
                            <i class="fas fa-home me-2"></i>Home
                        </a>
                    </li>
                    
                    <!-- Step 1: Programs -->
                    <li class="nav-item mb-2">
                        <a class="nav-link text-white py-3 px-3 rounded" href="{{ route('programs.index') }}">
                            <i class="fas fa-project-diagram me-2"></i>Programs
                        </a>
                    </li>
                    
                    <!-- Step 2: Courses -->
                    <li class="nav-item mb-2">
                        <a class="nav-link text-white py-3 px-3 rounded" href="{{ route('courses.index') }}">
                            <i class="fas fa-book me-2"></i>Courses
                        </a>
                    </li>
                    
                    <!-- Step 3: Instructors -->
                    <li class="nav-item mb-2">
                        <a class="nav-link text-white py-3 px-3 rounded" href="{{ route('instructors.index') }}">
                            <i class="fas fa-chalkboard-teacher me-2"></i>Instructors
                        </a>
                    </li>
                    
                    <!-- Step 4: Schedules -->
                    <li class="nav-item mb-2">
                        <a class="nav-link text-white py-3 px-3 rounded" href="{{ route('schedules.index') }}">
                            <i class="fas fa-calendar-alt me-2"></i>Schedules
                        </a>
                    </li>
                    
                    <!-- Step 5: Students -->
                    <li class="nav-item mb-2">
                        <a class="nav-link text-white py-3 px-3 rounded" href="{{ route('students.index') }}">
                            <i class="fas fa-user-graduate me-2"></i>Students
                        </a>
                    </li>
                @endif

                <!-- Step 6: Attendance (for all users) -->
                <li class="nav-item mb-2">
                    <a class="nav-link text-white py-3 px-3 rounded" href="{{ route('attendance') }}">
                        <i class="fas fa-clipboard-list me-2"></i>Attendance
                    </a>
                </li>

                <!-- Logout -->
                <li class="nav-item mt-4 pt-3 border-top border-secondary">
                    <a class="nav-link text-white py-3 px-3 rounded" href="{{ route('logout') }}">
                        <i class="fas fa-sign-out-alt me-2"></i>Logout
                    </a>
                </li>
            @endauth
        </ul>
    </div>
</div>

<style>
.sidebar .nav-link {
    transition: all 0.3s ease;
    border: none;
    font-weight: 500;
}

.sidebar .nav-link:hover {
    background-color: #4a5568;
    color: white;
    transform: translateX(5px);
}
</style>