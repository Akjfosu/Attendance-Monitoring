<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title','Instructor Dashboard')</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="{{ asset('css/instructor.css') }}">
    <style>
      /* Professional Header Styles */
.professional-header {
  background: #343a40;
  padding: 1.2rem 0;
  box-shadow: 0 4px 15px rgba(0, 0, 0, 0.3);
  border-bottom: 3px solid #6500a0;
}

.header-container {
  display: flex;
  align-items: center;
  justify-content: space-between; /* Changed to space-between */
  max-width: 1400px;
  margin: 0 auto;
  padding: 0 2rem;
}

.header-logo-section {
  display: flex;
  align-items: center;
  gap: 1.5rem;
  flex: 1;
  justify-content: center;
}

.header-logo {
  height: 70px;
  border-radius: 8px;
  box-shadow: 0 4px 8px rgba(0, 0, 0, 0.3);
}

.header-title-section {
  text-align: center;
  flex: 1;
}

.main-title {
  font-size: 2.1rem;
  font-weight: 700;
  color: white;
  margin: 0;
  line-height: 1.2;
  text-shadow: 1px 1px 3px rgba(0, 0, 0, 0.5);
}

.sub-title {
  font-size: 1.1rem;
  color: #bdc3c7;
  margin: 0.3rem 0 0 0;
  font-weight: 400;
}

.user-display {
  display: flex;
  align-items: center;
  justify-content: flex-end;
  min-width: 200px;
}

.user-badge {
  background: rgba(101, 0, 160, 0.9);
  padding: 0.6rem 1rem;
  border-radius: 20px;
  font-size: 0.9rem;
  font-weight: 500;
  border: 1px solid rgba(255, 255, 255, 0.2);
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
  max-width: 250px;
}

.user-badge-long {
  font-size: 0.85rem;
  padding: 0.5rem 0.8rem;
}

/* Responsive Design */
@media (max-width: 768px) {
  .header-container {
    flex-direction: column;
    text-align: center;
    gap: 1rem;
    padding: 0 1rem;
  }

  .header-logo-section {
    flex-direction: column;
    gap: 1rem;
    order: 1;
  }

  .main-title {
    font-size: 1.6rem;
  }

  .sub-title {
    font-size: 1rem;
  }

  .user-display {
    order: 2;
    min-width: auto;
    justify-content: center;
  }

  .user-badge {
    max-width: 100%;
    font-size: 0.9rem;
  }
}
      /* FORCE PURPLE SIDEBAR STYLING IN INSTRUCTOR LAYOUT */
      .sidebar {
        min-height: 100vh;
        background: linear-gradient(180deg, #5a189a 0%, #7b2cbf 100%) !important;
        padding: 0;
        width: 280px;
        position: fixed;
        left: 0;
        top: 0;
        z-index: 1000;
        box-shadow: 4px 0 20px rgba(0, 0, 0, 0.15) !important;
        border-right: 1px solid rgba(255, 255, 255, 0.1) !important;
      }

      .sidebar-header {
        background: #212529 !important;
        padding: 1.5rem 1rem !important;
        text-align: center;
        border-bottom: 3px solid #9d4edd !important;
        height: 114px;
        display: flex;
        align-items: center;
        justify-content: center;
      }

      .sidebar-header img {
        height: 65px;
        border-radius: 10px;
        border: 2px solid #9d4edd !important;
        padding: 2px;
        background: white;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3);
      }

      .sidebar-nav {
        padding: 1.5rem 0.5rem !important;
      }

      .sidebar-nav .nav-item {
        margin-bottom: 0.5rem !important;
      }

      .sidebar-nav .nav-link {
        font-size: 14px;
        font-weight: 500;
        padding: 12px 16px !important;
        margin: 0 0.5rem !important;
        border-radius: 8px;
        text-transform: capitalize;
        transition: all 0.3s ease;
        background: rgba(255, 255, 255, 0.1) !important;
        color: white !important;
        border: 1px solid rgba(255, 255, 255, 0.1) !important;
        display: flex;
        align-items: center;
        gap: 12px;
        text-decoration: none;
        backdrop-filter: blur(10px);
      }

      .sidebar-nav .nav-link i {
        width: 20px;
        text-align: center;
        font-size: 16px;
        opacity: 0.9;
      }

      .sidebar-nav .nav-link:hover {
        background: rgba(255, 255, 255, 0.2) !important;
        color: white !important;
        border-color: rgba(255, 255, 255, 0.3) !important;
        transform: translateX(5px) !important;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2) !important;
      }

      .nav-divider {
        height: 1px;
        background: rgba(255, 255, 255, 0.1) !important;
        margin: 1rem 0.5rem !important;
        border: none;
      }

      .sidebar-nav .nav-link[href*="logout"] {
        background: rgba(220, 53, 69, 0.2) !important;
        border-color: rgba(220, 53, 69, 0.3) !important;
        margin-top: 1rem !important;
        font-weight: 600;
      }

      .sidebar-nav .nav-link[href*="logout"]:hover {
        background: rgba(220, 53, 69, 0.3) !important;
        border-color: #dc3545 !important;
      }

      /* Main content area */
      .main-content {
        margin-left: 280px;
        padding: 30px;
        min-height: 100vh;
        background-color: #f8f9fa;
      }

      @media (max-width: 768px) {
        .main-content {
          margin-left: 0;
          padding: 20px;
        }
        
        .sidebar {
          width: 100%;
          position: relative;
          min-height: auto;
        }
        
        .sidebar-header {
          height: 100px;
          padding: 1rem !important;
        }
        
        .sidebar-header img {
          height: 55px;
        }
      }
    </style>
</head>
<body>

    <!-- Professional Header -->
    <header class="professional-header">
  <div class="header-container">
    <!-- Empty div to balance layout -->
    <div class="user-display" style="visibility: hidden;">
      <div class="user-badge">Placeholder</div>
    </div>

    <div class="header-logo-section">
      <img src="{{ asset('images/images.jfif') }}" alt="PhilCST Logo" class="header-logo">
      <div class="header-title-section">
        <h1 class="main-title">Smart Lab Attendance Monitoring System</h1>
        <p class="sub-title">RFID-Based Laboratory Management</p>
      </div>
    </div>
    
    @auth
    <div class="user-display">
      <div class="user-badge @if(strlen(auth()->user()->name) > 20) user-badge-long @endif">
        <i class="fas fa-user-circle me-2"></i>
        {{ auth()->user()->name }} ({{ ucfirst(auth()->user()->role) }})
      </div>
    </div>
    @endauth
  </div>
</header>

    <!-- Include Sidebar -->
    @include('include.header')

    <!-- Main Content -->
    <div class="main-content">
        @yield('content')
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>