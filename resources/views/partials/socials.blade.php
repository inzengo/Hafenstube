{{-- Social-iconen; $variant: 'header' | 'hero' | 'footer' --}}
@if(!empty($site['contact']['socials']))
    <ul class="socials socials--{{ $variant ?? 'default' }}" aria-label="Volg Brasserie Hafenstube">
        @foreach($site['contact']['socials'] as $social)
            <li>
                <a href="{{ $social['url'] }}" target="_blank" rel="noopener" aria-label="{{ $social['label'] }}" title="{{ $social['label'] }}">
                    @include('partials.icon', ['name' => $social['key'], 'size' => $size ?? 20])
                    @if(!empty($labels))<span>{{ $social['label'] }}</span>@endif
                </a>
            </li>
        @endforeach
    </ul>
@endif
