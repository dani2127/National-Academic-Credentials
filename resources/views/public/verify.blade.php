<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <x-head title="Verify Credential" :styles="['resources/css/pages/verify.css']" />
</head>
<body>
<div class="verify-hero text-white text-center">
    <h1 class="fw-800">🔍 Verify an Academic Credential</h1>
    <p class="text-white-50">Enter a certificate number or Fayda ID to instantly verify authenticity</p>
    <a href="{{ route('home') }}" class="btn btn-sm btn-outline-light mt-2">← Back to Home</a>
</div>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-7">
            @if($errors->any())
            <div class="alert alert-danger mb-4">{{ $errors->first() }}</div>
            @endif

            <div class="verify-card">
                <form method="POST" action="{{ route('public.verify.search') }}">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label fw-700">Search By</label>
                        <select name="search_type" class="form-select form-select-lg">
                            <option value="certificate_number">📄 Certificate Number (e.g. ETH-2024-AAU-000001)</option>
                            @if(auth()->user()?->canLookupByFayda())
                            <option value="fayda_id">🪪 Fayda National ID</option>
                            @endif
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-700">Enter Value</label>
                        <input type="text" name="search_query" class="form-control form-control-lg"
                            placeholder="ETH-2024-AAU-000001" value="{{ old('search_query') }}" required>
                    </div>
                    <div class="mb-4">
                        <label class="form-label">Your Name / Organization (optional)</label>
                        <input type="text" name="verifier_name" class="form-control" placeholder="e.g. Ethio Telecom HR Department">
                    </div>
                    <button type="submit" class="btn btn-primary btn-lg w-100">
                        <i class="bi bi-search me-2"></i>Verify Now
                    </button>
                </form>
            </div>

            <div class="text-center mt-4 text-muted small">
                <i class="bi bi-lock me-1"></i> All verification searches are logged for security and audit purposes.
                @auth <a href="{{ route(auth()->user()->getDashboardRoute()) }}" class="ms-2">Go to Dashboard</a> @endauth
            </div>
        </div>
    </div>
</div>

@include('partials.chat-widget')
</body>
</html>
