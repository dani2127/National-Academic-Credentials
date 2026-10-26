{{--
    Card layout for the sign-in screens: login, forgot/reset/confirm password, verify email.
    Sections: title, description (optional), content, footer (optional; defaults to Home / Verify links).
--}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <x-head :title="$__env->yieldContent('title')"
            :description="$__env->yieldContent('description', 'National Academic Credentials Verification System — Ethiopia')"
            :styles="['resources/css/pages/auth.css']" />
</head>
<body>
    <div class="shape shape-1"></div>
    <div class="shape shape-2"></div>
    <div class="shape shape-3"></div>

    <div class="login-container">
        <div class="login-card">
            <div class="flag-bar"><div class="f1"></div><div class="f2"></div><div class="f3"></div></div>

            <div class="login-header">
                <div class="logo">🎓</div>
                <h1>NACVS</h1>
                <p>National Academic Credentials Verification System</p>
            </div>

            <div class="login-body">
                {{-- Session Status --}}
                @if(session('status') && session('status') !== 'verification-link-sent')
                    <div class="alert alert-success mb-3">{{ session('status') }}</div>
                @endif

                {{-- Validation Errors --}}
                @if($errors->any())
                    <div class="alert alert-danger mb-3">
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
                    <a href="{{ route('home') }}"><i class="bi bi-arrow-left me-1"></i>Back to Home</a>
                    <span class="mx-2 text-muted">·</span>
                    <a href="{{ route('public.verify') }}"><i class="bi bi-qr-code-scan me-1"></i>Verify Credential</a>
                @endif
            </div>
        </div>

        <div class="text-center mt-3" style="font-size:.72rem; color:rgba(255,255,255,.45);">
            © {{ date('Y') }} NACVS — Federal Democratic Republic of Ethiopia
        </div>
    </div>
</body>
</html>
