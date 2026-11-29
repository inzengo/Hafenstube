@php $c = $site['contact']; @endphp
<footer class="footer">
    <div class="wrap footer__grid">
        <div class="footer__brand">
            <img src="/img/logo.svg" alt="Brasserie Hafenstube" width="180" height="50" loading="lazy">
            <p>{{ $site['tagline'] }}</p>
            @include('partials.socials', ['variant' => 'footer', 'size' => 22])
        </div>
        <div>
            <h2 class="footer__title">Contact</h2>
            <address>
                <a href="{{ $c['mapsUrl'] }}" target="_blank" rel="noopener">{{ $c['street'] }}<br>{{ $c['postal'] }} {{ $c['city'] }}</a><br>
                <a href="tel:{{ $c['phoneIntl'] }}">{{ $c['phone'] }}</a><br>
                @if(!empty($c['email']))<a href="mailto:{{ $c['email'] }}">{{ $c['email'] }}</a>@endif
            </address>
        </div>
        <div>
            <h2 class="footer__title">Openingstijden</h2>
            <dl class="footer__hours">
                @foreach($site['hours'] as $h)
                    <div><dt>{{ $h['day'] }}</dt><dd>{{ $h['closed'] ? 'Gesloten' : $h['open'].' – '.$h['close'] }}</dd></div>
                @endforeach
            </dl>
        </div>
        <div>
            <h2 class="footer__title">Snel naar</h2>
            <ul class="footer__links">
                <li><a href="{{ route('menu') }}">Menukaart</a></li>
                @if($site['christmas']['active'])<li><a href="{{ route('christmas') }}">Kerstmenu</a></li>@endif
                <li><a href="{{ url('/#reserveren') }}">Reserveren</a></li>
                @if(!empty($site['giftcard']['active']))<li><a href="{{ url('/#cadeaubon') }}">Cadeaubon</a></li>@endif
                @if(!empty($c['reviewUrl']))<li><a href="{{ $c['reviewUrl'] }}" target="_blank" rel="noopener">Schrijf een review</a></li>@endif
            </ul>
        </div>
    </div>
    <div class="wrap footer__bottom">
        <span>© {{ date('Y') }} Brasserie Hafenstube · Papenhoven</span>
        <a href="{{ route('privacy') }}">Privacy</a>
    </div>
</footer>
<a href="{{ url('/#reserveren') }}" class="mobile-cta">Reserveer een tafel</a>
