<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — NACVS</title>
    <meta name="description" content="National Academic Credentials Verification System — Ethiopia">

    {{-- Bootstrap 5 --}}
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    {{-- Bootstrap Icons --}}
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    {{-- Google Fonts --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    {{-- Chart.js --}}
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>

    <style>
        :root {
            --nacvs-primary:   #0a3d62;
            --nacvs-accent:    #e74c3c;
            --nacvs-gold:      #f1c40f;
            --nacvs-success:   #27ae60;
            --nacvs-info:      #2980b9;
            --nacvs-sidebar-w: 260px;
            --nacvs-header-h:  64px;
        }

        * { box-sizing: border-box; }

        body {
            font-family: 'Inter', sans-serif;
            background: #f0f4f8;
            color: #1a202c;
            margin: 0;
        }

        /* ── SIDEBAR ─────────────────────────────── */
        .nacvs-sidebar {
            position: fixed;
            top: 0; left: 0;
            width: var(--nacvs-sidebar-w);
            height: 100vh;
            background: var(--nacvs-primary);
            display: flex;
            flex-direction: column;
            z-index: 1000;
            overflow-y: auto;
            transition: transform .3s ease;
        }

        .nacvs-sidebar-brand {
            padding: 20px 20px 16px;
            border-bottom: 1px solid rgba(255,255,255,.1);
        }

        .nacvs-sidebar-brand .brand-title {
            font-size: .85rem;
            font-weight: 700;
            color: #fff;
            letter-spacing: .5px;
            line-height: 1.3;
        }

        .nacvs-sidebar-brand .brand-sub {
            font-size: .7rem;
            color: rgba(255,255,255,.55);
            margin-top: 2px;
        }

        .nacvs-sidebar-brand .flag-bar {
            display: flex;
            height: 4px;
            border-radius: 2px;
            overflow: hidden;
            margin-bottom: 10px;
        }
        .flag-bar .f1 { background: #078930; flex: 1; }
        .flag-bar .f2 { background: #FCDD09; flex: 1; }
        .flag-bar .f3 { background: #DA121A; flex: 1; }

        .nacvs-nav-label {
            font-size: .65rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: rgba(255,255,255,.35);
            padding: 18px 20px 6px;
        }

        .nacvs-nav-link {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px 20px;
            color: rgba(255,255,255,.75);
            text-decoration: none;
            font-size: .875rem;
            font-weight: 500;
            border-radius: 0;
            transition: all .2s;
            border-left: 3px solid transparent;
        }

        .nacvs-nav-link:hover {
            color: #fff;
            background: rgba(255,255,255,.08);
            border-left-color: rgba(255,255,255,.3);
        }

        .nacvs-nav-link.active {
            color: #fff;
            background: rgba(255,255,255,.12);
            border-left-color: var(--nacvs-gold);
            font-weight: 600;
        }

        .nacvs-nav-link i { font-size: 1rem; width: 20px; text-align: center; }

        .sidebar-user {
            margin-top: auto;
            padding: 16px 20px;
            border-top: 1px solid rgba(255,255,255,.1);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .sidebar-user-avatar {
            width: 36px; height: 36px;
            border-radius: 50%;
            background: var(--nacvs-gold);
            color: var(--nacvs-primary);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: .85rem;
            flex-shrink: 0;
        }

        .sidebar-user-name { font-size: .8rem; font-weight: 600; color: #fff; }
        .sidebar-user-role { font-size: .7rem; color: rgba(255,255,255,.5); }

        /* ── MAIN CONTENT ────────────────────────── */
        .nacvs-main {
            margin-left: var(--nacvs-sidebar-w);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        /* ── TOP HEADER ─────────────────────────── */
        .nacvs-header {
            background: #fff;
            height: var(--nacvs-header-h);
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 28px;
            border-bottom: 1px solid #e2e8f0;
            position: sticky;
            top: 0;
            z-index: 100;
            box-shadow: 0 1px 3px rgba(0,0,0,.06);
        }

        .nacvs-header .page-title {
            font-size: 1.1rem;
            font-weight: 700;
            color: var(--nacvs-primary);
        }

        .nacvs-header .breadcrumb { margin: 0; font-size: .8rem; }

        /* ── PAGE BODY ───────────────────────────── */
        .nacvs-content {
            flex: 1;
            padding: 28px;
        }

        /* ── STAT CARDS ──────────────────────────── */
        .stat-card {
            background: #fff;
            border-radius: 12px;
            padding: 22px 24px;
            border: none;
            box-shadow: 0 1px 4px rgba(0,0,0,.07);
            position: relative;
            overflow: hidden;
            transition: transform .2s, box-shadow .2s;
        }

        .stat-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 16px rgba(0,0,0,.1);
        }

        .stat-card .stat-icon {
            width: 48px; height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.4rem;
            margin-bottom: 12px;
        }

        .stat-card .stat-value {
            font-size: 2rem;
            font-weight: 800;
            color: #1a202c;
            line-height: 1;
        }

        .stat-card .stat-label {
            font-size: .8rem;
            color: #718096;
            font-weight: 500;
            margin-top: 4px;
        }

        .stat-card .stat-accent {
            position: absolute;
            top: 0; right: 0;
            width: 60px; height: 100%;
            opacity: .06;
            font-size: 5rem;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        /* ── DATA TABLE ──────────────────────────── */
        .nacvs-table {
            background: #fff;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 1px 4px rgba(0,0,0,.07);
        }

        .nacvs-table .table-header {
            padding: 18px 22px;
            border-bottom: 1px solid #f0f4f8;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .nacvs-table .table-header h6 {
            font-weight: 700;
            color: #1a202c;
            margin: 0;
        }

        .nacvs-table .table { margin: 0; }
        .nacvs-table .table th {
            background: #f8fafc;
            color: #718096;
            font-size: .72rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .5px;
            border-bottom: 1px solid #e2e8f0;
            padding: 12px 16px;
        }

        .nacvs-table .table td {
            padding: 12px 16px;
            vertical-align: middle;
            border-bottom: 1px solid #f0f4f8;
            font-size: .875rem;
        }

        .nacvs-table .table tr:last-child td { border-bottom: none; }
        .nacvs-table .table tbody tr:hover { background: #f8fafc; }

        /* ── STATUS BADGES ───────────────────────── */
        .badge-status {
            font-size: .7rem;
            font-weight: 600;
            padding: 4px 10px;
            border-radius: 999px;
        }

        /* ── CARD ────────────────────────────────── */
        .nacvs-card {
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 1px 4px rgba(0,0,0,.07);
            border: none;
        }

        .nacvs-card .card-header {
            background: transparent;
            border-bottom: 1px solid #f0f4f8;
            padding: 18px 22px;
            font-weight: 700;
            font-size: .95rem;
        }

        /* ── ALERTS ──────────────────────────────── */
        .alert { border: none; border-radius: 10px; font-size: .875rem; }

        /* ── BUTTONS ─────────────────────────────── */
        .btn { border-radius: 8px; font-weight: 600; font-size: .875rem; }
        .btn-primary { background: var(--nacvs-primary); border-color: var(--nacvs-primary); }
        .btn-primary:hover { background: #07304d; border-color: #07304d; }

        /* ── RESPONSIVE ──────────────────────────── */
        @media (max-width: 768px) {
            .nacvs-sidebar { transform: translateX(-100%); }
            .nacvs-sidebar.open { transform: translateX(0); }
            .nacvs-main { margin-left: 0; }
            .nacvs-content { padding: 16px; }
        }
    </style>

    @stack('styles')
</head>
<body>

{{-- ══ SIDEBAR ═══════════════════════════════════════════ --}}
<aside class="nacvs-sidebar" id="sidebar">
    <div class="nacvs-sidebar-brand">
        <div class="flag-bar"><div class="f1"></div><div class="f2"></div><div class="f3"></div></div>
        <div class="brand-title">🎓 NACVS</div>
        <div class="brand-sub">National Academic Credentials<br>Verification System</div>
    </div>

    {{-- Dynamic nav based on role --}}
    @auth
        @if(auth()->user()->hasAnyRole(['super-admin']))
            <div class="nacvs-nav-label">Administration</div>
            <a href="{{ route('admin.dashboard') }}" class="nacvs-nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                <i class="bi bi-speedometer2"></i> Dashboard
            </a>
            <a href="{{ route('admin.users') }}" class="nacvs-nav-link {{ request()->routeIs('admin.users') ? 'active' : '' }}">
                <i class="bi bi-people"></i> Manage Users
            </a>
            <a href="{{ route('admin.institutions') }}" class="nacvs-nav-link {{ request()->routeIs('admin.institutions') ? 'active' : '' }}">
                <i class="bi bi-building"></i> Institutions
            </a>
            <a href="{{ route('admin.settings') }}" class="nacvs-nav-link {{ request()->routeIs('admin.settings') ? 'active' : '' }}">
                <i class="bi bi-gear"></i> Settings
            </a>
        @endif

        @if(auth()->user()->hasAnyRole(['ministry-admin', 'super-admin']))
            <div class="nacvs-nav-label">Ministry</div>
            <a href="{{ route('ministry.dashboard') }}" class="nacvs-nav-link {{ request()->routeIs('ministry.dashboard') ? 'active' : '' }}">
                <i class="bi bi-bar-chart-line"></i> Dashboard
            </a>
            <a href="{{ route('ministry.credentials.pending') }}" class="nacvs-nav-link {{ request()->routeIs('ministry.credentials.pending') ? 'active' : '' }}">
                <i class="bi bi-hourglass-split"></i> Pending Approval
                @php $pending = \App\Models\Graduate::heiApproved()->count() @endphp
                @if($pending > 0)<span class="badge bg-warning text-dark ms-auto">{{ $pending }}</span>@endif
            </a>
            <a href="{{ route('ministry.credentials') }}" class="nacvs-nav-link {{ request()->routeIs('ministry.credentials') ? 'active' : '' }}">
                <i class="bi bi-patch-check"></i> All Credentials
            </a>
            <a href="{{ route('ministry.fraud') }}" class="nacvs-nav-link {{ request()->routeIs('ministry.fraud') ? 'active' : '' }}">
                <i class="bi bi-shield-exclamation"></i> Fraud Flags
                @php $fraud = \App\Models\FraudFlag::where('status','open')->count() @endphp
                @if($fraud > 0)<span class="badge bg-danger ms-auto">{{ $fraud }}</span>@endif
            </a>
            <a href="{{ route('ministry.analytics') }}" class="nacvs-nav-link {{ request()->routeIs('ministry.analytics') ? 'active' : '' }}">
                <i class="bi bi-graph-up-arrow"></i> Analytics
            </a>
        @endif

        @if(auth()->user()->hasAnyRole(['hei-admin', 'hei-registrar']))
            <div class="nacvs-nav-label">HEI Portal</div>
            <a href="{{ route('hei.dashboard') }}" class="nacvs-nav-link {{ request()->routeIs('hei.dashboard') ? 'active' : '' }}">
                <i class="bi bi-speedometer2"></i> Dashboard
            </a>
            <a href="{{ route('hei.graduates.index') }}" class="nacvs-nav-link {{ request()->routeIs('hei.graduates.*') ? 'active' : '' }}">
                <i class="bi bi-mortarboard"></i> Graduates
            </a>
            <a href="{{ route('hei.graduates.create') }}" class="nacvs-nav-link {{ request()->routeIs('hei.graduates.create') ? 'active' : '' }}">
                <i class="bi bi-plus-circle"></i> Add Graduate
            </a>
            @if(auth()->user()->hasRole('hei-admin'))
            <a href="{{ route('hei.approvals') }}" class="nacvs-nav-link {{ request()->routeIs('hei.approvals') ? 'active' : '' }}">
                <i class="bi bi-check-circle"></i> Approvals
            </a>
            @endif
        @endif

        @if(auth()->user()->hasRole('graduate'))
            <div class="nacvs-nav-label">My Credential</div>
            <a href="{{ route('graduate.dashboard') }}" class="nacvs-nav-link {{ request()->routeIs('graduate.dashboard') ? 'active' : '' }}">
                <i class="bi bi-house"></i> Dashboard
            </a>
            <a href="{{ route('graduate.credential') }}" class="nacvs-nav-link {{ request()->routeIs('graduate.credential') ? 'active' : '' }}">
                <i class="bi bi-award"></i> My Credential
            </a>
            <a href="{{ route('graduate.errors.create') }}" class="nacvs-nav-link">
                <i class="bi bi-flag"></i> Report Error
            </a>
        @endif

        @if(auth()->user()->hasRole('employer'))
            <div class="nacvs-nav-label">Verification</div>
            <a href="{{ route('employer.dashboard') }}" class="nacvs-nav-link {{ request()->routeIs('employer.dashboard') ? 'active' : '' }}">
                <i class="bi bi-search"></i> Verify Credentials
            </a>
        @endif

        @if(auth()->user()->hasRole('auditor'))
            <div class="nacvs-nav-label">Audit</div>
            <a href="{{ route('auditor.dashboard') }}" class="nacvs-nav-link {{ request()->routeIs('auditor.dashboard') ? 'active' : '' }}">
                <i class="bi bi-journal-text"></i> Audit Logs
            </a>
        @endif

        <div class="nacvs-nav-label">General</div>
        <a href="{{ route('public.verify') }}" class="nacvs-nav-link">
            <i class="bi bi-qr-code-scan"></i> Public Verify
        </a>
    @endauth

    {{-- User info at bottom --}}
    @auth
    <div class="sidebar-user">
        <div class="sidebar-user-avatar">{{ strtoupper(substr(auth()->user()->name, 0, 2)) }}</div>
        <div>
            <div class="sidebar-user-name">{{ Str::limit(auth()->user()->name, 20) }}</div>
            <div class="sidebar-user-role">{{ auth()->user()->roles->first()?->name ?? 'No Role' }}</div>
        </div>
    </div>
    @endauth
</aside>

{{-- ══ MAIN ════════════════════════════════════════════════ --}}
<div class="nacvs-main">

    {{-- Header --}}
    <header class="nacvs-header">
        <div>
            <div class="page-title">@yield('page-title', 'Dashboard')</div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                    @yield('breadcrumb')
                </ol>
            </nav>
        </div>
        <div class="d-flex align-items-center gap-3">
            {{-- Language switcher --}}
            <div class="dropdown">
                <button class="btn btn-sm btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown">
                    <i class="bi bi-translate"></i> {{ strtoupper(app()->getLocale()) }}
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><a class="dropdown-item {{ app()->getLocale() == 'en' ? 'active' : '' }}" href="{{ route('lang.switch','en') }}">🇬🇧 English</a></li>
                    <li><a class="dropdown-item {{ app()->getLocale() == 'am' ? 'active' : '' }}" href="{{ route('lang.switch','am') }}">🇪🇹 አማርኛ</a></li>
                </ul>
            </div>

            {{-- User menu --}}
            @auth
            <div class="dropdown">
                <button class="btn btn-sm btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown">
                    <i class="bi bi-person-circle"></i> {{ Str::limit(auth()->user()->name, 15) }}
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><a class="dropdown-item" href="{{ route('profile.edit') }}"><i class="bi bi-person me-2"></i>Profile</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="dropdown-item text-danger"><i class="bi bi-box-arrow-right me-2"></i>Logout</button>
                        </form>
                    </li>
                </ul>
            </div>
            @endauth
        </div>
    </header>

    {{-- Flash Messages --}}
    <div class="px-4 pt-3">
        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif
        @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif
    </div>

    {{-- Page Content --}}
    <main class="nacvs-content">
        @yield('content')
    </main>

    <footer class="text-center py-3 text-muted" style="font-size:.75rem; border-top:1px solid #e2e8f0;">
        © {{ date('Y') }} NACVS — Federal Democratic Republic of Ethiopia · Ministry of Education
    </footer>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
// Mobile sidebar toggle
document.addEventListener('DOMContentLoaded', () => {
    const toggleBtn = document.getElementById('sidebarToggle');
    const sidebar   = document.getElementById('sidebar');
    if (toggleBtn) {
        toggleBtn.addEventListener('click', () => sidebar.classList.toggle('open'));
    }
    // Auto-dismiss alerts
    setTimeout(() => {
        document.querySelectorAll('.alert.fade.show').forEach(el => {
            new bootstrap.Alert(el).close();
        });
    }, 5000);
});
</script>

@stack('scripts')
</body>
</html>
