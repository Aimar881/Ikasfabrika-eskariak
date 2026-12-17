@use('App\Support\Data')
@use('App\Http\Controllers\EskariaController')
@use('App\Enums\Egoera')
<x-layouts.app izenburua="Eskariak">
<section class="head">
    <div class="wrap headin">
        <div>
            <h1>Eskariak</h1>
            <p class="sub">Sailen arteko lan-eskaerak. Arduradun sailak aldatzen du egoera; eskatzaileak eta arduradunak oharrak eta fitxategiak gehi ditzakete.</p>
        </div>
        @can('create', \App\Models\Eskaria::class)
            <a class="btn pri" href="{{ route('eskariak.create') }}"><x-ik izena="plus" />Eskari berria</a>
        @endcan
    </div>
</section>

@if ($estatistikak)
<section class="wrap sec">
    <div class="stats">
        @foreach ($estatistikak as [$etiketa, $balioa, $nagusia])
            <div @class(['stat', 'cur' => $nagusia])><span class="lbl">{{ $etiketa }}</span><b>{{ $balioa }}</b></div>
        @endforeach
    </div>
</section>
@endif

<section class="wrap sec" style="padding-top:4px">
    @php($url = fn (array $aldaketak) => route('eskariak.index', array_filter([...request()->only(['ikuspegia', 'egoera', 'bista', 'q']), 'ikuspegia' => $ikuspegia, ...$aldaketak], fn ($v) => $v !== null && $v !== '')))
    <div class="bar">
        @if (auth()->user()->saila_id)
        <div>
            <div class="seglbl" id="scl">Ikuspegia</div>
            <div class="seg" role="group" aria-labelledby="scl">
                @foreach (EskariaController::IKUSPEGIAK as $k => $l)
                    <a href="{{ $url(['ikuspegia' => $k, 'page' => null]) }}" aria-current="{{ $ikuspegia === $k ? 'true' : 'false' }}">{{ $l }}</a>
                @endforeach
            </div>
        </div>
        @endif
        @if ($bista === 'zerrenda')
        <div>
            <div class="seglbl" id="stl">Egoera</div>
            <div class="seg" role="group" aria-labelledby="stl">
                @foreach (EskariaController::EGOERA_IRAGAZKIAK as $k => $l)
                    <a href="{{ $url(['egoera' => $k, 'page' => null]) }}" aria-current="{{ $egoera === $k ? 'true' : 'false' }}">{{ $l }}<i>{{ $kopuruakIragazkiz[$k] }}</i></a>
                @endforeach
            </div>
        </div>
        @endif
    </div>

    <div class="bar" style="margin-top:14px;justify-content:space-between;align-items:center">
        <form class="srch" method="GET" action="{{ route('eskariak.index') }}" role="search">
            @foreach (['ikuspegia' => $ikuspegia, 'egoera' => $egoera, 'bista' => $bista] as $k => $v)
                <input type="hidden" name="{{ $k }}" value="{{ $v }}">
            @endforeach
            <label class="vh" for="q">Bilatu eskariak</label>
            <x-ik izena="search" />
            <input type="search" id="q" name="q" value="{{ $q }}" placeholder="Bilatu izenburua edo zenbakia…">
        </form>
        <div class="seg" role="group" aria-label="Erakutsi honela">
            <a href="{{ $url(['bista' => null, 'page' => null]) }}" aria-current="{{ $bista === 'zerrenda' ? 'true' : 'false' }}">Zerrenda</a>
            <a href="{{ $url(['bista' => 'taula', 'page' => null]) }}" aria-current="{{ $bista === 'taula' ? 'true' : 'false' }}">Taula</a>
        </div>
    </div>

    <div style="margin-top:16px">
    @if ($bista === 'taula')
        <div class="kb">
            @foreach ([Egoera::Zain, Egoera::Hasita, Egoera::Blokeatuta, Egoera::Amaituta] as $zutabea)
                @php($xs = $eskariak->getCollection()->where('egoera', $zutabea))
                <div class="col">
                    <h3><x-egoera :egoera="$zutabea" /><span class="lbl">{{ $xs->count() }}</span></h3>
                    @forelse ($xs as $e)
                        <a class="kc" href="{{ route('eskariak.show', $e) }}">
                            <span class="row"><span class="id">#{{ $e->id }}</span><x-lehentasuna :lehentasuna="$e->lehentasuna" /></span>
                            <b>{{ $e->izenburua }}</b>
                            <span class="lbl" style="font-size:13px">{{ $e->eskatzaileSaila->izena }} → {{ $e->arduradunSaila->izena }}</span>
                            @if ($zutabea === Egoera::Hasita)
                                <span class="prog" title="% {{ $e->aurrerapena }}"><i style="width:{{ $e->aurrerapena }}%"></i></span>
                            @endif
                            <span class="row">
                                <span style="font-size:13px">
                                    @if ($e->atzeratuta())
                                        <span class="late">{{ -$e->mugaraEgunak() }} egun berandu</span>
                                    @else
                                        Muga: {{ Data::laburra($e->muga_data) }}
                                    @endif
                                </span>
                                @include('eskariak.partials.kontagailuak', ['e' => $e])
                            </span>
                        </a>
                    @empty
                        <p class="lbl" style="margin:4px">Hutsik</p>
                    @endforelse
                </div>
            @endforeach
        </div>
    @elseif ($eskariak->isEmpty())
        <div class="card empty">
            <p>Ez dago eskaririk iragazki hauekin.</p>
            <a class="btn" href="{{ route('eskariak.index', ['ikuspegia' => 'denak', 'egoera' => 'denak']) }}">Garbitu iragazkiak</a>
        </div>
    @else
        <div class="tw">
            <table class="stack">
                <thead><tr><th>Zk.</th><th>Eskaria</th><th>Nork</th><th>Nori</th><th>Egoera</th><th>Lehentasuna</th><th>Muga</th><th><span class="vh">Oharrak eta eranskinak</span></th></tr></thead>
                <tbody>
                @foreach ($eskariak as $e)
                    <tr>
                        <td class="id" data-l="Zk.">#{{ $e->id }}</td>
                        <td data-l="Eskaria"><a class="lk" href="{{ route('eskariak.show', $e) }}">{{ $e->izenburua }}</a>@if ($e->estazioa)<span class="lbl">{{ $e->estazioa->izena }}</span>@endif</td>
                        <td data-l="Nork"><x-saila :saila="$e->eskatzaileSaila" /></td>
                        <td data-l="Nori"><x-saila :saila="$e->arduradunSaila" /></td>
                        <td data-l="Egoera"><x-egoera :egoera="$e->egoera" /></td>
                        <td data-l="Lehentasuna"><x-lehentasuna :lehentasuna="$e->lehentasuna" /></td>
                        <td data-l="Muga">
                            @if ($e->atzeratuta())
                                <span class="late">{{ -$e->mugaraEgunak() }} egun berandu</span>
                            @else
                                {{ Data::laburra($e->muga_data) }}<span class="lbl">{{ $e->irekita() ? Data::erlatiboa($e->muga_data) : 'Itxita' }}</span>
                            @endif
                        </td>
                        <td data-l="">@include('eskariak.partials.kontagailuak', ['e' => $e])</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        {{ $eskariak->links() }}
    @endif
    </div>
</section>
</x-layouts.app>
