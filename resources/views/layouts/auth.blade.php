{{--
    Card layout for the sign-in screens: login, register, forgot/reset/confirm password, verify email.
    Sections: title, description (optional), heading + subheading (optional; default NACVS),
    content, footer (optional; defaults to Home / Verify links).
--}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <x-head :title="$__env->yieldContent('title')"
            :description="$__env->yieldContent('description', 'National Academic Credentials Verification System — Ethiopia')"
            :styles="['resources/css/pages/auth.css']" />
</head>
<body class="auth-page">
    <div class="shape shape-1" aria-hidden="true"></div>
    <div class="shape shape-2" aria-hidden="true"></div>
    <div class="shape shape-3" aria-hidden="true"></div>

    <button type="button" class="btn btn-sm btn-outline-light theme-toggle auth-theme-toggle" data-theme-toggle aria-label="{{ __('Theme') }}">
        <i class="ph-duotone ph-circle-half" aria-hidden="true"></i>
        <i class="ph-duotone ph-sun" aria-hidden="true"></i>
        <i class="ph-duotone ph-moon-stars" aria-hidden="true"></i>
    </button>

    <main class="login-container">
        <div class="login-card">
            <div class="flag-bar"><div class="f1"></div><div class="f2"></div><div class="f3"></div></div>

            <div class="login-header">
                <a href="{{ route('home') }}" class="d-inline-block mb-2" aria-label="NACVS {{ __('Home') }}"><x-logo :size="48" /></a>
                <h1>@yield('heading', 'NACVS')</h1>
                <p>@yield('subheading', 'National Academic Credentials Verification System')</p>
            </div>

            <div class="login-body">
                {{-- Session Status --}}
                @if(session('status') && session('status') !== 'verification-link-sent')
                    <div class="alert alert-success mb-3" role="status">{{ session('status') }}</div>
                @endif

                {{-- Validation Errors --}}
                @if($errors->any())
                    <div class="alert alert-danger mb-3" role="alert">
                        @foreach($errors->all() as $error)
                            <div>{{ $error }}</div>
                        @endforeach
                    </div>
                @endif

                @yield('content')
            </div>

            <div class="login-footer">
                @hasSection('footer')
                    @yield('footer')
                @else
                    <a href="{{ route('home') }}"><i class="ph-duotone ph-arrow-left me-1" aria-hidden="true"></i>{{ __('Back to Home') }}</a>
                    <span class="mx-2 text-muted" aria-hidden="true">·</span>
                    <a href="{{ route('public.verify') }}"><i class="ph-duotone ph-scan me-1" aria-hidden="true"></i>{{ __('Verify Credential') }}</a>
                @endif
            </div>
        </div>

        <p class="auth-copyright text-center mt-3">
            © {{ date('Y') }} NACVS — Federal Democratic Republic of Ethiopia
        </p>
    </main>
</body>
</html>
