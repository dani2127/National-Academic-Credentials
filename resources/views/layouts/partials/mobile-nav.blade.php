{{-- Phone bottom bar: the items marked `mobile` in config/navigation.php, plus a button that opens the full menu. --}}
<nav class="mobile-bottom-nav d-lg-none" aria-label="{{ __('Quick menu') }}">
    <div class="nav-items">
        @foreach($nav->mobileItems() as $item)
            <a href="{{ $item['url'] }}" class="nav-item {{ $item['active'] ? 'active' : '' }}" @if($item['active']) aria-current="page" @endif>
                <i class="ph-duotone ph-{{ $item['icon'] }}" aria-hidden="true"></i><span>{{ __($item['mobile']) }}</span>
            </a>
        @endforeach
        <button type="button" class="nav-item" data-open-sidebar aria-controls="sidebar">
            <i class="ph-duotone ph-list" aria-hidden="true"></i><span>{{ __('Menu') }}</span>
        </button>
    </div>
</nav>
