{{--
    Layout for the public verification pages (verify form, verification result).
    Sections: title, heading, subheading (optional), content.
--}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <x-head :title="$__env->yieldContent('title')" :styles="['resources/css/pages/public.css']" />
</head>
<body>
<a href="#main-content" class="skip-link">{{ __('Skip to main content') }}</a>

<header class="public-hero">
    <div class="container">
        <nav class="public-nav" aria-label="{{ __('Site') }}">
            <a href="{{ route('home') }}" class="public-brand"><x-logo :size="30" /><span>NACVS</span></a>
            <div class="d-flex align-items-center gap-2">
                <button type="button" class="btn btn-sm btn-outline-light theme-toggle" data-theme-toggle aria-label="{{ __('Theme') }}">
                    <i class="ph-duotone ph-circle-half" aria-hidden="true"></i>
                    <i class="ph-duotone ph-sun" aria-hidden="true"></i>
                    <i class="ph-duotone ph-moon-stars" aria-hidden="true"></i>
                </button>
                @auth
                    <a href="{{ route(auth()->user()->getDashboardRoute()) }}" class="btn btn-sm btn-outline-light">{{ __('Dashboard') }}</a>
                @else
                    <a href="{{ route('login') }}" class="btn btn-sm btn-outline-light">{{ __('Login') }}</a>
                @endauth
            </div>
        </nav>
        <div class="public-hero-body">
            <h1>@yield('heading')</h1>
            @hasSection('subheading')
                <p class="mb-0">@yield('subheading')</p>
            @endif
        </div>
    </div>
</header>

<main id="main-content" tabindex="-1" class="container py-4 py-md-5">
    @yield('content')
</main>

@include('partials.chat-widget')
</body>
</html>
