@use('App\Support\Data')
@use('App\Services\Gantt')
@use('App\Enums\Egoera')
@php
    $gaurX = $gantt->gaurX();
    $url = fn (array $a) => route('plangintza', array_filter([...request()->only(['asteak', 'taldea', 'noiztik']), ...$a], fn ($v) => $v !== null && $v !== ''));
    $atzeratuak = $taldeak->flatMap(fn ($t) => $t['eskariak'])->filter->atzeratuta()->count();
    $hutsik = $taldeak->every(fn ($t) => $t['eskariak']->isEmpty());
@endphp
<x-layouts.app izenburua="Plangintza">
<section class="head">
    <div class="wrap headin">
        <div>
            <h1>Plangintza</h1>
            <p class="sub">Eskariak denbora-lerroan, {{ $taldea === 'saila' ? 'arduradun sailka' : 'estazioka' }}.
                @if ($atzeratuak)<b class="late">{{ $atzeratuak }} eskari atzeratuta.</b>@else Ez dago eskari atzeraturik tarte honetan.@endif
            </p>
        </div>
        @can('create', \App\Models\Eskaria::class)
            <a class="btn pri" href="{{ route('eskariak.create') }}"><x-ik izena="plus" />Eskari berria</a>
        @endcan
    </div>
</section>

<section class="wrap sec">
    <div class="bar" style="margin-bottom:16px;justify-content:space-between">
        <div class="bar">
            <div>
                <div class="seglbl" id="gwl">Tartea</div>
                <div class="seg" role="group" aria-labelledby="gwl">
                    @foreach (Gantt::ASTEAK as $w)
                        <a href="{{ $url(['asteak' => $w]) }}" aria-current="{{ $gantt->asteak === $w ? 'true' : 'false' }}">{{ $w }} aste</a>
                    @endforeach
                </div>
            </div>
            <div>
                <div class="seglbl" id="ggl">Taldekatu</div>
                <div class="seg" role="group" aria-labelledby="ggl">
                    <a href="{{ $url(['taldea' => null]) }}" aria-current="{{ $taldea === 'saila' ? 'true' : 'false' }}">Sailka</a>
                    <a href="{{ $url(['taldea' => 'estazioa']) }}" aria-current="{{ $taldea === 'estazioa' ? 'true' : 'false' }}">Estazioka</a>
                </div>
            </div>
        </div>
        <div>
            <div class="seglbl" id="gnl">{{ Data::urtearekin($gantt->hasiera) }} – {{ Data::laburra($gantt->amaiera) }}</div>
            <div class="seg" role="group" aria-labelledby="gnl">
                <a href="{{ $url(['noiztik' => $gantt->hasiera->copy()->subWeeks(max(1, intdiv($gantt->asteak, 2)))->toDateString()]) }}">‹ Lehenago</a>
                <a href="{{ $url(['noiztik' => null]) }}">Gaur</a>
                <a href="{{ $url(['noiztik' => $gantt->hasiera->copy()->addWeeks(max(1, intdiv($gantt->asteak, 2)))->toDateString()]) }}">Geroago ›</a>
            </div>
        </div>
    </div>

    @if ($hutsik)
        <div class="card empty"><p>Ez dago eskaririk tarte honetan.</p></div>
    @else
    <div class="gt" style="--wkw:{{ round(100 / $gantt->asteak, 4) }}%">
        <div class="gg">
            <div class="gh">Eskaria</div>
            <div class="gw">
                @foreach ($gantt->asteMarkak() as $m)
                    <span style="left:{{ $m['x'] }}%">{{ Data::laburra($m['testua']) }}</span>
                @endforeach
                @if ($gaurX !== null)<span class="td" style="left:{{ $gaurX }}%">Gaur</span>@endif
            </div>

            @foreach ($taldeak as $t)
                @continue($t['eskariak']->isEmpty())
                <div class="grp"><span>@if ($t['kodea'])<span class="dp"><em>{{ $t['kodea'] }}</em>{{ $t['izena'] }}</span>@else{{ $t['izena'] }}@endif<span class="lbl" style="font-weight:400">· {{ $t['eskariak']->count() }}</span></span></div>
                @foreach ($t['eskariak'] as $e)
                    @php($b = $gantt->barra($e))
                    <div class="gl">
                        <span class="id">#{{ $e->id }} · {{ $e->eskatzaileSaila->izena }} →{{ $taldea === 'saila' ? '' : ' '.$e->arduradunSaila->izena }}</span>
                        <a href="{{ route('eskariak.show', $e) }}">{{ $e->izenburua }}</a>
                        @if ($e->aurrekoak->isNotEmpty())
                            <span class="dep">Honen zain: {{ $e->aurrekoak->map(fn ($x) => '#'.$x->id)->implode(', ') }}</span>
                        @endif
                    </div>
                    <div class="gr">
                        @if ($b)
                            @php($azalpena = '#'.$e->id.': '.Data::laburra($e->hasiera_data).' – '.Data::laburra($e->muga_data).', '.$e->egoera->izena().', % '.$e->aurrerapena.($e->atzeratuta() ? ', atzeratuta' : ''))
                            <a @class(['gb', $e->egoera->value, 'lt' => $e->atzeratuta()]) href="{{ route('eskariak.show', $e) }}" style="left:{{ $b['left'] }}%;width:{{ $b['width'] }}%" title="{{ $azalpena }}" aria-label="{{ $azalpena }}">
                                <i style="width:{{ $e->aurrerapena }}%"></i>
                                <span>{{ match ($e->egoera) { Egoera::Amaituta => '✓', Egoera::Zain => 'Zain', default => '% '.$e->aurrerapena } }}</span>
                            </a>
                        @endif
                        @if ($gaurX !== null)<div class="gnow" style="left:{{ $gaurX }}%"></div>@endif
                    </div>
                @endforeach
            @endforeach
        </div>
    </div>
    @endif
    <div class="leg">
        <span><i style="background:var(--pale);border:2px dashed var(--acc)"></i>Zain</span>
        <span><i style="background:var(--co)"></i>Hasita (ilunagoa: egindakoa)</span>
        <span><i style="background:var(--bad)"></i>Blokeatuta</span>
        <span><i style="background:var(--ok)"></i>Amaituta</span>
        <span><i style="background:var(--bg);box-shadow:0 0 0 2px var(--bad)"></i>Atzeratuta</span>
        <span><i style="width:2px;height:16px;background:var(--bad)"></i>Gaur</span>
    </div>
</section>
</x-layouts.app>
