<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <x-head description="Ethiopia's official national platform for verifying academic credentials from registered universities and colleges." :styles="['resources/css/pages/welcome.css']" />
</head>
<body>
<a href="#main-content" class="skip-link">{{ __('Skip to main content') }}</a>

{{-- HERO --}}
<header class="hero">
    {{-- Nav --}}
    <nav class="nacvs-nav" aria-label="{{ __('Site') }}">
        <a href="{{ route('home') }}" class="nav-brand">
            <x-logo :size="36" />
            <span class="nav-brand-text">
                NACVS
                <small>National Academic Credentials Verification System</small>
            </span>
        </a>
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
                <a href="{{ route('register') }}" class="btn btn-sm btn-gold">{{ __('Register') }}</a>
            @endauth
        </div>
    </nav>

    {{-- Hero Content --}}
    <div class="hero-body" id="main-content" tabindex="-1">
        <div class="w-100">
            <div class="hero-badge">
                <i class="ph-duotone ph-shield-check" aria-hidden="true"></i> Ethiopia's Official Credential Registry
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
                            <label for="hero_search_type" class="visually-hidden">{{ __('Search By') }}</label>
                            <select id="hero_search_type" name="search_type" class="form-select">
                                <option value="certificate_number">{{ __('Certificate Number') }}</option>
                                @if(auth()->user()?->canLookupByFayda())
                                <option value="fayda_id">{{ __('Fayda National ID') }}</option>
                                @endif
                            </select>
                        </div>
                        <div class="col-md-8">
                            <label for="hero_search_query" class="visually-hidden">{{ __('Enter Value') }}</label>
                            <div class="input-group">
                                <input type="text" id="hero_search_query" name="search_query" class="form-control form-control-lg"
                                    placeholder="e.g. ETH-2024-AAU-000001" required>
                                <button type="submit" class="btn btn-verify">
                                    <i class="ph-duotone ph-magnifying-glass me-1" aria-hidden="true"></i> {{ __('Verify') }}
                                </button>
                            </div>
                        </div>
                    </div>
                    <div class="hero-scan mt-3">
                        @include('partials.qr-scan', ['id' => 'hero-qr-scanner', 'class' => 'btn btn-scan w-100'])
                    </div>
                    <p class="hero-form-hint mt-2 mb-0 text-center">{{ __('Or scan the QR code on the certificate with your phone camera') }}</p>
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
</header>

<main>
{{-- HOW IT WORKS --}}
<section class="how" aria-labelledby="how-title">
    <div class="container">
        <h2 id="how-title" class="section-title text-center mb-2">How It Works</h2>
        <p class="text-center text-muted mb-5">Verified in seconds, trusted by employers nationwide</p>
        <ol class="row g-4 list-unstyled mb-0">
            <li class="col-sm-6 col-md-3">
                <div class="step-card">
                    <div class="step-num" aria-hidden="true">1</div>
                    <h3 class="h6 fw-bold">HEI Submits</h3>
                    <p class="text-muted small">University registrars submit graduate data to the national system</p>
                </div>
            </li>
            <li class="col-sm-6 col-md-3">
                <div class="step-card">
                    <div class="step-num" aria-hidden="true">2</div>
                    <h3 class="h6 fw-bold">HEI Approves</h3>
                    <p class="text-muted small">Institution academic administrators verify and approve records</p>
                </div>
            </li>
            <li class="col-sm-6 col-md-3">
                <div class="step-card">
                    <div class="step-num" aria-hidden="true">3</div>
                    <h3 class="h6 fw-bold">MoE Certifies</h3>
                    <p class="text-muted small">Ministry of Education provides final national certification with QR code</p>
                </div>
            </li>
            <li class="col-sm-6 col-md-3">
                <div class="step-card">
                    <div class="step-num" aria-hidden="true">4</div>
                    <h3 class="h6 fw-bold">Anyone Verifies</h3>
                    <p class="text-muted small">Employers and institutions can verify credentials instantly</p>
                </div>
            </li>
        </ol>
    </div>
</section>

{{-- FEATURES --}}
<section class="features" aria-labelledby="features-title">
    <div class="container">
        <h2 id="features-title" class="section-title text-center mb-5">Built for Ethiopia's Education System</h2>
        <div class="row g-4">
            @foreach([
                ['graduation-cap', 'Multi-Role Workflow', 'Designed for registrars, HEI admins, Ministry officials, graduates, and employers — each with their own secure portal.'],
                ['identification-card', 'Fayda ID Integration', 'Linked to Ethiopia\'s national Fayda digital identity for tamper-proof verification.'],
                ['qr-code', 'QR Code Certificates', 'Every approved credential gets a unique QR code that links to real-time verification data.'],
                ['shield-check', 'Fraud Detection', 'Automated pattern analysis flags suspicious lookup patterns and duplicate identity records.'],
                ['chart-line', 'National Analytics', 'Ministry dashboards with real-time charts on credential volume, approval rates, and institutional performance.'],
                ['translate', 'Amharic + English', 'Fully bilingual interface supporting both official languages of the Federal Democratic Republic of Ethiopia.'],
            ] as [$icon, $title, $text])
            <div class="col-md-6 col-lg-4">
                <div class="feature-card">
                    <div class="feature-icon" aria-hidden="true"><i class="ph-duotone ph-{{ $icon }}"></i></div>
                    <h3 class="h6 fw-bold">{{ $title }}</h3>
                    <p class="text-muted small mb-0">{{ $text }}</p>
                </div>
            </div>
            @endforeach
        </div>
    </div>
</section>
</main>

{{-- FOOTER --}}
<footer class="site-footer">
    <div class="container d-flex justify-content-between align-items-center flex-wrap gap-3">
        <div class="d-flex align-items-center gap-2">
            <x-logo :size="28" />
            <div>
                <strong class="text-white">NACVS</strong><br>
                Federal Democratic Republic of Ethiopia · Ministry of Education
            </div>
        </div>
        <nav class="d-flex gap-4" aria-label="{{ __('Footer') }}">
            <a href="{{ route('public.verify') }}">{{ __('Verify') }}</a>
            <a href="{{ route('login') }}">{{ __('Login') }}</a>
            <a href="{{ route('register') }}">{{ __('Register') }}</a>
        </nav>
        <div>© {{ date('Y') }} All rights reserved.</div>
    </div>
</footer>

{{-- NACVS AI Chat Widget --}}
@include('partials.chat-widget')

</body>
</html>
