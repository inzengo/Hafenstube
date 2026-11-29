@extends('layouts.base')

@php $x = $site['christmas']; $c = $site['contact']; @endphp

@section('content')
    <header class="page-hero page-hero--xmas" style="--page-image: url('{{ $x['image'] }}')">
        <div class="wrap">
            <nav class="breadcrumbs" aria-label="Kruimelpad"><a href="{{ route('home') }}">Home</a> <span>/</span> Kerstmenu</nav>
            <p class="eyebrow">1e &amp; 2e Kerstdag</p>
            <h1>Kerstmenu bij Brasserie Hafenstube</h1>
            <p class="page-hero__lead">{{ $x['text'] }}</p>
            <div class="hero__actions">
                <a href="tel:{{ $c['phoneIntl'] }}" class="btn">@include('partials.icon', ['name' => 'phone', 'size' => 18]) Bel om te reserveren</a>
                @if($x['price'])<span class="xmas-price">€ {{ $x['price'] }} <small>per persoon</small></span>@endif
            </div>
        </div>
    </header>

    <section class="section section--cream">
        <div class="wrap xmas">
            <div class="xmas__menu">
                <div class="xmas__card" data-reveal>
                    <img src="/img/logo.svg" alt="" class="xmas__logo" width="160" height="44">
                    <p class="eyebrow xmas__eyebrow">Kerstmenu {{ now()->year }}</p>
                    @forelse($x['courses'] as $course)
                        <section class="xmas__course" data-reveal style="--d: {{ $loop->index + 1 }}">
                            <h2>{{ $course['title'] }}</h2>
                            @if(count($course['dishes']) > 1)<p class="xmas__choice">keuze uit</p>@endif
                            <ul>
                                @foreach($course['dishes'] as $dish)
                                    <li>
                                        <strong>{{ $dish['name'] }}</strong>
                                        @if(!empty($dish['description']))<span>{{ $dish['description'] }}</span>@endif
                                    </li>
                                @endforeach
                            </ul>
                        </section>
                    @empty
                        <p>Het kerstmenu wordt binnenkort bekendgemaakt.</p>
                    @endforelse
                    @if($x['price'])<p class="xmas__total">€ {{ $x['price'] }} per persoon</p>@endif
                </div>
            </div>
            <aside class="xmas__info" data-reveal="right" style="--d: 1">
                <h2>Zo werkt het</h2>
                @if(count($x['details']))
                    <ul class="checklist">
                        @foreach($x['details'] as $d)<li>{{ $d }}</li>@endforeach
                    </ul>
                @endif
                @if($x['note'])<p class="muted">{{ $x['note'] }}</p>@endif
                <div class="xmas__contact">
                    <p>Reserveren voor het kerstdiner gaat alleen telefonisch:</p>
                    <a href="tel:{{ $c['phoneIntl'] }}" class="xmas__phone">{{ $c['phone'] }}</a>
                    @if(!empty($c['email']))
                        <p class="muted small">Je menukeuze kun je ook mailen naar <a href="mailto:{{ $c['email'] }}?subject=Menukeuze%20kerstdiner">{{ $c['email'] }}</a>.</p>
                    @endif
                </div>
            </aside>
        </div>
    </section>
@endsection
