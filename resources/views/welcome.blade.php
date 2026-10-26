<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>NACVS — National Academic Credentials Verification System</title>
    <meta name="description" content="Ethiopia's official national platform for verifying academic credentials from registered universities and colleges.">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        :root { --primary: #0a3d62; --accent: #f1c40f; --green: #27ae60; }
        * { box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; margin: 0; overflow-x: hidden; }

        /* HERO */
        .hero {
            background: linear-gradient(135deg, #0a3d62 0%, #1a5f7a 50%, #0f2c4a 100%);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            position: relative;
            overflow: hidden;
        }
        .hero::before {
            content: '';
            position: absolute;
            inset: 0;
            background: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ffffff' fill-opacity='0.03'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
        }

        /* NAV */
        .nacvs-nav {
            padding: 20px 40px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: relative;
            z-index: 10;
        }
        .flag-stripe { display: flex; height: 3px; width: 36px; border-radius: 2px; overflow: hidden; margin-right: 10px; }
        .flag-stripe div { flex: 1; }
        .nav-brand { display: flex; align-items: center; color: #fff; font-weight: 800; font-size: 1.1rem; text-decoration: none; }
        .nav-brand sub { font-size: .6rem; font-weight: 400; color: rgba(255,255,255,.6); display: block; line-height: 1; }

        /* HERO CONTENT */
        .hero-body {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            text-align: center;
            padding: 60px 20px;
            position: relative;
            z-index: 5;
        }

        .hero-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: rgba(241,196,15,.15);
            border: 1px solid rgba(241,196,15,.3);
            color: var(--accent);
            font-size: .75rem;
            font-weight: 600;
            padding: 6px 14px;
            border-radius: 999px;
            margin-bottom: 24px;
            letter-spacing: .5px;
        }

        .hero-title {
            font-size: clamp(2.2rem, 5vw, 3.5rem);
            font-weight: 900;
            color: #fff;
            line-height: 1.15;
            margin-bottom: 20px;
        }

        .hero-title span { color: var(--accent); }

        .hero-sub {
            font-size: 1.05rem;
            color: rgba(255,255,255,.7);
            max-width: 560px;
            margin: 0 auto 36px;
            line-height: 1.7;
        }

        /* VERIFY FORM */
        .hero-form {
            background: rgba(255,255,255,.07);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255,255,255,.15);
            border-radius: 20px;
            padding: 32px;
            max-width: 600px;
            margin: 0 auto;
        }

        .hero-form input, .hero-form select {
            background: rgba(255,255,255,.1);
            border: 1px solid rgba(255,255,255,.2);
            color: #fff;
            border-radius: 10px;
        }

        .hero-form input::placeholder { color: rgba(255,255,255,.5); }
        .hero-form input:focus, .hero-form select:focus {
            background: rgba(255,255,255,.15);
            border-color: var(--accent);
            color: #fff;
            box-shadow: 0 0 0 3px rgba(241,196,15,.2);
        }
        .hero-form select option { color: #000; background: #fff; }

        .btn-verify {
            background: var(--accent);
            color: var(--primary);
            font-weight: 700;
            padding: 12px 32px;
            border-radius: 10px;
            border: none;
            font-size: 1rem;
            transition: all .2s;
        }
        .btn-verify:hover { background: #e6b800; transform: translateY(-1px); box-shadow: 0 6px 20px rgba(241,196,15,.4); }

        /* STATS BAR */
        .stats-bar {
            background: rgba(255,255,255,.05);
            border-top: 1px solid rgba(255,255,255,.1);
            padding: 20px 40px;
            display: flex;
            justify-content: center;
            gap: 60px;
            position: relative;
            z-index: 5;
        }
        .stat-item { text-align: center; }
        .stat-item .num { font-size: 1.6rem; font-weight: 800; color: #fff; }
        .stat-item .lbl { font-size: .72rem; color: rgba(255,255,255,.5); text-transform: uppercase; letter-spacing: .5px; }

        /* HOW IT WORKS */
        .how {
            padding: 80px 0;
            background: #f8fafc;
        }
        .step-card {
            text-align: center;
            padding: 32px 24px;
        }
        .step-num {
            width: 56px; height: 56px;
            border-radius: 50%;
            background: var(--primary);
            color: #fff;
            font-size: 1.3rem;
            font-weight: 800;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 16px;
        }

        /* FEATURES */
        .features {
            padding: 80px 0;
            background: #fff;
        }
        .feature-card {
            background: #f8fafc;
            border-radius: 16px;
            padding: 28px;
            height: 100%;
            border: 1px solid #e2e8f0;
            transition: transform .2s, box-shadow .2s;
        }
        .feature-card:hover { transform: translateY(-4px); box-shadow: 0 12px 40px rgba(0,0,0,.08); }
        .feature-icon { font-size: 2rem; margin-bottom: 12px; }

        /* FOOTER */
        footer {
            background: var(--primary);
            color: rgba(255,255,255,.6);
            padding: 30px 40px;
            font-size: .8rem;
        }
    </style>
</head>
<body>

{{-- HERO --}}
<section class="hero">
    {{-- Nav --}}
    <nav class="nacvs-nav">
        <a href="{{ route('home') }}" class="nav-brand">
            <div class="flag-stripe me-2">
                <div style="background:#078930;"></div>
                <div style="background:#FCDD09;"></div>
                <div style="background:#DA121A;"></div>
            </div>
            <div>
                <span>🎓 NACVS</span>
                <sub>National Academic Credentials Verification System</sub>
            </div>
        </a>
        <div class="d-flex gap-2">
            @auth
                <a href="{{ route(auth()->user()->getDashboardRoute()) }}" class="btn btn-sm btn-outline-light">Dashboard</a>
            @else
                <a href="{{ route('login') }}" class="btn btn-sm btn-outline-light">Login</a>
                <a href="{{ route('register') }}" class="btn btn-sm" style="background:var(--accent);color:var(--primary);font-weight:700;">Register</a>
            @endauth
        </div>
    </nav>

    {{-- Hero Content --}}
    <div class="hero-body">
        <div class="w-100">
            <div class="hero-badge">
                <i class="bi bi-shield-check"></i> Ethiopia's Official Credential Registry
            </div>
            <h1 class="hero-title">
                Verify Academic<br>Credentials <span>Instantly</span>
            </h1>
            <p class="hero-sub">
                The Federal Democratic Republic of Ethiopia's national platform for verifying
                university degrees, diplomas, and certificates from all registered higher education institutions.
            </p>

            {{-- Verify Form --}}
            <div class="hero-form">
                <form method="POST" action="{{ route('public.verify.search') }}">
                    @csrf
                    <div class="row g-2">
                        <div class="col-md-4">
                            <select name="search_type" class="form-select">
                                <option value="certificate_number">Certificate Number</option>
                                @if(auth()->user()?->canLookupByFayda())
                                <option value="fayda_id">Fayda National ID</option>
                                @endif
                            </select>
                        </div>
                        <div class="col-md-8">
                            <div class="input-group">
                                <input type="text" name="search_query" class="form-control form-control-lg"
                                    placeholder="e.g. ETH-2024-AAU-000001" required>
                                <button type="submit" class="btn btn-verify">
                                    <i class="bi bi-search me-1"></i> Verify
                                </button>
                            </div>
                        </div>
                    </div>
                    <div class="mt-2 text-center">
                        <small style="color:rgba(255,255,255,.4);">Or scan a certificate QR code to verify instantly</small>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Stats --}}
    <div class="stats-bar">
        <div class="stat-item"><div class="num">45+</div><div class="lbl">Universities</div></div>
        <div class="stat-item"><div class="num">500K+</div><div class="lbl">Credentials</div></div>
        <div class="stat-item"><div class="num">Real-time</div><div class="lbl">Verification</div></div>
        <div class="stat-item"><div class="num">0</div><div class="lbl">Tolerance for Fraud</div></div>
    </div>
</section>

{{-- HOW IT WORKS --}}
<section class="how">
    <div class="container">
        <h2 class="text-center fw-800 mb-2" style="color:var(--primary);">How It Works</h2>
        <p class="text-center text-muted mb-5">Verified in seconds, trusted by employers nationwide</p>
        <div class="row g-4">
            <div class="col-md-3">
                <div class="step-card">
                    <div class="step-num">1</div>
                    <h6 class="fw-700">HEI Submits</h6>
                    <p class="text-muted small">University registrars submit graduate data to the national system</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="step-card">
                    <div class="step-num">2</div>
                    <h6 class="fw-700">HEI Approves</h6>
                    <p class="text-muted small">Institution academic administrators verify and approve records</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="step-card">
                    <div class="step-num">3</div>
                    <h6 class="fw-700">MoE Certifies</h6>
                    <p class="text-muted small">Ministry of Education provides final national certification with QR code</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="step-card">
                    <div class="step-num">4</div>
                    <h6 class="fw-700">Anyone Verifies</h6>
                    <p class="text-muted small">Employers and institutions can verify credentials instantly</p>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- FEATURES --}}
<section class="features">
    <div class="container">
        <h2 class="text-center fw-800 mb-5" style="color:var(--primary);">Built for Ethiopia's Education System</h2>
        <div class="row g-4">
            <div class="col-md-4">
                <div class="feature-card">
                    <div class="feature-icon">🎓</div>
                    <h6 class="fw-700">Multi-Role Workflow</h6>
                    <p class="text-muted small mb-0">Designed for registrars, HEI admins, Ministry officials, graduates, and employers — each with their own secure portal.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="feature-card">
                    <div class="feature-icon">🔒</div>
                    <h6 class="fw-700">Fayda ID Integration</h6>
                    <p class="text-muted small mb-0">Linked to Ethiopia's national Fayda digital identity for tamper-proof verification.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="feature-card">
                    <div class="feature-icon">📱</div>
                    <h6 class="fw-700">QR Code Certificates</h6>
                    <p class="text-muted small mb-0">Every approved credential gets a unique QR code that links to real-time verification data.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="feature-card">
                    <div class="feature-icon">🛡️</div>
                    <h6 class="fw-700">Fraud Detection</h6>
                    <p class="text-muted small mb-0">Automated pattern analysis flags suspicious lookup patterns and duplicate identity records.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="feature-card">
                    <div class="feature-icon">📊</div>
                    <h6 class="fw-700">National Analytics</h6>
                    <p class="text-muted small mb-0">Ministry dashboards with real-time charts on credential volume, approval rates, and institutional performance.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="feature-card">
                    <div class="feature-icon">🌍</div>
                    <h6 class="fw-700">Amharic + English</h6>
                    <p class="text-muted small mb-0">Fully bilingual interface supporting both official languages of the Federal Democratic Republic of Ethiopia.</p>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- FOOTER --}}
<footer>
    <div class="container d-flex justify-content-between align-items-center flex-wrap gap-3">
        <div>
            <strong class="text-white">🎓 NACVS</strong><br>
            Federal Democratic Republic of Ethiopia · Ministry of Education
        </div>
        <div class="d-flex gap-4">
            <a href="{{ route('public.verify') }}" class="text-decoration-none" style="color:rgba(255,255,255,.6);">Verify</a>
            <a href="{{ route('login') }}" class="text-decoration-none" style="color:rgba(255,255,255,.6);">Login</a>
            <a href="{{ route('register') }}" class="text-decoration-none" style="color:rgba(255,255,255,.6);">Register</a>
        </div>
        <div>© {{ date('Y') }} All rights reserved.</div>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

{{-- NACVS AI Chat Widget --}}
@include('partials.chat-widget')

</body>
</html>

