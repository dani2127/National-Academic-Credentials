<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Register — NACVS</title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        :root { --nacvs-primary: #0a3d62; }
        * { box-sizing: border-box; }
        body {
            font-family: 'Inter', sans-serif;
            margin: 0; min-height: 100vh;
            display: flex; align-items: center; justify-content: center;
            background: linear-gradient(135deg, #0a3d62 0%, #1a5276 40%, #154360 100%);
        }
        .reg-container { width: 100%; max-width: 440px; padding: 20px; }
        .reg-card { background: #fff; border-radius: 16px; box-shadow: 0 25px 60px rgba(0,0,0,.3); overflow: hidden; }
        .flag-bar { display: flex; height: 5px; }
        .flag-bar .f1 { background: #078930; flex: 1; }
        .flag-bar .f2 { background: #FCDD09; flex: 1; }
        .flag-bar .f3 { background: #DA121A; flex: 1; }
        .reg-header { padding: 36px 36px 20px; text-align: center; }
        .reg-header h1 { font-size: 1.2rem; font-weight: 800; color: var(--nacvs-primary); margin: 8px 0 4px; }
        .reg-header p { font-size: .8rem; color: #718096; margin: 0; }
        .reg-body { padding: 8px 36px 36px; }
        .form-label { font-size: .8rem; font-weight: 600; color: #4a5568; margin-bottom: 6px; }
        .form-control { border-radius: 10px; padding: 12px 16px; border: 1.5px solid #e2e8f0; font-size: .9rem; transition: all .2s; }
        .form-control:focus { border-color: var(--nacvs-primary); box-shadow: 0 0 0 3px rgba(10,61,98,.12); }
        .input-icon { position: relative; }
        .input-icon i { position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: #a0aec0; }
        .input-icon .form-control { padding-left: 42px; }
        .btn-register { width: 100%; padding: 13px; border-radius: 10px; font-weight: 700; font-size: .95rem; background: var(--nacvs-primary); border: none; color: #fff; transition: all .25s; }
        .btn-register:hover { background: #07304d; transform: translateY(-1px); box-shadow: 0 6px 20px rgba(10,61,98,.3); }
        .alert { border-radius: 10px; font-size: .85rem; border: none; }
        .reg-footer { text-align: center; padding: 20px 36px 28px; border-top: 1px solid #f0f4f8; }
        .reg-footer a { font-size: .82rem; color: var(--nacvs-primary); text-decoration: none; font-weight: 600; }
    </style>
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
