{{--
    Coloured status pill for any record whose model provides the colour
    (Graduate, ErrorReport, FraudFlag: status_color; subscriptions/payments: status_badge_class).
    <x-status-badge :for="$graduate" />          extra classes: <x-status-badge :for="$g" class="fs-6" />
--}}
@props(['for'])
@php
    $classes = $for->status_badge_class ?? 'bg-' . ($for->status_color ?? 'secondary');
    $label = $for->status_label ?? ucfirst(str_replace('_', ' ', $for->status));
@endphp
<span {{ $attributes->class(['badge', $classes]) }}>{{ $label }}</span>
