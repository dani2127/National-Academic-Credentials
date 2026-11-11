{{--
    Dashboard number tile.
    <x-stat-card icon="hourglass-medium" tone="warning" :value="$stats['pending']" label="Pending" />
    Tones (colours in resources/css/layouts/app-shell.css): primary, success, warning, danger, info, purple, orange
--}}
@props(['icon', 'value', 'label', 'tone' => 'primary'])
<div {{ $attributes->class(['stat-card', "stat-card--{$tone}"]) }}>
    <div class="stat-icon"><i class="ph-duotone ph-{{ $icon }}" aria-hidden="true"></i></div>
    <div class="stat-value">{{ $value }}</div>
    <div class="stat-label">{{ $label }}</div>
</div>
