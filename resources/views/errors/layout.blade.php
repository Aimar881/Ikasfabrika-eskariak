<x-layouts.app :izenburua="$izenburua">
<section class="wrap err-page">
    <span class="code">{{ $kodea }}</span>
    <h1>{{ $izenburua }}</h1>
    <p class="sub">{{ $azalpena }}</p>
    <a class="btn pri" href="{{ url('/') }}">Itzuli atarira</a>
</section>
</x-layouts.app>
