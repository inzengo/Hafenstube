@extends('layouts.base')

@php $c = $site['contact']; $x = $site['christmas']; @endphp

@push('head')
    <link rel="preload" as="image" href="{{ $site['heroImage'] }}">
@endpush

@section('content')
    {{-- HERO --}}
    <section class="hero" data-parallax style="--hero-image: url('{{ $site['heroImage'] }}')">
        <div class="wrap hero__content">
            <p class="eyebrow">Grevenbicht · Papenhoven</p>
            <h1 class="hero__title">Brasserie <span>Hafenstube</span></h1>
            <p class="hero__sub">Befaamde schnitzels, <em>spareribs</em> &amp; verse&nbsp;vis</p>
            <p class="hero__lead">{{ $site['tagline'] }}</p>
            <div class="hero__actions">
                <a href="#reserveren" class="btn">Reserveer een tafel</a>
                <a href="{{ route('menu') }}" class="btn btn--ghost">Bekijk de menukaart</a>
            </div>
            <div class="hero__meta">
                <p class="hero__status" data-open-status data-hours='@json($site['hours'])'>
                    <span class="dot"></span> <span data-open-text>Openingstijden</span>@if($site['hoursNote']) · {{ $site['hoursNote'] }}@endif
                </p>
                @include('partials.socials', ['variant' => 'hero', 'size' => 20])
            </div>
        </div>
    </section>

    {{-- FAVORIETEN --}}
    @if(count($dishes))
        <section class="section dishes" aria-labelledby="favorieten-titel">
            <div class="wrap">
                <div class="section-head" data-reveal>
                    <div>
                        <p class="eyebrow">Van de kaart</p>
                        <h2 id="favorieten-titel">Onze favorieten</h2>
                    </div>
                    <a href="{{ route('menu') }}" class="link-arrow">Hele menukaart @include('partials.icon', ['name' => 'arrow', 'size' => 18])</a>
                </div>
                <div class="dishes__grid">
                    @foreach($dishes as $dish)
                        <a data-reveal style="--d: {{ $loop->index }}" href="{{ route('menu') }}#{{ $dish['anchor'] }}" class="dish">
                            <div class="dish__img">
                                <img src="{{ $dish['image'] }}" alt="{{ $dish['name'] }} bij Brasserie Hafenstube" loading="lazy" width="600" height="450">
                                @if(!empty($dish['tag']))<span class="dish__tag">{{ $dish['tag'] }}</span>@endif
                            </div>
                            <div class="dish__body">
                                <span class="dish__cat">{{ $dish['category'] }}</span>
                                <h3>{{ $dish['name'] }}</h3>
                                @if(!empty($dish['desc']))<p>{{ $dish['desc'] }}</p>@endif
                                @if(!empty($dish['price']))<span class="dish__price">€ {{ $dish['price'] }}</span>@endif
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- OVER ONS --}}
    <section id="over" class="section section--cream">
        <div class="wrap about">
            <div class="about__media" data-reveal="img">
                <img src="{{ $site['about']['image'] }}" alt="Sfeer bij Brasserie Hafenstube in Papenhoven" loading="lazy" width="700" height="875">
            </div>
            <div class="about__text" data-reveal="right">
                <p class="eyebrow">Over ons</p>
                <h2>{{ $site['about']['title'] }}</h2>
                @foreach($site['about']['paragraphs'] as $p)
                    <p>{{ $p }}</p>
                @endforeach
                @if($site['about']['signature'])
                    <p class="about__sig">Tot snel! <span>{{ $site['about']['signature'] }}</span></p>
                @endif
            </div>
        </div>
    </section>

    {{-- KERST --}}
    @if($x['active'])
        <section class="xmas-banner" data-parallax style="--xmas-image: url('{{ $x['image'] }}')">
            <div class="wrap xmas-banner__inner" data-reveal>
                <div>
                    <p class="eyebrow">Feestdagen</p>
                    <h2>{{ $x['title'] }}</h2>
                    <p>{{ $x['text'] }}</p>
                </div>
                <div class="xmas-banner__cta">
                    @if($x['price'])<span class="xmas-banner__price">€ {{ $x['price'] }} <small>p.p.</small></span>@endif
                    <a href="{{ route('christmas') }}" class="btn">Bekijk het kerstmenu</a>
                </div>
            </div>
        </section>
    @endif

    {{-- TERRAS + OPENINGSTIJDEN --}}
    <section id="terras" class="section section--dark">
        <div class="wrap terrace">
            <div data-reveal>
                <p class="eyebrow">Terras</p>
                <h2>{{ $site['terrace']['title'] }}</h2>
                <p class="muted">{{ $site['terrace']['text'] }}</p>
                @if($site['terrace']['note'])<p class="terrace__note">{{ $site['terrace']['note'] }}</p>@endif
                <div class="hours" id="openingstijden">
                    <h3>Openingstijden</h3>
                    <dl>
                        @foreach($site['hours'] as $h)
                            <div data-weekday="{{ $h['weekday'] }}">
                                <dt>{{ $h['day'] }}</dt>
                                <dd>{{ $h['closed'] ? 'Gesloten' : $h['open'].' – '.$h['close'] }}</dd>
                            </div>
                        @endforeach
                    </dl>
                    @if($site['hoursNote'])<p class="muted small">{{ $site['hoursNote'] }}</p>@endif
                </div>
            </div>
            <div class="terrace__grid" data-reveal="right">
                @foreach(array_slice($site['terrace']['images'], 0, 2) as $i => $img)
                    <img src="{{ $img }}" alt="Het terras van Brasserie Hafenstube, foto {{ $i + 1 }}" loading="lazy" width="800" height="500">
                @endforeach
            </div>
        </div>
    </section>

    {{-- RESERVEREN --}}
    <section id="reserveren" class="section section--dark reserve">
        <div class="wrap reserve__inner">
            <div class="reserve__intro" data-reveal>
                <p class="eyebrow">Reserveren</p>
                <h2>Reserveer een tafel</h2>
                <p class="muted">{{ $reservations['intro'] ?: "Online reserveren kan tot en met {$reservations['maxParty']} personen. Voor vandaag of grotere groepen bel je ons even." }}</p>
                <a href="tel:{{ $c['phoneIntl'] }}" class="reserve__phone">{{ $c['phone'] }}</a>
                <a href="https://wa.me/{{ ltrim($c['phoneIntl'], '+') }}" class="reserve__wa" target="_blank" rel="noopener">
                    @include('partials.icon', ['name' => 'whatsapp', 'size' => 18]) Of stuur een WhatsApp-bericht
                </a>
            </div>
            <div id="reserve-form" data-reveal="right" style="--d: 1" data-config='@json($reservations)' data-contact='@json(['phone' => $c['phone'], 'phoneIntl' => $c['phoneIntl']])'>
                <noscript><p>Reserveren gaat het snelst telefonisch: <a href="tel:{{ $c['phoneIntl'] }}">{{ $c['phone'] }}</a>.</p></noscript>
            </div>
        </div>
    </section>

    {{-- CADEAUBON + VOLG ONS --}}
    <section class="section section--cream">
        <div class="wrap cards">
            @if(!empty($site['giftcard']['active']))
                <article id="cadeaubon" class="card" data-reveal>
                    <p class="eyebrow">Cadeau</p>
                    <h2>{{ $site['giftcard']['title'] }}</h2>
                    <p class="muted">{{ $site['giftcard']['text'] }}</p>
                    <div class="giftcard" aria-hidden="true">
                        <img src="/img/logo.svg" alt="">
                        <span>Dinerbon</span>
                    </div>
                </article>
            @endif
            <article class="card card--feature follow" data-reveal style="--d: 1">
                <p class="eyebrow">Blijf op de hoogte</p>
                <h2>Volg Hafenstube</h2>
                <p>Nieuwe gerechten, acties en de sfeer op het terras: je ziet het als eerste op onze socials.</p>
                @include('partials.socials', ['variant' => 'big', 'labels' => true, 'size' => 22])
                @if(!empty($c['reviewUrl']))
                    <a href="{{ $c['reviewUrl'] }}" class="follow__review" target="_blank" rel="noopener">
                        @include('partials.icon', ['name' => 'star', 'size' => 18]) Lekker gegeten? Laat een review achter
                    </a>
                @endif
            </article>
        </div>
    </section>

    {{-- CONTACT + KAART --}}
    <section id="contact" class="section">
        <div class="wrap contact">
            <div data-reveal>
                <p class="eyebrow">Contact &amp; route</p>
                <h2>Kom langs</h2>
                <address>{{ $c['street'] }}<br>{{ $c['postal'] }} {{ $c['city'] }}</address>
                <ul class="contact__list">
                    <li>@include('partials.icon', ['name' => 'phone', 'size' => 18]) <a href="tel:{{ $c['phoneIntl'] }}">{{ $c['phone'] }}</a></li>
                    @if(!empty($c['email']))<li>@include('partials.icon', ['name' => 'mail', 'size' => 18]) <a href="mailto:{{ $c['email'] }}">{{ $c['email'] }}</a></li>@endif
                    <li>@include('partials.icon', ['name' => 'pin', 'size' => 18]) <a href="{{ $c['mapsUrl'] }}" target="_blank" rel="noopener">Plan je route</a></li>
                </ul>
                @include('partials.socials', ['variant' => 'contact', 'size' => 20])
            </div>
            <div class="map" data-reveal="zoom" style="--d: 1">
                <iframe src="{{ $c['mapsEmbed'] }}" title="Kaart: Brasserie Hafenstube, {{ $c['street'] }}, {{ $c['city'] }}" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe>
            </div>
        </div>
    </section>
@endsection
