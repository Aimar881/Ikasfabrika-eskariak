@props(['izenburua' => null])
<!DOCTYPE html>
<html lang="eu">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>{{ $izenburua ? $izenburua.' · ' : '' }}IkasFabrika Eskariak</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
<a class="skip" href="#app">Joan edukira</a>
@auth
<header class="top">
    <div class="wrap topin">
        <a class="brand" href="{{ route('ataria') }}" aria-label="IkasFabrika ataria">
            @include('partials.logoa')
            IkasFabrika
        </a>
        <nav aria-label="Atalak">
            <a href="{{ route('ataria') }}" @if (request()->routeIs('ataria')) aria-current="page" @endif>Ataria</a>
            <a href="{{ route('eskariak.index') }}" @if (request()->routeIs('eskariak.*')) aria-current="page" @endif>Eskariak</a>
            <a href="{{ route('plangintza') }}" @if (request()->routeIs('plangintza')) aria-current="page" @endif>Plangintza</a>
            @if (auth()->user()->isAdmin())
                <a href="{{ route('admin.erabiltzaileak.index') }}" @if (request()->routeIs('admin.*')) aria-current="page" @endif>Administrazioa</a>
            @endif
        </nav>
        <div class="who">
            @if (auth()->user()->saila)
                <span class="pill">{{ auth()->user()->saila->izena }}</span>
            @endif
            <a href="{{ route('profila') }}" title="Nire profila">
                <span class="av" aria-hidden="true">{{ auth()->user()->inizialak() }}</span>
                <span>{{ auth()->user()->name }}</span>
            </a>
            <form method="POST" action="{{ route('saioa.itxi') }}">
                @csrf
                <button type="submit" class="btn-lk">Saioa itxi</button>
            </form>
        </div>
    </div>
</header>
@endauth

<main id="app" tabindex="-1">
    @if (session('mezua'))
        <div class="wrap"><p class="alert ok" role="status"><x-ik izena="ok" />{{ session('mezua') }}</p></div>
    @endif
    {{ $slot }}
</main>

@auth
<footer><div class="wrap">IkasFabrika · Eskariak</div></footer>
<dialog id="lb" aria-labelledby="lbt">
    <div class="dh"><b id="lbt"></b><button type="button" class="btn" data-lb-itxi>Itxi</button></div>
    <div class="db" id="lbb"></div>
</dialog>
@endauth
</body>
</html>
