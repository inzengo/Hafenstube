@extends('layouts.base')

@section('body-class', 'page-menu')

@section('content')
    <header class="page-hero page-hero--menu">
        <div class="wrap">
            <nav class="breadcrumbs" aria-label="Kruimelpad"><a href="{{ route('home') }}">Home</a> <span>/</span> Menukaart</nav>
            <p class="eyebrow">Brasserie Hafenstube</p>
            <h1>Menukaart</h1>
            <p class="page-hero__lead">Befaamde schnitzels, malse spareribs, steaks van de grill en verse vis. Alle hoofdgerechten worden geserveerd met garnituur en een keuze uit krieltjes, frietjes of aardappelkroketjes.</p>
            @if(count($site['menuNotes']))
                <ul class="menu-notes">
                    @foreach($site['menuNotes'] as $note)<li>{{ $note }}</li>@endforeach
                </ul>
            @endif
        </div>
    </header>

    <div class="menu-bar" data-menu-bar>
        <div class="wrap menu-bar__inner">
            <nav class="menu-bar__sections" aria-label="Onderdelen van de menukaart">
                @foreach($menu as $section)
                    <a href="#{{ $section['id'] }}" data-section-link="{{ $section['id'] }}">{{ $section['title'] }}</a>
                @endforeach
            </nav>
            <label class="menu-bar__search">
                <span class="sr-only">Zoek in de menukaart</span>
                <input type="search" placeholder="Zoek een gerecht of drankje…" data-menu-search autocomplete="off">
            </label>
        </div>
        <div class="wrap">
            <nav class="menu-bar__chips" aria-label="Categorieën" data-menu-chips>
                @foreach($menu as $section)
                    @foreach($section['categories'] as $cat)
                        <a href="#{{ $cat['id'] }}" data-section="{{ $section['id'] }}">{{ $cat['title'] }}</a>
                    @endforeach
                @endforeach
            </nav>
        </div>
    </div>

    <div class="wrap menu-page">
        <p class="menu-empty" data-menu-empty hidden>Niets gevonden. Probeer een ander woord, of vraag het ons gerust.</p>

        @foreach($menu as $section)
            <section id="{{ $section['id'] }}" class="menu-section menu-section--{{ $section['id'] }}" data-menu-section>
                <h2 class="menu-section__title" data-reveal>{{ $section['title'] }}</h2>

                <div class="menu-section__body">
                    @php $photoIndex = 0; @endphp
                    @foreach($section['categories'] as $cat)
                        @php $alt = $cat['image'] && $photoIndex++ % 2 === 1; @endphp
                        <section id="{{ $cat['id'] }}" data-reveal
                                 class="mcat {{ $cat['image'] ? 'mcat--photo' : '' }} {{ $alt ? 'mcat--alt' : '' }} {{ $cat['featured'] ? 'mcat--featured' : '' }} {{ $cat['compact'] ? 'mcat--compact' : '' }}"
                                 data-menu-cat>
                            @if($cat['image'])
                                <div class="mcat__img">
                                    <img src="{{ $cat['image'] }}" alt="{{ $cat['title'] }} bij Brasserie Hafenstube" loading="lazy" width="700" height="500">
                                </div>
                            @endif
                            <div class="mcat__content">
                                <h3 class="mcat__title">{{ $cat['title'] }}</h3>
                                @if($cat['note'])<p class="mcat__note">{{ $cat['note'] }}</p>@endif
                                <ul class="mcat__items">
                                    @foreach($cat['items'] as $item)
                                        <li class="mitem" data-menu-item data-search="{{ Str::lower(Str::ascii($item['name'].' '.($item['desc'] ?? '').' '.$cat['title'])) }}">
                                            <div class="mitem__row">
                                                <span class="mitem__name">{{ $item['name'] }}@if(!empty($item['tag']))<span class="mitem__tag">{{ $item['tag'] }}</span>@endif</span>
                                                <span class="mitem__dots" aria-hidden="true"></span>
                                                @if(!empty($item['price']))
                                                    <span class="mitem__price">{{ $item['price'] }}@if(!empty($item['suffix']))<small> {{ $item['suffix'] }}</small>@endif</span>
                                                @endif
                                            </div>
                                            @if(!empty($item['desc']))<p class="mitem__desc">{{ $item['desc'] }}</p>@endif
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        </section>
                    @endforeach
                </div>
            </section>
        @endforeach

        <aside class="menu-cta" data-reveal>
            <div>
                <h2>Zin gekregen?</h2>
                <p>Reserveer online of bel ons op <a href="tel:{{ $site['contact']['phoneIntl'] }}">{{ $site['contact']['phone'] }}</a>.</p>
            </div>
            <a href="{{ url('/#reserveren') }}" class="btn">Reserveer een tafel</a>
        </aside>
    </div>
@endsection
