<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'CPanel Mail Bridge')</title>
    
    <!-- Google Fonts: Inter & Outfit -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    
    <!-- Premium Dark/Glassmorphic Style System -->
    <style>
        :root {
            --bg-color: #090d16;
            --card-bg: rgba(17, 24, 39, 0.7);
            --card-border: rgba(255, 255, 255, 0.08);
            --text-primary: #f3f4f6;
            --text-secondary: #9ca3af;
            --accent-primary: #6366f1; /* Indigo */
            --accent-secondary: #a855f7; /* Purple */
            --accent-gradient: linear-gradient(135deg, #6366f1 0%, #a855f7 100%);
            --accent-gradient-hover: linear-gradient(135deg, #4f46e5 0%, #9333ea 100%);
            --success-color: #10b981;
            --danger-color: #ef4444;
            --warning-color: #f59e0b;
            --info-color: #06b6d4;
        }

        body {
            background-color: var(--bg-color);
            color: var(--text-primary);
            font-family: 'Inter', sans-serif;
            min-height: 100vh;
            background-image: 
                radial-gradient(at 0% 0%, rgba(99, 102, 241, 0.1) 0px, transparent 50%),
                radial-gradient(at 100% 100%, rgba(168, 85, 247, 0.1) 0px, transparent 50%);
            background-attachment: fixed;
        }

        h1, h2, h3, h4, h5, h6, .display-font {
            font-family: 'Outfit', sans-serif;
            font-weight: 600;
        }

        /* Glassmorphic Card */
        .glass-card {
            background: var(--card-bg);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border: 1px solid var(--card-border);
            border-radius: 16px;
            padding: 24px;
            box-shadow: 0 8px 32px 0 rgba(0, 0, 0, 0.3);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .glass-card:hover {
            box-shadow: 0 12px 40px 0 rgba(99, 102, 241, 0.15);
        }

        /* Navbar Custom */
        .navbar-custom {
            background: rgba(9, 13, 22, 0.85);
            backdrop-filter: blur(12px);
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
            padding: 16px 0;
        }

        .navbar-brand-custom {
            font-family: 'Outfit', sans-serif;
            font-size: 1.4rem;
            font-weight: 800;
            background: var(--accent-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .nav-link-custom {
            color: var(--text-secondary);
            font-weight: 500;
            transition: color 0.2s ease;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .nav-link-custom:hover, .nav-link-custom.active {
            color: var(--text-primary);
        }

        /* Interactive Buttons */
        .btn-gradient {
            background: var(--accent-gradient);
            color: #fff;
            border: none;
            border-radius: 8px;
            padding: 10px 20px;
            font-weight: 600;
            transition: all 0.3s ease;
            box-shadow: 0 4px 14px rgba(99, 102, 241, 0.3);
        }

        .btn-gradient:hover {
            background: var(--accent-gradient-hover);
            color: #fff;
            transform: translateY(-1px);
            box-shadow: 0 6px 20px rgba(99, 102, 241, 0.4);
        }

        .btn-glass-secondary {
            background: rgba(255, 255, 255, 0.05);
            color: var(--text-primary);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 8px;
            padding: 10px 20px;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .btn-glass-secondary:hover {
            background: rgba(255, 255, 255, 0.1);
            color: #fff;
            border-color: rgba(255, 255, 255, 0.2);
        }

        .btn-action-icon {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.08);
            color: var(--text-primary);
            border-radius: 8px;
            width: 38px;
            height: 38px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s ease;
        }

        .btn-action-icon:hover {
            background: var(--accent-primary);
            color: white;
            border-color: var(--accent-primary);
        }

        /* Form Inputs */
        .form-control-custom {
            background: rgba(255, 255, 255, 0.03);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 8px;
            color: var(--text-primary);
            padding: 12px 16px;
            transition: all 0.2s ease;
        }

        .form-control-custom:focus {
            background: rgba(255, 255, 255, 0.05);
            border-color: var(--accent-primary);
            color: var(--text-primary);
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.25);
        }

        .form-control-custom::placeholder {
            color: rgba(255, 255, 255, 0.3);
        }

        .form-check-input-custom {
            background-color: rgba(255, 255, 255, 0.05);
            border-color: rgba(255, 255, 255, 0.15);
            width: 1.2em;
            height: 1.2em;
        }

        .form-check-input-custom:checked {
            background-color: var(--accent-primary);
            border-color: var(--accent-primary);
        }

        /* Stats Cards */
        .stat-card {
            border-left: 4px solid var(--accent-primary);
        }
        .stat-card.success { border-left-color: var(--success-color); }
        .stat-card.danger { border-left-color: var(--danger-color); }
        .stat-card.warning { border-left-color: var(--warning-color); }
        .stat-card.info { border-left-color: var(--info-color); }

        .stat-value {
            font-size: 2.2rem;
            font-weight: 800;
            line-height: 1;
            margin-top: 8px;
            font-family: 'Outfit', sans-serif;
            background: linear-gradient(180deg, #fff 0%, #cbd5e1 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        /* Tables styling */
        .table-custom {
            color: var(--text-primary);
        }

        .table-custom th {
            background: rgba(255, 255, 255, 0.02);
            color: var(--text-secondary);
            font-weight: 600;
            border-bottom: 2px solid rgba(255, 255, 255, 0.08);
            padding: 16px;
        }

        .table-custom td {
            padding: 16px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
            vertical-align: middle;
            background-color: transparent;
            color: var(--text-primary);
        }

        .table-custom tbody tr:hover td {
            background: rgba(255, 255, 255, 0.02);
        }

        /* Badges status mapping */
        .badge-custom {
            padding: 6px 12px;
            border-radius: 6px;
            font-weight: 600;
            font-size: 0.8rem;
            display: inline-flex;
            align-items: center;
            gap: 4px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .badge-pending { background: rgba(156, 163, 175, 0.15); color: #d1d5db; border: 1px solid rgba(156, 163, 175, 0.3); }
        .badge-testing { background: rgba(6, 182, 212, 0.15); color: #67e8f9; border: 1px solid rgba(6, 182, 212, 0.3); }
        .badge-running { background: rgba(99, 102, 241, 0.15); color: #a5b4fc; border: 1px solid rgba(99, 102, 241, 0.3); }
        .badge-completed { background: rgba(16, 185, 129, 0.15); color: #6ee7b7; border: 1px solid rgba(16, 185, 129, 0.3); }
        .badge-failed { background: rgba(239, 68, 68, 0.15); color: #fca5a5; border: 1px solid rgba(239, 68, 68, 0.3); }
        .badge-partial { background: rgba(245, 158, 11, 0.15); color: #fde047; border: 1px solid rgba(245, 158, 11, 0.3); }
        .badge-skipped { background: rgba(156, 163, 175, 0.1); color: #9ca3af; border: 1px solid rgba(156, 163, 175, 0.2); }

        /* Custom Progress Bar */
        .progress-custom {
            height: 10px;
            background-color: rgba(255, 255, 255, 0.05);
            border-radius: 999px;
            overflow: hidden;
        }

        .progress-bar-custom {
            background: var(--accent-gradient);
            border-radius: 999px;
            transition: width 0.6s ease;
        }

        /* Tabs styling */
        .nav-tabs-custom {
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
            gap: 8px;
        }

        .nav-link-tab {
            color: var(--text-secondary);
            border: none !important;
            padding: 12px 20px;
            font-weight: 500;
            border-bottom: 2px solid transparent !important;
            transition: all 0.2s ease;
            background: transparent !important;
        }

        .nav-link-tab:hover {
            color: var(--text-primary);
        }

        .nav-link-tab.active {
            color: var(--accent-primary) !important;
            border-bottom-color: var(--accent-primary) !important;
            font-weight: 600;
        }

        /* Custom scrollbar */
        ::-webkit-scrollbar {
            width: 8px;
            height: 8px;
        }
        ::-webkit-scrollbar-track {
            background: var(--bg-color);
        }
        ::-webkit-scrollbar-thumb {
            background: rgba(255, 255, 255, 0.1);
            border-radius: 99px;
        }
        ::-webkit-scrollbar-thumb:hover {
            background: rgba(255, 255, 255, 0.2);
        }

        /* Micro-animations */
        @keyframes pulse-glow {
            0% { transform: scale(1); box-shadow: 0 0 0 0 rgba(99, 102, 241, 0.4); }
            70% { transform: scale(1.02); box-shadow: 0 0 0 8px rgba(99, 102, 241, 0); }
            100% { transform: scale(1); box-shadow: 0 0 0 0 rgba(99, 102, 241, 0); }
        }

        .pulse-active {
            animation: pulse-glow 2s infinite;
        }

        /* Pagination custom wrapper */
        .pagination {
            --bs-pagination-bg: rgba(255, 255, 255, 0.03);
            --bs-pagination-border-color: rgba(255, 255, 255, 0.08);
            --bs-pagination-color: var(--text-secondary);
            --bs-pagination-hover-color: var(--text-primary);
            --bs-pagination-hover-bg: rgba(255, 255, 255, 0.08);
            --bs-pagination-hover-border-color: rgba(255, 255, 255, 0.12);
            --bs-pagination-active-bg: var(--accent-primary);
            --bs-pagination-active-border-color: var(--accent-primary);
            --bs-pagination-disabled-bg: rgba(0, 0, 0, 0.1);
            --bs-pagination-disabled-border-color: rgba(255, 255, 255, 0.03);
            --bs-pagination-disabled-color: rgba(255, 255, 255, 0.2);
            margin-top: 20px;
        }
    </style>
</head>
<body>

    <!-- Top Navigation -->
    <nav class="navbar navbar-expand-lg navbar-custom mb-5">
        <div class="container">
            <a class="navbar-brand navbar-brand-custom" href="{{ route('mail-migrations.index') }}">
                <i class="bi bi-shuffle fs-3"></i>
                <span>CP Mail Bridge</span>
            </a>
            <button class="navbar-toggler border-0 text-white" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <i class="bi bi-list fs-2"></i>
            </button>
            <div class="collapse navbar-collapse justify-content-end" id="navbarNav">
                <ul class="navbar-nav gap-2 mt-3 mt-lg-0">
                    <li class="nav-item">
                        <a class="nav-link nav-link-custom {{ request()->routeIs('mail-migrations.index') || request()->routeIs('mail-migrations.show') ? 'active' : '' }}" href="{{ route('mail-migrations.index') }}">
                            <i class="bi bi-grid-fill"></i> Batches
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link nav-link-custom {{ request()->routeIs('mail-migrations.create') ? 'active' : '' }}" href="{{ route('mail-migrations.create') }}">
                            <i class="bi bi-plus-circle-fill"></i> Manual Batch
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link nav-link-custom {{ request()->routeIs('mail-migrations.import.form') ? 'active' : '' }}" href="{{ route('mail-migrations.import.form') }}">
                            <i class="bi bi-file-earmark-excel-fill"></i> Excel Auto-Match
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Content Area -->
    <main class="container mb-5">
        
        <!-- Messages Alerts -->
        @if(session('success'))
            <div class="alert alert-success border-0 bg-success bg-opacity-10 text-success rounded-3 mb-4 d-flex align-items-center gap-2 py-3 px-4 shadow-sm" role="alert">
                <i class="bi bi-check-circle-fill fs-5"></i>
                <div>{!! session('success') !!}</div>
            </div>
        @endif

        @if(session('warning'))
            <div class="alert alert-warning border-0 bg-warning bg-opacity-10 text-warning rounded-3 mb-4 d-flex align-items-center gap-2 py-3 px-4 shadow-sm" role="alert">
                <i class="bi bi-exclamation-triangle-fill fs-5"></i>
                <div>{!! session('warning') !!}</div>
            </div>
        @endif

        @if(session('error'))
            <div class="alert alert-danger border-0 bg-danger bg-opacity-10 text-danger rounded-3 mb-4 d-flex align-items-center gap-2 py-3 px-4 shadow-sm" role="alert">
                <i class="bi bi-x-circle-fill fs-5"></i>
                <div>{!! session('error') !!}</div>
            </div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger border-0 bg-danger bg-opacity-10 text-danger rounded-3 mb-4 py-3 px-4 shadow-sm" role="alert">
                <div class="d-flex align-items-center gap-2 mb-2 font-weight-bold">
                    <i class="bi bi-x-circle-fill fs-5"></i>
                    <span>Please resolve the following errors:</span>
                </div>
                <ul class="mb-0 ps-4">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')

    </main>

    <!-- Footer -->
    <footer class="container text-center py-4 border-top border-secondary border-opacity-10 text-secondary mt-5" style="font-size: 0.85rem;">
        <p class="mb-1">&copy; {{ date('Y') }} CPanel Mail Bridge. Designed for high-reliability IMAP email migrations.</p>
        <p class="mb-0 opacity-50">Enterprise Edition v1.0.0 (Laravel {{ app()->version() }})</p>
    </footer>

    <!-- Bootstrap 5 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    @yield('scripts')
</body>
</html>
