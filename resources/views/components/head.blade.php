{{--
    Shared <head> contents for every full page (app layout and the standalone public/auth
    pages). Bootstrap, Bootstrap Icons, the Inter font, Alpine and the app scripts are all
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
<title>{{ $title ? $title . ' — NACVS' : 'NACVS — National Academic Credentials Verification System' }}</title>
<meta name="description" content="{{ $description }}">
<link rel="icon" href="{{ asset('favicon.ico') }}">
@vite(array_merge(['resources/css/app.css', 'resources/js/app.js'], $styles))
{{ $slot }}
