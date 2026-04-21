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
            --nacvs-header-h:  60px;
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
            z-index: 1050;
            overflow-y: auto;
            overflow-x: hidden;
            transition: transform .28s cubic-bezier(.4,0,.2,1);
            -webkit-overflow-scrolling: touch;
        }

        /* Sidebar overlay backdrop (mobile only) */
        .nacvs-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,.55);
            z-index: 1040;
            opacity: 0;
            transition: opacity .28s ease;
        }
        .nacvs-overlay.visible {
            display: block;
            opacity: 1;
        }

        .nacvs-sidebar-brand {
            padding: 18px 20px 14px;
            border-bottom: 1px solid rgba(255,255,255,.1);
            flex-shrink: 0;
        }

        .nacvs-sidebar-brand .brand-title {
            font-size: .88rem;
            font-weight: 700;
            color: #fff;
            letter-spacing: .5px;
            line-height: 1.3;
        }

        .nacvs-sidebar-brand .brand-sub {
            font-size: .68rem;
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
            font-size: .62rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: rgba(255,255,255,.35);
            padding: 16px 20px 5px;
        }

        .nacvs-nav-link {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 11px 20px;
            color: rgba(255,255,255,.78);
            text-decoration: none;
            font-size: .875rem;
            font-weight: 500;
            transition: all .2s;
            border-left: 3px solid transparent;
            white-space: nowrap;
            min-height: 44px;
        }

        .nacvs-nav-link:hover {
            color: #fff;
            background: rgba(255,255,255,.08);
            border-left-color: rgba(255,255,255,.3);
        }

        .nacvs-nav-link.active {
            color: #fff;
            background: rgba(255,255,255,.13);
            border-left-color: var(--nacvs-gold);
            font-weight: 600;
        }

        .nacvs-nav-link i {
            font-size: 1.05rem;
            width: 22px;
            text-align: center;
            flex-shrink: 0;
            line-height: 1;
        }

        .sidebar-user {
            margin-top: auto;
            padding: 14px 20px;
            border-top: 1px solid rgba(255,255,255,.1);
            display: flex;
            align-items: center;
            gap: 10px;
            flex-shrink: 0;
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
        .sidebar-user-role { font-size: .68rem; color: rgba(255,255,255,.5); }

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
            padding: 0 20px;
            border-bottom: 1px solid #e2e8f0;
            position: sticky;
            top: 0;
            z-index: 100;
            box-shadow: 0 1px 3px rgba(0,0,0,.06);
            gap: 12px;
        }

        .nacvs-header .header-left {
            display: flex;
            align-items: center;
            gap: 12px;
            min-width: 0;
            flex: 1;
        }

        .nacvs-header .page-title {
            font-size: 1rem;
            font-weight: 700;
            color: var(--nacvs-primary);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .nacvs-header .breadcrumb {
            margin: 0;
            font-size: .75rem;
        }

        .nacvs-header .header-right {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-shrink: 0;
        }

        /* Hamburger button */
        .btn-hamburger {
            display: none;
            background: none;
            border: none;
            padding: 6px 8px;
            color: var(--nacvs-primary);
            font-size: 1.4rem;
            line-height: 1;
            cursor: pointer;
            border-radius: 8px;
            transition: background .2s;
            flex-shrink: 0;
        }
        .btn-hamburger:hover { background: #f0f4f8; }

        /* ── PAGE BODY ───────────────────────────── */
        .nacvs-content {
            flex: 1;
            padding: 24px;
        }

        /* ── STAT CARDS ──────────────────────────── */
        .stat-card {
            background: #fff;
            border-radius: 12px;
            padding: 18px 20px;
            border: none;
            box-shadow: 0 1px 4px rgba(0,0,0,.07);
            position: relative;
            overflow: hidden;
            transition: transform .2s, box-shadow .2s;
            height: 100%;
        }

        .stat-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 16px rgba(0,0,0,.1);
        }

        .stat-card .stat-icon {
            width: 44px; height: 44px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.3rem;
            flex-shrink: 0;
            margin-bottom: 10px;
        }

        .stat-card .stat-value {
            font-size: 1.9rem;
            font-weight: 800;
            color: #1a202c;
            line-height: 1;
        }

        .stat-card .stat-label {
            font-size: .77rem;
            color: #718096;
            font-weight: 500;
            margin-top: 4px;
        }

        /* ── DATA TABLE ──────────────────────────── */
        .nacvs-table {
            background: #fff;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 1px 4px rgba(0,0,0,.07);
        }

        .nacvs-table .table-header {
            padding: 16px 20px;
            border-bottom: 1px solid #f0f4f8;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 8px;
        }

        .nacvs-table .table-header h6 {
            font-weight: 700;
            color: #1a202c;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .nacvs-table .table { margin: 0; }
        .nacvs-table .table th {
            background: #f8fafc;
            color: #718096;
            font-size: .7rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .5px;
            border-bottom: 1px solid #e2e8f0;
            padding: 11px 14px;
            white-space: nowrap;
        }

        .nacvs-table .table td {
            padding: 11px 14px;
            vertical-align: middle;
            border-bottom: 1px solid #f0f4f8;
            font-size: .85rem;
        }

        .nacvs-table .table tr:last-child td { border-bottom: none; }
        .nacvs-table .table tbody tr:hover { background: #f8fafc; }

        /* ── STATUS BADGES ───────────────────────── */
        .badge-status {
            font-size: .68rem;
            font-weight: 600;
            padding: 4px 10px;
            border-radius: 999px;
        }

        /* ── CARD ─────────────────────────────────── */
        .nacvs-card {
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 1px 4px rgba(0,0,0,.07);
            border: none;
        }

        .nacvs-card .card-header {
            background: transparent;
            border-bottom: 1px solid #f0f4f8;
            padding: 16px 20px;
            font-weight: 700;
            font-size: .92rem;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        /* ── ALERTS ──────────────────────────────── */
        .alert { border: none; border-radius: 10px; font-size: .875rem; }

        /* ── BUTTONS ─────────────────────────────── */
        .btn { border-radius: 8px; font-weight: 600; font-size: .875rem; }
        .btn-primary { background: var(--nacvs-primary); border-color: var(--nacvs-primary); }
        .btn-primary:hover { background: #07304d; border-color: #07304d; }

        /* ── MOBILE BOTTOM NAV ───────────────────── */
        .mobile-bottom-nav {
            position: fixed;
            bottom: 0; left: 0; right: 0;
            background: var(--nacvs-primary);
            z-index: 999;
            border-top: 1px solid rgba(255,255,255,.12);
            padding: 4px 0 max(4px, env(safe-area-inset-bottom));
        }

        .mobile-bottom-nav .nav-items {
            display: flex;
            justify-content: space-around;
            align-items: center;
        }

        .mobile-bottom-nav .nav-item {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 2px;
            color: rgba(255,255,255,.6);
            text-decoration: none;
            font-size: .58rem;
            font-weight: 600;
            padding: 6px 8px;
            border-radius: 8px;
            transition: all .2s;
            min-width: 52px;
            text-align: center;
            background: none;
            border: none;
            cursor: pointer;
        }

        .mobile-bottom-nav .nav-item i {
            font-size: 1.2rem;
            display: block;
            line-height: 1;
        }

        .mobile-bottom-nav .nav-item.active,
        .mobile-bottom-nav .nav-item:hover {
            color: #fff;
            background: rgba(255,255,255,.1);
        }

        /* ── RESPONSIVE ──────────────────────────── */
        @media (max-width: 991.98px) {
            .nacvs-sidebar {
                transform: translateX(-100%);
                box-shadow: none;
            }
            .nacvs-sidebar.open {
                transform: translateX(0);
                box-shadow: 4px 0 24px rgba(0,0,0,.35);
            }
            .nacvs-main { margin-left: 0; }
            .nacvs-content { padding: 14px; padding-bottom: 80px; }
            .btn-hamburger { display: flex; align-items: center; }
        }

        @media (max-width: 575.98px) {
            .nacvs-header { padding: 0 12px; }
            .nacvs-header .page-title { font-size: .85rem; }
            .nacvs-content { padding: 10px; padding-bottom: 80px; }
            .stat-card { padding: 14px 16px; }
            .stat-card .stat-value { font-size: 1.6rem; }
            .stat-card .stat-icon { width: 36px; height: 36px; font-size: 1rem; border-radius: 8px; }
            .nacvs-header .breadcrumb { display: none; }
            .lang-text { display: none; }
            .nacvs-table .table-header { padding: 12px 14px; }
        }

        @media (min-width: 992px) {
            .nacvs-overlay { display: none !important; }
            .mobile-bottom-nav { display: none !important; }
        }
    </style>

    @stack('styles')
</head>
<body>

{{-- ══ SIDEBAR OVERLAY (mobile) ══════════════════════════ --}}
<div class="nacvs-overlay" id="sidebarOverlay" onclick="closeSidebar()"></div>

{{-- ══ SIDEBAR ═════════════════════════════════════════════ --}}
<aside class="nacvs-sidebar" id="sidebar">
    <div class="nacvs-sidebar-brand">
        <div class="flag-bar"><div class="f1"></div><div class="f2"></div><div class="f3"></div></div>
        <div class="brand-title">🎓 NACVS</div>
        <div class="brand-sub">National Academic Credentials<br>Verification System</div>
    </div>

    @auth
        @if(auth()->user()->hasAnyRole(['super-admin']))
            <div class="nacvs-nav-label">Administration</div>
            <a href="{{ route('admin.dashboard') }}" class="nacvs-nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" onclick="closeSidebar()">
                <i class="bi bi-speedometer2"></i><span>Dashboard</span>
            </a>
            <a href="{{ route('admin.users') }}" class="nacvs-nav-link {{ request()->routeIs('admin.users') ? 'active' : '' }}" onclick="closeSidebar()">
                <i class="bi bi-people"></i><span>Manage Users</span>
            </a>
            <a href="{{ route('admin.institutions') }}" class="nacvs-nav-link {{ request()->routeIs('admin.institutions') ? 'active' : '' }}" onclick="closeSidebar()">
                <i class="bi bi-building"></i><span>Institutions</span>
            </a>
            <a href="{{ route('admin.settings') }}" class="nacvs-nav-link {{ request()->routeIs('admin.settings') ? 'active' : '' }}" onclick="closeSidebar()">
                <i class="bi bi-gear"></i><span>Settings</span>
            </a>
        @endif

        @if(auth()->user()->hasAnyRole(['ministry-admin', 'super-admin']))
            <div class="nacvs-nav-label">Ministry</div>
            <a href="{{ route('ministry.dashboard') }}" class="nacvs-nav-link {{ request()->routeIs('ministry.dashboard') ? 'active' : '' }}" onclick="closeSidebar()">
                <i class="bi bi-bar-chart-line"></i><span>Dashboard</span>
            </a>
            <a href="{{ route('ministry.credentials.pending') }}" class="nacvs-nav-link {{ request()->routeIs('ministry.credentials.pending') ? 'active' : '' }}" onclick="closeSidebar()">
                <i class="bi bi-hourglass-split"></i>
                <span>Pending Approval</span>
                @php $pending = \App\Models\Graduate::heiApproved()->count() @endphp
                @if($pending > 0)<span class="badge bg-warning text-dark ms-auto">{{ $pending }}</span>@endif
            </a>
            <a href="{{ route('ministry.credentials') }}" class="nacvs-nav-link {{ request()->routeIs('ministry.credentials') ? 'active' : '' }}" onclick="closeSidebar()">
                <i class="bi bi-patch-check"></i><span>All Credentials</span>
            </a>
            <a href="{{ route('ministry.fraud') }}" class="nacvs-nav-link {{ request()->routeIs('ministry.fraud') ? 'active' : '' }}" onclick="closeSidebar()">
                <i class="bi bi-shield-exclamation"></i>
                <span>Fraud Flags</span>
                @php $fraud = \App\Models\FraudFlag::where('status','open')->count() @endphp
                @if($fraud > 0)<span class="badge bg-danger ms-auto">{{ $fraud }}</span>@endif
            </a>
            <a href="{{ route('ministry.analytics') }}" class="nacvs-nav-link {{ request()->routeIs('ministry.analytics') ? 'active' : '' }}" onclick="closeSidebar()">
                <i class="bi bi-graph-up-arrow"></i><span>Analytics</span>
            </a>
        @endif

        @if(auth()->user()->hasAnyRole(['hei-admin', 'hei-registrar']))
            <div class="nacvs-nav-label">HEI Portal</div>
            <a href="{{ route('hei.dashboard') }}" class="nacvs-nav-link {{ request()->routeIs('hei.dashboard') ? 'active' : '' }}" onclick="closeSidebar()">
                <i class="bi bi-speedometer2"></i><span>Dashboard</span>
            </a>
            <a href="{{ route('hei.graduates.index') }}" class="nacvs-nav-link {{ request()->routeIs('hei.graduates.*') ? 'active' : '' }}" onclick="closeSidebar()">
                <i class="bi bi-mortarboard"></i><span>Graduates</span>
            </a>
            <a href="{{ route('hei.graduates.create') }}" class="nacvs-nav-link {{ request()->routeIs('hei.graduates.create') ? 'active' : '' }}" onclick="closeSidebar()">
                <i class="bi bi-plus-circle"></i><span>Add Graduate</span>
            </a>
            @if(auth()->user()->hasRole('hei-admin'))
            <a href="{{ route('hei.approvals') }}" class="nacvs-nav-link {{ request()->routeIs('hei.approvals') ? 'active' : '' }}" onclick="closeSidebar()">
                <i class="bi bi-check-circle"></i><span>Approvals</span>
            </a>
            @endif
        @endif

        @if(auth()->user()->hasRole('graduate'))
            <div class="nacvs-nav-label">My Credential</div>
            <a href="{{ route('graduate.dashboard') }}" class="nacvs-nav-link {{ request()->routeIs('graduate.dashboard') ? 'active' : '' }}" onclick="closeSidebar()">
                <i class="bi bi-house"></i><span>Dashboard</span>
            </a>
            <a href="{{ route('graduate.credential') }}" class="nacvs-nav-link {{ request()->routeIs('graduate.credential') ? 'active' : '' }}" onclick="closeSidebar()">
                <i class="bi bi-award"></i><span>My Credential</span>
            </a>
            <a href="{{ route('graduate.errors.create') }}" class="nacvs-nav-link" onclick="closeSidebar()">
                <i class="bi bi-flag"></i><span>Report Error</span>
            </a>
        @endif

        @if(auth()->user()->hasRole('employer'))
            <div class="nacvs-nav-label">Verification</div>
            <a href="{{ route('employer.dashboard') }}" class="nacvs-nav-link {{ request()->routeIs('employer.dashboard') ? 'active' : '' }}" onclick="closeSidebar()">
                <i class="bi bi-search"></i><span>Verify Credentials</span>
            </a>
        @endif

        @if(auth()->user()->hasRole('auditor'))
            <div class="nacvs-nav-label">Audit</div>
            <a href="{{ route('auditor.dashboard') }}" class="nacvs-nav-link {{ request()->routeIs('auditor.dashboard') ? 'active' : '' }}" onclick="closeSidebar()">
                <i class="bi bi-journal-text"></i><span>Audit Logs</span>
            </a>
        @endif

        @if(auth()->user()->hasAnyRole(['chatbot-admin','super-admin']))
            <div class="nacvs-nav-label">🤖 AI Chatbot</div>
            <a href="{{ route('chatbot.admin.dashboard') }}" class="nacvs-nav-link {{ request()->routeIs('chatbot.admin.dashboard') ? 'active' : '' }}" onclick="closeSidebar()">
                <i class="bi bi-speedometer2"></i><span>Bot Dashboard</span>
            </a>
            <a href="{{ route('chatbot.admin.faqs') }}" class="nacvs-nav-link {{ request()->routeIs('chatbot.admin.faqs') ? 'active' : '' }}" onclick="closeSidebar()">
                <i class="bi bi-book"></i><span>Knowledge Base</span>
            </a>
            <a href="{{ route('chatbot.admin.escalations') }}" class="nacvs-nav-link {{ request()->routeIs('chatbot.admin.escalations') ? 'active' : '' }}" onclick="closeSidebar()">
                <i class="bi bi-exclamation-triangle"></i><span>Escalations</span>
            </a>
            <a href="{{ route('chatbot.admin.conversations') }}" class="nacvs-nav-link {{ request()->routeIs('chatbot.admin.conversations*') ? 'active' : '' }}" onclick="closeSidebar()">
                <i class="bi bi-chat-left-text"></i><span>Conversations</span>
            </a>
        @endif

        <div class="nacvs-nav-label">General</div>
        <a href="{{ route('public.verify') }}" class="nacvs-nav-link" onclick="closeSidebar()">
            <i class="bi bi-qr-code-scan"></i><span>Public Verify</span>
        </a>

        <div class="sidebar-user">
            <div class="sidebar-user-avatar">{{ strtoupper(substr(auth()->user()->name, 0, 2)) }}</div>
            <div style="min-width:0; overflow:hidden;">
                <div class="sidebar-user-name">{{ Str::limit(auth()->user()->name, 18) }}</div>
                <div class="sidebar-user-role">{{ auth()->user()->roles->first()?->name ?? 'No Role' }}</div>
            </div>
        </div>
    @endauth
</aside>

{{-- ══ MAIN ════════════════════════════════════════════════ --}}
<div class="nacvs-main">

    <header class="nacvs-header">
        <div class="header-left">
            <button class="btn-hamburger" id="sidebarToggle" aria-label="Open menu">
                <i class="bi bi-list"></i>
            </button>
            <div style="min-width:0;">
                <div class="page-title">@yield('page-title', 'Dashboard')</div>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                        @yield('breadcrumb')
                    </ol>
                </nav>
            </div>
        </div>
        <div class="header-right">
            <div class="dropdown">
                <button class="btn btn-sm btn-outline-secondary dropdown-toggle px-2" data-bs-toggle="dropdown">
                    <i class="bi bi-translate"></i>
                    <span class="lang-text ms-1">{{ strtoupper(app()->getLocale()) }}</span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><a class="dropdown-item {{ app()->getLocale() == 'en' ? 'active' : '' }}" href="{{ route('lang.switch','en') }}">🇬🇧 English</a></li>
                    <li><a class="dropdown-item {{ app()->getLocale() == 'am' ? 'active' : '' }}" href="{{ route('lang.switch','am') }}">🇪🇹 አማርኛ</a></li>
                </ul>
            </div>
            @auth
            <div class="dropdown">
                <button class="btn btn-sm btn-outline-secondary dropdown-toggle px-2" data-bs-toggle="dropdown">
                    <i class="bi bi-person-circle"></i>
                    <span class="d-none d-sm-inline ms-1">{{ Str::limit(auth()->user()->name, 12) }}</span>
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

    <div class="px-3 pt-3">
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

    <main class="nacvs-content">
        @yield('content')
    </main>

    <footer class="text-center py-3 text-muted d-none d-md-block" style="font-size:.73rem; border-top:1px solid #e2e8f0;">
        © {{ date('Y') }} NACVS — Federal Democratic Republic of Ethiopia · Ministry of Education
    </footer>
</div>

{{-- ══ MOBILE BOTTOM NAV ══════════════════════════════════ --}}
@auth
<nav class="mobile-bottom-nav d-lg-none">
    <div class="nav-items">
        @if(auth()->user()->hasAnyRole(['super-admin']))
            <a href="{{ route('admin.dashboard') }}" class="nav-item {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                <i class="bi bi-speedometer2"></i><span>Dashboard</span>
            </a>
            <a href="{{ route('admin.users') }}" class="nav-item {{ request()->routeIs('admin.users') ? 'active' : '' }}">
                <i class="bi bi-people"></i><span>Users</span>
            </a>
            <a href="{{ route('admin.institutions') }}" class="nav-item {{ request()->routeIs('admin.institutions') ? 'active' : '' }}">
                <i class="bi bi-building"></i><span>Institutions</span>
            </a>
        @elseif(auth()->user()->hasRole('ministry-admin'))
            <a href="{{ route('ministry.dashboard') }}" class="nav-item {{ request()->routeIs('ministry.dashboard') ? 'active' : '' }}">
                <i class="bi bi-bar-chart-line"></i><span>Dashboard</span>
            </a>
            <a href="{{ route('ministry.credentials.pending') }}" class="nav-item {{ request()->routeIs('ministry.credentials.pending') ? 'active' : '' }}">
                <i class="bi bi-hourglass-split"></i><span>Pending</span>
            </a>
            <a href="{{ route('ministry.credentials') }}" class="nav-item {{ request()->routeIs('ministry.credentials') ? 'active' : '' }}">
                <i class="bi bi-patch-check"></i><span>Credentials</span>
            </a>
        @elseif(auth()->user()->hasAnyRole(['hei-admin','hei-registrar']))
            <a href="{{ route('hei.dashboard') }}" class="nav-item {{ request()->routeIs('hei.dashboard') ? 'active' : '' }}">
                <i class="bi bi-speedometer2"></i><span>Dashboard</span>
            </a>
            <a href="{{ route('hei.graduates.index') }}" class="nav-item {{ request()->routeIs('hei.graduates.*') ? 'active' : '' }}">
                <i class="bi bi-mortarboard"></i><span>Graduates</span>
            </a>
            <a href="{{ route('hei.graduates.create') }}" class="nav-item {{ request()->routeIs('hei.graduates.create') ? 'active' : '' }}">
                <i class="bi bi-plus-circle"></i><span>Add</span>
            </a>
        @elseif(auth()->user()->hasRole('graduate'))
            <a href="{{ route('graduate.dashboard') }}" class="nav-item {{ request()->routeIs('graduate.dashboard') ? 'active' : '' }}">
                <i class="bi bi-house"></i><span>Home</span>
            </a>
            <a href="{{ route('graduate.credential') }}" class="nav-item {{ request()->routeIs('graduate.credential') ? 'active' : '' }}">
                <i class="bi bi-award"></i><span>Credential</span>
            </a>
        @elseif(auth()->user()->hasRole('employer'))
            <a href="{{ route('employer.dashboard') }}" class="nav-item {{ request()->routeIs('employer.dashboard') ? 'active' : '' }}">
                <i class="bi bi-search"></i><span>Verify</span>
            </a>
        @elseif(auth()->user()->hasRole('auditor'))
            <a href="{{ route('auditor.dashboard') }}" class="nav-item {{ request()->routeIs('auditor.dashboard') ? 'active' : '' }}">
                <i class="bi bi-journal-text"></i><span>Audit Logs</span>
            </a>
        @endif
        <button class="nav-item" onclick="toggleSidebar()">
            <i class="bi bi-list"></i><span>Menu</span>
        </button>
    </div>
</nav>
@endauth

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
