@props(['eranskina'])
<a class="fi" href="{{ route('eranskinak.deskargatu', $eranskina) }}" @if ($eranskina->irudiaDa()) data-lb="{{ route('eranskinak.aurrebista', $eranskina) }}" @endif title="Deskargatu {{ $eranskina->jatorrizko_izena }}">
    <span class="pv">
        @if ($eranskina->irudiaDa())
            <img src="{{ route('eranskinak.aurrebista', $eranskina) }}" alt="" loading="lazy">
        @else
            <span class="ext">{{ $eranskina->luzapena() ?: '?' }}</span>
        @endif
    </span>
    <span><b>{{ $eranskina->jatorrizko_izena }}</b><small>{{ $eranskina->tamainaTestua() }}</small></span>
</a>
