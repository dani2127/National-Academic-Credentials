<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <x-head :title="$__env->yieldContent('title', 'Dashboard')" :styles="['resources/css/layouts/app-shell.css']">
        @stack('styles')
    </x-head>
</head>
<body>

{{-- ══ SIDEBAR OVERLAY (mobile) ══════════════════════════ --}}
<div class="nacvs-overlay" id="sidebarOverlay" data-close-sidebar></div>

{{-- ══ SIDEBAR ═════════════════════════════════════════════ --}}
<aside class="nacvs-sidebar" id="sidebar">
    <div class="nacvs-sidebar-brand">
        <div class="flag-bar"><div class="f1"></div><div class="f2"></div><div class="f3"></div></div>
        <div class="brand-title">🎓 NACVS</div>
        <div class="brand-sub">National Academic Credentials<br>Verification System</div>
    </div>

    @auth
        @include('layouts.partials.sidebar-nav')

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

@auth
    @include('layouts.partials.mobile-nav')
@endauth

@stack('scripts')
</body>
</html>
