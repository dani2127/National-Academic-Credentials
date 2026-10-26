{{--
    Shared <head> contents for every full page (app layout and the standalone public/auth
    pages). Bootstrap, Bootstrap Icons, the fonts, Alpine and the app scripts are all
    bundled by Vite (resources/css/app.css, resources/js/app.js) — no CDNs.

    title:       page name, rendered as "Name — NACVS" (omit for the default site title)
    description: meta description
    styles:      extra Vite entries for this page, e.g. ['resources/css/pages/auth.css']
--}}
@props([
    'title' => null,
    'description' => 'National Academic Credentials Verification System — Ethiopia',
    'styles' => [],
])

<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="color-scheme" content="light dark">
<meta name="theme-color" content="#0a3d62">
<title>{{ $title ? $title . ' — NACVS' : 'NACVS — National Academic Credentials Verification System' }}</title>
<meta name="description" content="{{ $description }}">
<link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
<link rel="icon" href="{{ asset('favicon.ico') }}" sizes="32x32">
<link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
{{-- Light/dark theme: applied before the page paints, so dark mode never flashes white.
     Choice ("light", "dark" or "auto" = follow the device) is saved by the header toggle
     (resources/js/theme.js). --}}
<script>
    (function () {
        var choice = 'auto';
        try { choice = localStorage.getItem('nacvs-theme') || 'auto'; } catch (e) {}
        var dark = choice === 'dark' || (choice === 'auto' && window.matchMedia('(prefers-color-scheme: dark)').matches);
        document.documentElement.setAttribute('data-bs-theme', dark ? 'dark' : 'light');
        document.documentElement.setAttribute('data-theme-choice', choice);
    })();
</script>
@vite(array_merge(['resources/css/app.css', 'resources/js/app.js'], $styles))
{{ $slot }}
