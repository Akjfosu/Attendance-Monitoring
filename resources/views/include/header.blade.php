<!doctype html>
<html lang="en">
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Smart Lab Attendance Monitoring System')</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
  /* Enhanced Dark Violet Gradient Sidebar */
  .sidebar {
    height: 100vh;
    background: linear-gradient(180deg, 
        #2d0b5a 0%, 
        #4a1e8c 25%, 
        #5a189a 50%, 
        #7b2cbf 75%, 
        #9d4edd 100%);
    padding: 0;
    width: 280px;
    position: fixed;
    left: 0;
    top: 0;
    z-index: 1000;
    box-shadow: 8px 0 30px rgba(0, 0, 0, 0.3);
    border-right: 1px solid rgba(255, 255, 255, 0.15);
    overflow-y: auto;
  }

  /* Sidebar header - KEPT BLACK (#212529) as before */
  .sidebar-header {
    background: #212529; /* KEPT ORIGINAL BLACK */
    padding: 1.5rem 1rem;
    text-align: center;
    border-bottom: 3px solid #9d4edd;
    height: 114px;
    display: flex;
    align-items: center;
    justify-content: center;
  }

  .sidebar-header img {
    height: 65px;
    border-radius: 10px;
    border: 2px solid #9d4edd;
    padding: 2px;
    background: white;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3);
  }

  /* Sidebar navigation */
  .sidebar-nav {
    padding: 1.5rem 0.5rem;
  }

  /* Navigation links styling - Enhanced */
  .sidebar-nav .nav-item {
    margin-bottom: 0.5rem;
  }

  .sidebar-nav .nav-link {
    font-size: 14px;
    font-weight: 500;
    padding: 14px 16px;
    margin: 0 0.5rem;
    border-radius: 10px;
    text-transform: capitalize;
    transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    background: rgba(255, 255, 255, 0.08);
    color: rgba(255, 255, 255, 0.95);
    border: 1px solid rgba(255, 255, 255, 0.12);
    display: flex;
    align-items: center;
    gap: 14px;
    text-decoration: none;
    backdrop-filter: blur(15px);
    position: relative;
    overflow: hidden;
  }

  .sidebar-nav .nav-link::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.1), transparent);
    transition: left 0.6s ease;
  }

  .sidebar-nav .nav-link:hover::before {
    left: 100%;
  }

  .sidebar-nav .nav-link i {
    width: 22px;
    text-align: center;
    font-size: 16px;
    color: #e0aaff;
    transition: all 0.3s ease;
  }

  .sidebar-nav .nav-link:hover {
    background: rgba(255, 255, 255, 0.15);
    color: #ffffff;
    border-color: rgba(224, 170, 255, 0.5);
    transform: translateX(8px);
    box-shadow: 0 6px 20px rgba(157, 78, 221, 0.3);
  }

  .sidebar-nav .nav-link:hover i {
    color: #ffffff;
    transform: scale(1.1);
  }

  .sidebar-nav .nav-link.active {
    background: linear-gradient(90deg, rgba(157, 78, 221, 0.4), rgba(224, 170, 255, 0.3));
    border-color: #e0aaff;
    font-weight: 600;
    color: #ffffff;
    box-shadow: 0 4px 15px rgba(157, 78, 221, 0.4);
  }

  .sidebar-nav .nav-link.active i {
    color: #ffffff;
  }

  /* Section labels - Enhanced */
  .nav-section-label {
    font-size: 10px;
    text-transform: uppercase;
    letter-spacing: 1.5px;
    color: rgba(224, 170, 255, 0.8);
    padding: 10px 20px;
    margin: 20px 0.5rem 8px;
    font-weight: 700;
    border-bottom: 2px solid rgba(224, 170, 255, 0.3);
    background: rgba(0, 0, 0, 0.2);
    border-radius: 4px;
  }

  /* Logout button - Enhanced */
  .sidebar-nav .nav-link[href*="logout"] {
    background: linear-gradient(90deg, rgba(220, 53, 69, 0.25), rgba(248, 108, 124, 0.2));
    border-color: rgba(220, 53, 69, 0.4);
    margin-top: 3rem;
    font-weight: 600;
  }

  .sidebar-nav .nav-link[href*="logout"]:hover {
    background: linear-gradient(90deg, rgba(220, 53, 69, 0.35), rgba(248, 108, 124, 0.3));
    border-color: #dc3545;
  }

  .sidebar-nav .nav-link[href*="logout"] i {
    color: #ff8a9e;
  }

  /* Scrollbar styling */
  .sidebar::-webkit-scrollbar {
    width: 6px;
  }

  .sidebar::-webkit-scrollbar-track {
    background: rgba(0, 0, 0, 0.2);
  }

  .sidebar::-webkit-scrollbar-thumb {
    background: rgba(224, 170, 255, 0.5);
    border-radius: 10px;
  }

  .sidebar::-webkit-scrollbar-thumb:hover {
    background: rgba(224, 170, 255, 0.7);
  }

  /* Responsive */
  @media (max-width: 768px) {
    .sidebar {
      width: 100%;
      position: relative;
      min-height: auto;
      box-shadow: none;
    }
    
    .sidebar-header {
      height: 100px;
      padding: 1rem;
      background: #212529; /* STILL BLACK on mobile */
    }
    
    .sidebar-header img {
      height: 55px;
    }
    
    .sidebar-nav .nav-link:hover {
      transform: translateX(5px);
    }
  }
</style>
  </head>
  <body>
    <!-- Sidebar -->
    <div class="sidebar">
      <!-- Sidebar Header with Logo Only - KEPT BLACK BACKGROUND -->
      <div class="sidebar-header">
        <img src="{{ asset('images/images.jfif') }}" alt="PhilCST Logo">
      </div>

      <!-- Sidebar Navigation -->
      <nav class="sidebar-nav">
        <ul class="navbar-nav flex-column w-100">
            @auth
                @php $role = strtolower(auth()->user()->role); @endphp

                {{-- INSTRUCTOR ONLY MENU --}}
                @if($role === 'instructor')
                    <li class="nav-item">
                        <a class="nav-link" href="{{ route('instructor.dashboard') }}">
                            <i class="fas fa-home"></i>Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="{{ route('register.index') }}">
                            <i class="fas fa-id-card"></i>Register RFID
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="{{ route('attendance') }}">
                            <i class="fas fa-clipboard-check"></i>Attendance
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="{{ route('logout') }}">
                            <i class="fas fa-sign-out-alt"></i>Logout
                        </a>
                    </li>

                {{-- ADMIN/SUPER ADMIN MENU -- LOGICAL FLOW --}}
                @elseif(in_array($role, ['super_admin', 'admin']))
                    <!-- 1. DASHBOARD -->
                    <li class="nav-item">
                        <a class="nav-link" href="{{ route('admin.dashboard') }}">
                            <i class="fas fa-home"></i>Dashboard
                        </a>
                    </li>

                    <!-- 3. ACADEMIC SETUP SECTION -->
                    <div class="nav-section-label">Academic Setup</div>
                    <li class="nav-item">
                        <a class="nav-link" href="{{ route('programs.index') }}">
                            <i class="fas fa-graduation-cap"></i>Manage Programs
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="{{ route('courses.index') }}">
                            <i class="fas fa-book"></i>Manage Courses
                        </a>
                    </li>

                    <!-- 2. USER MANAGEMENT SECTION -->
                    <div class="nav-section-label">User Management</div>
                    <li class="nav-item">
                        <a class="nav-link" href="{{ route('instructors.index') }}">
                            <i class="fas fa-chalkboard-teacher"></i>Manage Instructors
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="{{ route('admin.registration') }}">
                            <i class="fas fa-user-plus"></i>Register User
                        </a>
                    </li>

                    <!-- 4. SCHEDULE MANAGEMENT -->
                    <div class="nav-section-label">Schedule Management</div>
                    <li class="nav-item">
                        <a class="nav-link" href="{{ route('schedules.index') }}">
                            <i class="fas fa-calendar-alt"></i>Manage Schedules
                        </a>
                    </li>

                    <!-- 5. STUDENT MANAGEMENT -->
                    <div class="nav-section-label">Student Management</div>
                    <li class="nav-item">
                        <a class="nav-link" href="{{ route('students.index') }}">
                            <i class="fas fa-user-graduate"></i>Manage Students
                        </a>
                    </li>

                    <!-- 6. OPERATIONS -->
                    <div class="nav-section-label">Operations</div>
                    <li class="nav-item">
                        <a class="nav-link" href="{{ route('attendance') }}">
                            <i class="fas fa-clipboard-check"></i>Attendance Reports
                        </a>
                    </li>

                    <!-- 7. LOGOUT -->
                    <li class="nav-item">
                        <a class="nav-link" href="{{ route('logout') }}">
                            <i class="fas fa-sign-out-alt"></i>Logout
                        </a>
                    </li>
                @endif
            @endauth
        </ul>
      </nav>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  </body>
</html>