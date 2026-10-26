<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <x-head title="Register" :styles="['resources/css/pages/register.css']" />
</head>
<body>
    <div class="reg-container">
        <div class="reg-card">
            <div class="flag-bar"><div class="f1"></div><div class="f2"></div><div class="f3"></div></div>

            <div class="reg-header">
                <div style="font-size:2.2rem">🎓</div>
                <h1>Create Account</h1>
                <p>Register for NACVS access</p>
            </div>

            <div class="reg-body">
                @if($errors->any())
                    <div class="alert alert-danger mb-3">
                        @foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach
                    </div>
                @endif

                <form method="POST" action="{{ route('register') }}">
                    @csrf

                    <div class="mb-3">
                        <label for="name" class="form-label">Full Name</label>
                        <div class="input-icon">
                            <i class="bi bi-person"></i>
                            <input id="name" type="text" class="form-control" name="name" value="{{ old('name') }}" required autofocus placeholder="Enter your full name">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="email" class="form-label">Email Address</label>
                        <div class="input-icon">
                            <i class="bi bi-envelope"></i>
                            <input id="email" type="email" class="form-control" name="email" value="{{ old('email') }}" required placeholder="Enter your email">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label">Password</label>
                        <div class="input-icon">
                            <i class="bi bi-lock"></i>
                            <input id="password" type="password" class="form-control" name="password" required placeholder="Create a password">
                        </div>
                    </div>

                    <div class="mb-4">
                        <label for="password_confirmation" class="form-label">Confirm Password</label>
                        <div class="input-icon">
                            <i class="bi bi-lock-fill"></i>
                            <input id="password_confirmation" type="password" class="form-control" name="password_confirmation" required placeholder="Confirm your password">
                        </div>
                    </div>

                    <button type="submit" class="btn btn-register">
                        <i class="bi bi-person-plus me-2"></i>Create Account
                    </button>
                </form>
            </div>

            <div class="reg-footer">
                <a href="{{ route('login') }}"><i class="bi bi-box-arrow-in-right me-1"></i>Already have an account? Sign In</a>
            </div>
        </div>

        <div class="text-center mt-3" style="font-size:.72rem; color:rgba(255,255,255,.45);">
            © {{ date('Y') }} NACVS — Federal Democratic Republic of Ethiopia
        </div>
    </div>
</body>
</html>
