@php
    $c = $site['contact'];
    $nav = array_values(array_filter([
        ['href' => route('menu'), 'label' => 'Menukaart', 'active' => request()->routeIs('menu')],
        $site['christmas']['active'] ? ['href' => route('christmas'), 'label' => 'Kerstmenu', 'active' => request()->routeIs('christmas')] : null,
        ['href' => url('/#over'), 'label' => 'Over ons'],
        ['href' => url('/#openingstijden'), 'label' => 'Openingstijden'],
        ['href' => url('/#contact'), 'label' => 'Contact'],
    ]));
    $a = $site['announcement'];
@endphp
<header class="header" data-header>
    @if(!empty($a['active']) && !empty($a['text']))
        <a href="{{ str_starts_with($a['link'] ?? '', '#') ? url('/'.$a['link']) : ($a['link'] ?: url('/#reserveren')) }}" class="announce" data-announce>
            {{ $a['text'] }} @if(!empty($a['link_text']))<u>{{ $a['link_text'] }} →</u>@endif
        </a>
    @endif
    <div class="wrap header__inner">
        <a href="{{ route('home') }}" class="header__logo" aria-label="Brasserie Hafenstube, naar de homepage">
            <img src="/img/logo.svg" alt="Brasserie Hafenstube" width="158" height="44">
        </a>
        <nav class="header__nav" id="hoofdmenu" aria-label="Hoofdmenu" data-nav>
            @foreach($nav as $item)
                <a href="{{ $item['href'] }}" @if(!empty($item['active'])) aria-current="page" @endif>{{ $item['label'] }}</a>
            @endforeach
            <div class="header__mobile-extra">
                <a href="tel:{{ $c['phoneIntl'] }}" class="header__phone">@include('partials.icon', ['name' => 'phone', 'size' => 18]) {{ $c['phone'] }}</a>
                @include('partials.socials', ['variant' => 'nav', 'labels' => true])
            </div>
        </nav>
        @include('partials.socials', ['variant' => 'header', 'size' => 18])
        <a href="{{ url('/#reserveren') }}" class="btn header__cta">Reserveren</a>
        <button class="header__burger" aria-expanded="false" aria-controls="hoofdmenu" aria-label="Menu openen" data-burger>
            <span></span><span></span><span></span>
        </button>
    </div>
</header>
