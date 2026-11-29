@extends('layouts.base')

@section('content')
    <header class="page-hero page-hero--plain">
        <div class="wrap">
            <nav class="breadcrumbs" aria-label="Kruimelpad"><a href="{{ route('home') }}">Home</a> <span>/</span> Privacy</nav>
            <h1>Privacyverklaring</h1>
        </div>
    </header>
    <section class="section">
        <div class="wrap legal">
            {!! str($body)->sanitizeHtml() !!}
        </div>
    </section>
@endsection
