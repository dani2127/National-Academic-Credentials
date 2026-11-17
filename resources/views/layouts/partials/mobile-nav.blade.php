{{-- Phone bottom bar: the items marked `mobile` in config/navigation.php, plus a button that opens the full menu. --}}
@php
    $barItems = $nav->mobileItems();
    // Counts for menu items that are not on the bar show as a dot on "Menu"
    $hiddenWaiting = collect($nav->sections())->pluck('items')->flatten(1)
        ->reject(fn ($item) => in_array($item['route'], array_column($barItems, 'route'), true))
        ->sum(fn ($item) => $item['badge']['count'] ?? 0);
@endphp
<nav class="mobile-bottom-nav d-lg-none" aria-label="{{ __('Quick menu') }}">
    <div class="nav-items">
        @foreach($barItems as $item)
            <a href="{{ $item['url'] }}" class="nav-item {{ $item['active'] ? 'active' : '' }}" @if($item['active']) aria-current="page" @endif>
                <i class="ph-duotone ph-{{ $item['icon'] }}" aria-hidden="true"></i><span>{{ __($item['mobile']) }}</span>
                @if($item['badge'])
                    <span class="nav-count bg-{{ $item['badge']['style'] }}">{{ $item['badge']['count'] }}<span class="visually-hidden"> {{ __('waiting') }}</span></span>
                @endif
            </a>
        @endforeach
        <button type="button" class="nav-item" data-open-sidebar aria-controls="sidebar">
            <i class="ph-duotone ph-list" aria-hidden="true"></i><span>{{ __('Menu') }}</span>
            @if($hiddenWaiting)
                <span class="nav-dot" aria-hidden="true"></span><span class="visually-hidden">{{ __(':count more waiting in the menu', ['count' => $hiddenWaiting]) }}</span>
            @endif
        </button>
    </div>
</nav>
