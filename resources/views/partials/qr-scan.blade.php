{{--
    "Scan QR" button and its camera window. Hidden until resources/js/components/qr-scan.js
    finds a phone with a camera, so desktop visitors never see it.
    $id:    unique id for the dialog on this page
    $class: button classes
--}}
@php($id = $id ?? 'qr-scanner')
<button type="button" class="{{ $class ?? 'btn btn-outline-primary w-100' }}" data-qr-scan="{{ $id }}" hidden>
    <i class="ph-duotone ph-qr-code me-2" aria-hidden="true"></i>{{ __('Scan the QR code') }}
</button>

<dialog id="{{ $id }}" class="qr-dialog" aria-labelledby="{{ $id }}-title"
        data-verify-base="{{ url('/verify') }}"
        data-msg-reading="{{ __('Point the camera at the QR code on the certificate.') }}"
        data-msg-opening="{{ __('Found it. Opening the result…') }}"
        data-msg-foreign="{{ __('This QR code is not from NACVS. It may be on a fake certificate: type the certificate number instead.') }}"
        data-msg-blocked="{{ __('The camera is not allowed. Tap “Take a photo instead” below: it uses your phone’s camera app.') }}"
        data-msg-no-camera="{{ __('The camera could not be started. Tap “Take a photo instead” below.') }}"
        data-msg-reading-photo="{{ __('Reading the photo…') }}"
        data-msg-photo-unreadable="{{ __('No QR code found in that photo. Take it again, a little closer and in good light.') }}">
    <div class="qr-dialog-head">
        <h2 id="{{ $id }}-title" class="h6 fw-bold mb-0">{{ __('Scan the QR code') }}</h2>
        <button type="button" class="btn-close" data-qr-close aria-label="{{ __('Close') }}"></button>
    </div>
    <div class="qr-dialog-view">
        <video playsinline muted aria-hidden="true"></video>
        <span class="qr-dialog-frame" aria-hidden="true"></span>
    </div>
    <p class="qr-dialog-status" data-qr-status role="status" aria-live="polite"></p>
    {{-- Opens the phone's own camera app: works even when the browser camera is blocked --}}
    <div class="qr-dialog-photo">
        <label class="btn btn-outline-primary w-100">
            <i class="ph-duotone ph-camera me-2" aria-hidden="true"></i>{{ __('Take a photo instead') }}
            <input type="file" accept="image/*" capture="environment" class="visually-hidden" data-qr-photo>
        </label>
    </div>
</dialog>
