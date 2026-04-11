<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Login — NACVS</title>
    <meta name="description" content="Login to the National Academic Credentials Verification System">

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        :root {
            --nacvs-primary: #0a3d62;
            --nacvs-accent: #e74c3c;
            --nacvs-gold: #f1c40f;
        }

        * { box-sizing: border-box; }

        body {
            font-family: 'Inter', sans-serif;
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #0a3d62 0%, #1a5276 40%, #154360 100%);
            position: relative;
            overflow: hidden;
        }

        /* Subtle pattern overlay */
        body::before {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0; bottom: 0;
            background: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ffffff' fill-opacity='0.03'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
            z-index: 0;
        }

        .login-container {
            position: relative;
            z-index: 1;
            width: 100%;
            max-width: 440px;
            padding: 20px;
        }

        .login-card {
            background: #fff;
            border-radius: 16px;
            box-shadow: 0 25px 60px rgba(0,0,0,.3);
            overflow: hidden;
        }

        /* Ethiopian flag bar at top */
        .flag-bar {
            display: flex;
            height: 5px;
        }
        .flag-bar .f1 { background: #078930; flex: 1; }
        .flag-bar .f2 { background: #FCDD09; flex: 1; }
        .flag-bar .f3 { background: #DA121A; flex: 1; }

        .login-header {
            padding: 36px 36px 20px;
            text-align: center;
        }

        .login-header .logo {
            font-size: 2.2rem;
            margin-bottom: 8px;
        }

        .login-header h1 {
            font-size: 1.2rem;
            font-weight: 800;
            color: var(--nacvs-primary);
            margin: 0 0 4px;
            letter-spacing: .3px;
        }

        .login-header p {
            font-size: .8rem;
            color: #718096;
            margin: 0;
        }

        .login-body {
            padding: 8px 36px 36px;
        }

        .form-label {
            font-size: .8rem;
            font-weight: 600;
            color: #4a5568;
            margin-bottom: 6px;
        }

        .form-control {
            border-radius: 10px;
            padding: 12px 16px;
            border: 1.5px solid #e2e8f0;
            font-size: .9rem;
            transition: all .2s;
        }

        .form-control:focus {
            border-color: var(--nacvs-primary);
            box-shadow: 0 0 0 3px rgba(10,61,98,.12);
        }

        .input-icon {
            position: relative;
        }

        .input-icon i {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: #a0aec0;
            font-size: .95rem;
        }

        .input-icon .form-control {
            padding-left: 42px;
        }

        .btn-login {
            width: 100%;
            padding: 13px;
            border-radius: 10px;
            font-weight: 700;
            font-size: .95rem;
            background: var(--nacvs-primary);
            border: none;
            color: #fff;
            transition: all .25s;
            letter-spacing: .3px;
        }

        .btn-login:hover {
            background: #07304d;
            transform: translateY(-1px);
            box-shadow: 0 6px 20px rgba(10,61,98,.3);
        }

        .form-check-label {
            font-size: .82rem;
            color: #718096;
        }

        .forgot-link {
            font-size: .82rem;
            color: var(--nacvs-primary);
            text-decoration: none;
            font-weight: 500;
        }

        .forgot-link:hover {
            text-decoration: underline;
        }

        .login-footer {
            text-align: center;
            padding: 20px 36px 28px;
            border-top: 1px solid #f0f4f8;
        }

        .login-footer a {
            font-size: .82rem;
            color: var(--nacvs-primary);
            text-decoration: none;
            font-weight: 600;
        }

        .alert {
            border-radius: 10px;
            font-size: .85rem;
            border: none;
        }

        /* Floating shapes */
        .shape {
            position: absolute;
            border-radius: 50%;
            opacity: .06;
            z-index: 0;
        }
        .shape-1 { width: 300px; height: 300px; background: var(--nacvs-gold); top: -80px; right: -80px; }
        .shape-2 { width: 200px; height: 200px; background: #fff; bottom: -60px; left: -60px; }
        .shape-3 { width: 150px; height: 150px; background: var(--nacvs-accent); bottom: 80px; right: -40px; }
    </style>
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
                @if(session('status'))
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

                <form method="POST" action="{{ route('login') }}">
                    @csrf

                    <div class="mb-3">
                        <label for="email" class="form-label">Email Address</label>
                        <div class="input-icon">
                            <i class="bi bi-envelope"></i>
                            <input id="email" type="email" class="form-control" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" placeholder="Enter your email">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label">Password</label>
                        <div class="input-icon">
                            <i class="bi bi-lock"></i>
                            <input id="password" type="password" class="form-control" name="password" required autocomplete="current-password" placeholder="Enter your password">
                        </div>
                    </div>

                    <div class="d-flex align-items-center justify-content-between mb-4">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="remember" id="remember_me">
                            <label class="form-check-label" for="remember_me">Remember me</label>
                        </div>
                        @if(Route::has('password.request'))
                            <a href="{{ route('password.request') }}" class="forgot-link">Forgot password?</a>
                        @endif
                    </div>

                    <button type="submit" class="btn btn-login">
                        <i class="bi bi-box-arrow-in-right me-2"></i>Sign In
                    </button>
                </form>
            </div>

            <div class="login-footer">
                <a href="{{ route('home') }}"><i class="bi bi-arrow-left me-1"></i>Back to Home</a>
                <span class="mx-2 text-muted">·</span>
                <a href="{{ route('public.verify') }}"><i class="bi bi-qr-code-scan me-1"></i>Verify Credential</a>
            </div>
        </div>

        <div class="text-center mt-3" style="font-size:.72rem; color:rgba(255,255,255,.45);">
            © {{ date('Y') }} NACVS — Federal Democratic Republic of Ethiopia
        </div>
    </div>
</body>
</html>
