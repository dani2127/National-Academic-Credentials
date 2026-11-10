{{-- Desktop sidebar menu. Items come from config/navigation.php (App\Support\NavigationMenu). --}}
@foreach($nav->sections() as $section)
    <div class="nacvs-nav-label">{{ __($section['heading']) }}</div>
    @foreach($section['items'] as $item)
        <a href="{{ $item['url'] }}" class="nacvs-nav-link {{ $item['active'] ? 'active' : '' }}" @if($item['active']) aria-current="page" @endif data-close-sidebar>
            <i class="ph-duotone ph-{{ $item['icon'] }}" aria-hidden="true"></i><span>{{ __($item['label']) }}</span>
            @if($item['badge'])
                <span class="badge bg-{{ $item['badge']['style'] }} ms-auto">{{ $item['badge']['count'] }}</span>
            @endif
        </a>
    @endforeach
@endforeach
