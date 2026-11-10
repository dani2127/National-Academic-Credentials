<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <x-head :title="$__env->yieldContent('title', __('Dashboard'))" :styles="['resources/css/layouts/app-shell.css']">
        @stack('styles')
    </x-head>
</head>
<body>
<a href="#main-content" class="skip-link">{{ __('Skip to main content') }}</a>

{{-- ══ SIDEBAR OVERLAY (mobile) ══════════════════════════ --}}
<div class="nacvs-overlay" id="sidebarOverlay" data-close-sidebar></div>

{{-- ══ SIDEBAR ═════════════════════════════════════════════ --}}
<aside class="nacvs-sidebar" id="sidebar">
    <div class="nacvs-sidebar-brand">
        <div class="flag-bar"><div class="f1"></div><div class="f2"></div><div class="f3"></div></div>
        <a href="{{ route('dashboard') }}" class="brand-title"><x-logo :size="26" /> NACVS</a>
        <div class="brand-sub">National Academic Credentials<br>Verification System</div>
    </div>

    @auth
        <nav aria-label="{{ __('Main menu') }}">
            @include('layouts.partials.sidebar-nav')
        </nav>

        <div class="sidebar-user">
            <div class="sidebar-user-avatar" aria-hidden="true">{{ strtoupper(substr(auth()->user()->name, 0, 2)) }}</div>
            <div class="sidebar-user-info">
                <div class="sidebar-user-name">{{ Str::limit(auth()->user()->name, 18) }}</div>
                <div class="sidebar-user-role">{{ auth()->user()->roles->first()?->name ?? __('No Role') }}</div>
            </div>
        </div>
    @endauth
</aside>

{{-- ══ MAIN ════════════════════════════════════════════════ --}}
<div class="nacvs-main">

    <header class="nacvs-header">
        <div class="header-left">
            <button type="button" class="btn-hamburger" id="sidebarToggle" aria-label="{{ __('Open menu') }}" aria-controls="sidebar">
                <i class="ph-duotone ph-list" aria-hidden="true"></i>
            </button>
            <div class="header-title">
                {{-- Pages set an icon with @section('page-icon', 'gear-six') (Phosphor icon name) --}}
                <h1 class="page-title">
                    @hasSection('page-icon')<i class="ph-duotone ph-@yield('page-icon')" aria-hidden="true"></i>@endif
                    <span class="text-truncate">@yield('page-title', __('Dashboard'))</span>
                </h1>
                <nav aria-label="{{ __('Breadcrumb') }}">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">{{ __('Home') }}</a></li>
                        @yield('breadcrumb')
                    </ol>
                </nav>
            </div>
        </div>
        <div class="header-right">
            <button type="button" class="btn btn-sm btn-outline-secondary px-2 theme-toggle" data-theme-toggle aria-label="{{ __('Theme') }}">
                <i class="ph-duotone ph-circle-half" aria-hidden="true"></i>
                <i class="ph-duotone ph-sun" aria-hidden="true"></i>
                <i class="ph-duotone ph-moon-stars" aria-hidden="true"></i>
            </button>
            <div class="dropdown">
                <button type="button" class="btn btn-sm btn-outline-secondary dropdown-toggle px-2" data-bs-toggle="dropdown" aria-expanded="false" aria-label="{{ __('Language') }}">
                    <i class="ph-duotone ph-translate" aria-hidden="true"></i>
                    <span class="lang-text ms-1">{{ strtoupper(app()->getLocale()) }}</span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><a class="dropdown-item {{ app()->getLocale() == 'en' ? 'active' : '' }}" href="{{ route('lang.switch','en') }}" lang="en">English</a></li>
                    <li><a class="dropdown-item {{ app()->getLocale() == 'am' ? 'active' : '' }}" href="{{ route('lang.switch','am') }}" lang="am">አማርኛ</a></li>
                </ul>
            </div>
            @auth
            <div class="dropdown">
                <button type="button" class="btn btn-sm btn-outline-secondary dropdown-toggle px-2" data-bs-toggle="dropdown" aria-expanded="false" aria-label="{{ __('Account') }}">
                    <i class="ph-duotone ph-user-circle" aria-hidden="true"></i>
                    <span class="d-none d-sm-inline ms-1">{{ Str::limit(auth()->user()->name, 12) }}</span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><a class="dropdown-item" href="{{ route('profile.edit') }}"><i class="ph-duotone ph-user me-2" aria-hidden="true"></i>{{ __('Profile') }}</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="dropdown-item text-danger"><i class="ph-duotone ph-sign-out me-2" aria-hidden="true"></i>{{ __('Logout') }}</button>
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
                <i class="ph-duotone ph-check-circle me-2" aria-hidden="true"></i>{{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="{{ __('Close') }}"></button>
            </div>
        @endif
        @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="ph-duotone ph-warning me-2" aria-hidden="true"></i>{{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="{{ __('Close') }}"></button>
            </div>
        @endif
    </div>

    <main class="nacvs-content" id="main-content" tabindex="-1">
        @yield('content')
    </main>

    <footer class="nacvs-footer text-center py-3 text-muted d-none d-md-block">
        © {{ date('Y') }} NACVS — Federal Democratic Republic of Ethiopia · Ministry of Education
    </footer>
</div>

@auth
    @include('layouts.partials.mobile-nav')
@endauth

@stack('scripts')
</body>
</html>
