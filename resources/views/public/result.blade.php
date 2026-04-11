<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verification Result — NACVS</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; background: #f0f4f8; }
        .result-card { border-radius: 20px; padding: 40px; box-shadow: 0 4px 24px rgba(0,0,0,.08); }
        .verified-stamp {
            width: 100px; height: 100px; border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-size: 2.5rem; margin: 0 auto 20px;
        }
        .detail-row { padding: 10px 0; border-bottom: 1px solid #f0f4f8; font-size: .9rem; }
        .detail-row:last-child { border-bottom: none; }
        .detail-label { color: #718096; font-weight: 600; }
    </style>
</head>
<body>
<div style="background:linear-gradient(135deg,#0a3d62,#1a5f7a);padding:30px 0;" class="text-white text-center mb-4">
    <h2 class="fw-800 mb-1">🔍 Verification Result</h2>
    <p class="text-white-50 mb-0">National Academic Credentials Verification System</p>
</div>

<div class="container pb-5">
    <div class="row justify-content-center">
        <div class="col-md-8">

            @if($graduate && $graduate->isVerified())
            {{-- ✅ VERIFIED --}}
            <div class="result-card bg-white border-start border-5 border-success">
                <div class="text-center mb-4">
                    <div class="verified-stamp" style="background:#d1fae5;color:#059669;">✅</div>
                    <h3 class="fw-800 text-success">CREDENTIAL VERIFIED</h3>
                    <p class="text-muted">This credential is authentic and registered in the national database.</p>
                </div>

                <div class="row">
                    <div class="col-md-8">
                        <div class="detail-row d-flex justify-content-between">
                            <span class="detail-label">Full Name</span>
                            <span class="fw-700">{{ $graduate->full_name }}</span>
                        </div>
                        <div class="detail-row d-flex justify-content-between">
                            <span class="detail-label">Institution</span>
                            <span>{{ $graduate->institution?->name }}</span>
                        </div>
                        <div class="detail-row d-flex justify-content-between">
                            <span class="detail-label">Program</span>
                            <span>{{ $graduate->program_name }}</span>
                        </div>
                        <div class="detail-row d-flex justify-content-between">
                            <span class="detail-label">Degree</span>
                            <span class="badge bg-primary px-3 py-2">{{ $graduate->degree_type }}</span>
                        </div>
                        <div class="detail-row d-flex justify-content-between">
                            <span class="detail-label">Graduation Year</span>
                            <span>{{ $graduate->graduation_year }}</span>
                        </div>
                        <div class="detail-row d-flex justify-content-between">
                            <span class="detail-label">Certificate Number</span>
                            <code class="bg-light px-2 py-1 rounded">{{ $graduate->certificate_number }}</code>
                        </div>
                        <div class="detail-row d-flex justify-content-between">
                            <span class="detail-label">Verified By</span>
                            <span class="text-success fw-600">🏛️ Ministry of Education, Ethiopia</span>
                        </div>
                        <div class="detail-row d-flex justify-content-between">
                            <span class="detail-label">Verified On</span>
                            <span>{{ $graduate->moe_approved_at?->format('d F Y') }}</span>
                        </div>
                    </div>
                    @if($graduate->qr_code_path)
                    <div class="col-md-4 text-center">
                        <div class="p-3 border rounded-3">
                            <img src="data:image/svg+xml;base64,{{ base64_encode(\Illuminate\Support\Facades\Storage::disk('local')->get($graduate->qr_code_path) ?? '') }}"
                                 alt="Verification QR Code" style="width:100%;max-width:140px;">
                            <div class="text-muted mt-2" style="font-size:.7rem;">Scan to re-verify</div>
                        </div>
                    </div>
                    @endif
                </div>

                <div class="mt-4 p-3 rounded-3" style="background:#f0fdf4;border:1px solid #bbf7d0;">
                    <small class="text-success"><i class="bi bi-shield-lock-fill me-1"></i>
                        Verified at {{ now()->format('d M Y, H:i') }} · Search logged for security audit.
                    </small>
                </div>
            </div>

            @elseif($graduate && !$graduate->isVerified())
            {{-- ⚠️ FOUND BUT NOT VERIFIED --}}
            <div class="result-card bg-white border-start border-5 border-warning">
                <div class="text-center mb-4">
                    <div class="verified-stamp" style="background:#fef9c3;color:#ca8a04;">⚠️</div>
                    <h3 class="fw-800 text-warning">CREDENTIAL NOT FULLY VERIFIED</h3>
                    <p class="text-muted">A matching record was found, but it has <strong>not yet received Ministry of Education approval</strong>.</p>
                </div>
                <div class="alert alert-warning">
                    <strong>Current Status:</strong> {{ $graduate->status_label }}<br>
                    This credential may still be in the approval process. Do not accept it as verified.
                </div>
            </div>

            @else
            {{-- ❌ NOT FOUND --}}
            <div class="result-card bg-white border-start border-5 border-danger">
                <div class="text-center mb-4">
                    <div class="verified-stamp" style="background:#fee2e2;color:#dc2626;">❌</div>
                    <h3 class="fw-800 text-danger">CREDENTIAL NOT FOUND</h3>
                    <p class="text-muted">No record matching <strong>"{{ $query ?? ($certificate ?? '') }}"</strong> was found in the national database.</p>
                </div>
                <div class="alert alert-danger">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i>
                    <strong>Warning:</strong> If someone presented this credential as genuine, it may be fraudulent.
                    Please report suspected fraud to the Ministry of Education.
                </div>
                <div class="d-flex justify-content-center gap-3 mt-3">
                    <a href="{{ route('public.verify') }}" class="btn btn-outline-secondary">Try Again</a>
                    <a href="mailto:fraud@nacvs.gov.et" class="btn btn-danger">Report Fraud</a>
                </div>
            </div>
            @endif

            <div class="text-center mt-4">
                <a href="{{ route('public.verify') }}" class="btn btn-outline-primary me-2">
                    <i class="bi bi-arrow-left me-1"></i>Verify Another
                </a>
                <a href="{{ route('home') }}" class="btn btn-outline-secondary">Home</a>
            </div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
