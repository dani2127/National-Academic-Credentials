@extends('layouts.nacvs')
@section('title', 'Knowledge Base')
@section('page-title', __('Knowledge Base (FAQ Manager)'))
@section('page-icon', 'book-open')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('chatbot.admin.dashboard') }}">Chatbot</a></li>
    <li class="breadcrumb-item active">FAQs</li>
@endsection

@section('content')

{{-- Add New FAQ --}}
<div class="nacvs-card mb-4">
    <div class="card-header"><h6 class="mb-0"><i class="ph-duotone ph-plus-circle me-2" aria-hidden="true"></i>Add New FAQ Entry</h6></div>
    <div class="card-body">
        <form method="POST" action="{{ route('chatbot.admin.faqs.store') }}">
            @csrf
            <div class="row g-3">
                <div class="col-md-3">
                    <label for="field-category" class="form-label fw-semibold">Category</label>
                    <select id="field-category" name="category" class="form-select" required>
                        <option value="verification">Verification Process</option>
                        <option value="submission">Credential Submission</option>
                        <option value="process">Approval Process</option>
                        <option value="institutions">Institutions</option>
                        <option value="fraud">Fraud & Security</option>
                        <option value="general">General Information</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label for="field-language" class="form-label fw-semibold">Language</label>
                    <select id="field-language" name="language" class="form-select" required>
                        <option value="en">English</option>
                        <option value="am">አማርኛ</option>
                    </select>
                </div>
                <div class="col-md-7">
                    <label for="field-keywords" class="form-label fw-semibold">Keywords <span class="text-muted">(comma-separated trigger words)</span></label>
                    <input id="field-keywords" type="text" name="keywords" class="form-control" placeholder="e.g. verify, check certificate, how to verify" required aria-describedby="keywords-help">
                    <div id="keywords-help" class="form-text">
                        Prefer phrases of 2+ words. A single word on its own only matches short messages (5 words or fewer),
                        so a word like "print" doesn't take over longer, unrelated questions.
                    </div>
                </div>
                <div class="col-md-12">
                    <label for="field-question" class="form-label fw-semibold">Question</label>
                    <input id="field-question" type="text" name="question" class="form-control" placeholder="How do I verify a certificate?" required>
                </div>
                <div class="col-md-12">
                    <label for="field-answer" class="form-label fw-semibold">Answer <span class="text-muted">(supports **bold** and `code` markdown)</span></label>
                    <textarea id="field-answer" name="answer" class="form-control" rows="3" placeholder="Write the answer the bot should give..." required></textarea>
                </div>
                <div class="col-md-12 text-end">
                    <button type="submit" class="btn btn-primary"><i class="ph-duotone ph-plus-circle me-1" aria-hidden="true"></i> Add to Knowledge Base</button>
                </div>
            </div>
        </form>
    </div>
</div>

{{-- Existing FAQs --}}
<div class="nacvs-card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h6 class="mb-0"><i class="ph-duotone ph-notepad me-2" aria-hidden="true"></i>All FAQ Entries ({{ $faqs->total() }})</h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-sm mb-0 table-stack">
                <thead>
                    <tr>
                        <th style="width:100px;">Category</th>
                        <th style="width:40px;">Lang</th>
                        <th>Question</th>
                        <th style="width:60px;">Uses</th>
                        <th style="width:60px;">Active</th>
                        <th style="width:100px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($faqs as $faq)
                    <tr>
                        <td data-label="Category"><span class="badge bg-secondary">{{ $faq->category }}</span></td>
                        <td data-label="Lang">{{ strtoupper($faq->language) }}</td>
                        <td data-label="Question" style="max-width:300px;" class="text-truncate" title="{{ $faq->question }}">{{ $faq->question }}</td>
                        <td data-label="Uses"><span class="badge bg-primary rounded-pill">{{ $faq->use_count }}</span></td>
                        <td data-label="Active">
                            <form method="POST" action="{{ route('chatbot.admin.faqs.update', $faq) }}" class="d-inline">
                                @csrf @method('PATCH')
                                <input type="hidden" name="question" value="{{ $faq->question }}">
                                <input type="hidden" name="answer" value="{{ $faq->answer }}">
                                <input type="hidden" name="is_active" value="{{ $faq->is_active ? '0' : '1' }}">
                                <button type="submit" class="btn btn-sm {{ $faq->is_active ? 'btn-success' : 'btn-outline-secondary' }}" title="{{ $faq->is_active ? 'Click to deactivate' : 'Click to activate' }}">
                                    <i class="ph-duotone {{ $faq->is_active ? 'ph-check-circle' : 'ph-x-circle' }}" aria-hidden="true"></i>
                                </button>
                            </form>
                        </td>
                        <td data-label="Actions">
                            <form method="POST" action="{{ route('chatbot.admin.faqs.delete', $faq) }}" class="d-inline" onsubmit="return confirm('Delete this FAQ?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger" aria-label="{{ __('Delete FAQ') }}" title="{{ __('Delete FAQ') }}"><i class="ph-duotone ph-trash" aria-hidden="true"></i></button>
                            </form>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">No FAQ entries yet. Add your first one above!</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-3">{{ $faqs->links() }}</div>
    </div>
</div>

@endsection
