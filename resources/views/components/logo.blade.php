{{--
    NACVS logo mark (same drawing as public/favicon.svg).
    <x-logo />  <x-logo :size="48" />  Decorative by default; pass label="..." when it stands alone.
--}}
@props(['size' => 28, 'label' => null])
<svg {{ $attributes->class('nacvs-logo') }} width="{{ $size }}" height="{{ $size }}" viewBox="0 0 64 64" xmlns="http://www.w3.org/2000/svg"
     @if($label) role="img" aria-label="{{ $label }}" @else aria-hidden="true" focusable="false" @endif>
    <rect width="64" height="64" rx="14" fill="#0a3d62"/>
    <path d="M32 12 57 24 32 36 7 24Z" fill="#f1c40f"/>
    <path d="M17 29.4V39c0 3.9 6.7 7 15 7s15-3.1 15-7v-9.6L32 36.6Z" fill="#fff"/>
    <path d="M52 26.5V39" stroke="#f1c40f" stroke-width="2.6" stroke-linecap="round"/>
    <circle cx="52" cy="41" r="2.8" fill="#f1c40f"/>
    <path fill="#078930" d="M16 51h11v4H16z"/>
    <path fill="#fcdd09" d="M27 51h10v4H27z"/>
    <path fill="#da121a" d="M37 51h11v4H37z"/>
</svg>
