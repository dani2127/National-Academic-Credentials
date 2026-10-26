<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <x-head description="Ethiopia's official national platform for verifying academic credentials from registered universities and colleges." :styles="['resources/css/pages/welcome.css']" />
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

{{-- NACVS AI Chat Widget --}}
@include('partials.chat-widget')

</body>
</html>

