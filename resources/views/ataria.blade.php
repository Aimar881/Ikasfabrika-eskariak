<x-layouts.app izenburua="Ataria">
<section class="hero">
    <div class="hl">
        <div>
            <h1>Saguen fabrikako ataria</h1>
            <p class="sub">Aukeratu zein aplikaziotara sartu nahi duzun.</p>
        </div>
        <div class="doors">
            @if ($kpiUrl)
                <a class="door" href="{{ $kpiUrl }}">
            @else
                <div class="door off" aria-disabled="true">
            @endif
                <span class="ic"><x-ik izena="chart" :tamaina="26" /></span>
                <span>
                    <h2>KPI panela</h2>
                    <p>Fabrikako KPIak: Ekoizpena, Ahalmena, Prozesua eta Mantenimendua.</p>
                    <span class="tag"><x-ik izena="lock" :tamaina="14" />{{ $kpiUrl ? 'Ikastetxeko sarean soilik' : 'Laster' }}</span>
                </span>
                <span class="arw"><x-ik izena="arrow" /></span>
            {!! $kpiUrl ? '</a>' : '</div>' !!}

            <a class="door" href="{{ route('eskariak.index') }}">
                <span class="ic"><x-ik izena="inbox" :tamaina="26" /></span>
                <span>
                    <h2>Eskariak</h2>
                    <p>Sailen arteko eskaerak: fitxategiak, egoerak, oharrak eta Gantt plangintza.</p>
                    <span class="tag"><x-ik izena="globe" :tamaina="14" />Kanpotik ere bai, suebakiaren atzean</span>
                </span>
                <span class="arw"><x-ik izena="arrow" /></span>
            </a>
        </div>
    </div>
    <div class="hr" aria-hidden="true">
        @include('partials.sagua')
        <div class="chip c1">Eskari irekiak<b>{{ $irekiak }} eskari</b></div>
        @if ($nireSailari !== null)
            <div class="chip c2">{{ auth()->user()->saila->izena }} sailarentzat<b>{{ $nireSailari }} zain edo martxan</b></div>
        @endif
    </div>
</section>
</x-layouts.app>
