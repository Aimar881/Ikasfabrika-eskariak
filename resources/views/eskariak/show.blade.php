@use('App\Support\Data')
@use('App\Enums\Egoera')
@use('App\Enums\JardueraMota')
@php
    $user = auth()->user();
    $arduraduna = $user->sailekoaDa($eskaria->arduradun_saila_id);
    $urratsak = [Egoera::Zain, Egoera::Hasita, Egoera::Amaituta];
    $uneko = $eskaria->egoera === Egoera::Blokeatuta ? 1 : array_search($eskaria->egoera, $urratsak, true);
    $iraupena = $eskaria->hasiera_data->diffInDays($eskaria->muga_data) + 1;
    $gaur = (int) $eskaria->hasiera_data->diffInDays(today(), false);
    $barraKolorea = match ($eskaria->egoera) { Egoera::Blokeatuta => 'var(--bad)', Egoera::Amaituta => 'var(--ok)', default => 'var(--co)' };
@endphp
<x-layouts.app :izenburua="'#'.$eskaria->id.' '.$eskaria->izenburua">
<section class="head">
    <div class="wrap" style="padding-block:20px 24px">
        <a class="crumb" href="{{ route('eskariak.index') }}"><x-ik izena="back" :tamaina="16" />Eskari guztiak</a>
        <div class="headin" style="padding:0">
            <div>
                <span class="id">#{{ $eskaria->id }}@if ($eskaria->estazioa) · {{ $eskaria->estazioa->izena }}@endif</span>
                <h1 style="font-size:clamp(26px,3.4vw,38px);margin-top:6px;max-width:28ch">{{ $eskaria->izenburua }}</h1>
            </div>
            @can('update', $eskaria)
                <a class="btn" href="{{ route('eskariak.edit', $eskaria) }}"><x-ik izena="edit" />Editatu</a>
            @endcan
        </div>
        <div class="hmeta">
            <x-egoera :egoera="$eskaria->egoera" />
            <x-lehentasuna :lehentasuna="$eskaria->lehentasuna" />
            <span class="lbl"><x-saila :saila="$eskaria->eskatzaileSaila" /> → <x-saila :saila="$eskaria->arduradunSaila" /></span>
            @if ($eskaria->atzeratuta())
                <span class="st bad"><x-ik izena="cal" />{{ -$eskaria->mugaraEgunak() }} egun berandu</span>
            @endif
        </div>
    </div>
</section>

<section class="wrap sec split">
    <div style="display:grid;gap:16px">
        <div class="card">
            <h2>Deskribapena</h2>
            <p class="desc" style="margin-top:10px">{{ $eskaria->deskribapena }}</p>
            <h3 style="margin-top:22px">Eranskinak <span class="lbl">({{ $eskaria->eranskinNagusiak->count() }})</span></h3>
            @if ($eskaria->eranskinNagusiak->isNotEmpty())
                <div class="files">
                    @foreach ($eskaria->eranskinNagusiak as $f)
                        <x-eranskina :eranskina="$f" />
                    @endforeach
                </div>
            @else
                <p class="lbl">Ez dago eranskinik.</p>
            @endif
        </div>

        <div class="card" id="jarduera">
            <h2>Oharrak eta jarduera</h2>
            <ol class="tl">
                @foreach ($eskaria->jarduerak as $a)
                    @php($u = $a->egilea)
                    @switch($a->mota)
                        @case(JardueraMota::Oharra)
                            <li>
                                <span class="av" title="{{ $u->saila?->izena }}">{{ $u->inizialak() }}</span>
                                <div>
                                    <div class="h"><b>{{ $u->name }}</b>@if ($u->saila) · {{ $u->saila->izena }}@endif · <time datetime="{{ $a->created_at->toIso8601String() }}">{{ Data::ordua($a->created_at) }}</time></div>
                                    @if ($a->testua)<div class="bx">{{ $a->testua }}</div>@endif
                                    @if ($a->eranskinak->isNotEmpty())
                                        <div class="files">@foreach ($a->eranskinak as $f)<x-eranskina :eranskina="$f" />@endforeach</div>
                                    @endif
                                </div>
                            </li>
                            @break
                        @case(JardueraMota::Sortu)
                            <li><span class="ev"><x-ik izena="flag" /></span><div class="h"><b>{{ $u->name }}</b>@if ($u->saila) ({{ $u->saila->izena }})@endif eskaria sortu zuen · {{ Data::ordua($a->created_at) }}</div></li>
                            @break
                        @case(JardueraMota::Aldatu)
                            <li><span class="ev"><x-ik izena="edit" /></span><div class="h"><b>{{ $u->name }}</b>: eskariaren datuak aldatu zituen · {{ Data::ordua($a->created_at) }}</div></li>
                            @break
                        @case(JardueraMota::Aurrerapena)
                            <li><span class="ev"><x-ik izena="acc" /></span><div class="h"><b>{{ $u->name }}</b>: aurrerapena <b>% {{ $a->aurrerapena }}</b> · {{ Data::ordua($a->created_at) }}</div></li>
                            @break
                        @case(JardueraMota::Egoera)
                            <li>
                                <span class="ev"><x-ik :izena="$a->egoera_berria->klasea() === 'none' ? 'x' : $a->egoera_berria->klasea()" /></span>
                                <div>
                                    <div class="h"><b>{{ $u->name }}</b>: {{ $a->egoera_aurrekoa?->izena() }} → <b>{{ $a->egoera_berria->izena() }}</b> · {{ Data::ordua($a->created_at) }}</div>
                                    @if ($a->testua)<div class="bx">{{ $a->testua }}</div>@endif
                                </div>
                            </li>
                            @break
                    @endswitch
                @endforeach
            </ol>

            @can('oharra', $eskaria)
                <form class="add" method="POST" action="{{ route('eskariak.oharrak', $eskaria) }}" enctype="multipart/form-data" novalidate>
                    @csrf
                    <label for="testua" class="vh">Ohar berria</label>
                    <textarea id="testua" name="testua" maxlength="5000" placeholder="Idatzi ohar bat {{ $arduraduna ? $eskaria->eskatzaileSaila->izena : $eskaria->arduradunSaila->izena }} sailarentzat…" @error('testua') aria-invalid="true" @enderror>{{ old('testua') }}</textarea>
                    <ul class="ups" data-fitxategi-zerrenda="ohf"></ul>
                    <x-errorea eremua="testua" />
                    <x-errorea eremua="eranskinak" />
                    @foreach ($errors->get('eranskinak.*') as $mezuak)
                        <p class="err">{{ $mezuak[0] }}</p>
                    @endforeach
                    <div class="row">
                        <label class="btn" for="ohf" style="cursor:pointer"><x-ik izena="clip" />Erantsi fitxategia
                            <input type="file" id="ohf" name="eranskinak[]" multiple class="vh" data-max-mb="{{ intdiv(config('eskariak.eranskinak.max_kb'), 1024) }}">
                        </label>
                        <button class="btn pri" type="submit">Gehitu oharra</button>
                    </div>
                </form>
            @else
                <p class="note"><x-ik izena="info" /><span>Eskatzaileak ({{ $eskaria->eskatzaileSaila->izena }}) eta arduradunak ({{ $eskaria->arduradunSaila->izena }}) bakarrik idatz ditzakete oharrak.</span></p>
            @endcan
        </div>
    </div>

    <aside style="display:grid;gap:16px">
        <div class="card">
            <h2>Egoera</h2>
            @if ($eskaria->egoera === Egoera::Ezeztatuta)
                <p style="margin:12px 0 0"><x-egoera :egoera="$eskaria->egoera" /></p>
            @else
                <div class="flow" aria-label="Egoeraren bidea">
                    @foreach ($urratsak as $i => $s)
                        @php($blok = $i === $uneko && $eskaria->egoera === Egoera::Blokeatuta)
                        <span @class(['dn' => $i < $uneko || ($i === $uneko && ! $blok), 'cu' => $i === $uneko, 'bk' => $blok])>{{ $blok ? 'Blokeatuta' : $s->izena() }}</span>
                    @endforeach
                </div>
            @endif

            @if ($trantsizioak)
                <form method="POST" action="{{ route('eskariak.egoera', $eskaria) }}" novalidate>
                    @csrf
                    <label for="egoera-oharra" class="lbl" style="display:block;margin-top:16px">Oharra egoera aldatzean{{ in_array(Egoera::Blokeatuta, $trantsizioak, true) ? ' (derrigorrezkoa blokeatzean)' : '' }}</label>
                    <textarea id="egoera-oharra" name="oharra" maxlength="5000" style="min-height:70px;margin-top:6px" placeholder="Aukerakoa" @error('oharra') aria-invalid="true" @enderror>{{ old('oharra') }}</textarea>
                    <x-errorea eremua="oharra" />
                    <x-errorea eremua="egoera" />
                    <div class="acts">
                        @foreach ($trantsizioak as $t)
                            <button type="submit" name="egoera" value="{{ $t->value }}" @class(['btn', 'pri' => in_array($t, [Egoera::Hasita, Egoera::Amaituta], true), 'dng' => in_array($t, [Egoera::Blokeatuta, Egoera::Ezeztatuta], true)]) @if ($t === Egoera::Ezeztatuta) data-berretsi="Ziur zaude eskari hau ezeztatu nahi duzula?" @endif>{{ $t->ekintza($eskaria->egoera) }}</button>
                        @endforeach
                    </div>
                </form>
            @else
                <p class="note"><x-ik izena="lock" :tamaina="18" /><span>
                    @if ($eskaria->egoera === Egoera::Ezeztatuta)
                        Eskari hau ezeztatuta dago.
                    @else
                        Egoera <b>{{ $eskaria->arduradunSaila->izena }}</b> sailak bakarrik alda dezake.
                    @endif
                </span></p>
            @endif
        </div>

        <div class="card">
            <h2>Plangintza</h2>
            <dl class="kv">
                <dt>Hasiera</dt><dd>{{ Data::laburra($eskaria->hasiera_data) }}</dd>
                <dt>Muga</dt><dd>{{ Data::laburra($eskaria->muga_data) }} <span class="lbl">· {{ $eskaria->irekita() ? Data::erlatiboa($eskaria->muga_data) : 'itxita' }}</span></dd>
                <dt>Iraupena</dt><dd>{{ $iraupena }} egun</dd>
            </dl>
            <div class="mini" aria-hidden="true">
                <i style="left:0;width:100%;background:var(--pale)"></i>
                <i style="left:0;width:{{ $eskaria->aurrerapena }}%;background:{{ $barraKolorea }}"></i>
                @if ($gaur >= 0 && $gaur <= $iraupena)
                    <s style="left:{{ round($gaur / $iraupena * 100, 1) }}%"></s>
                @endif
            </div>

            @can('aldatuAurrerapena', $eskaria)
                <form method="POST" action="{{ route('eskariak.aurrerapena', $eskaria) }}" style="margin-top:14px">
                    @csrf
                    <label for="aurrerapena" class="lbl">Aurrerapena</label>
                    <div class="rng">
                        <input type="range" id="aurrerapena" name="aurrerapena" min="0" max="100" step="5" value="{{ $eskaria->aurrerapena }}" data-irteera="aurrerapena-balioa">
                        <output id="aurrerapena-balioa" for="aurrerapena" style="min-width:4ch;text-align:right;font-weight:700">% {{ $eskaria->aurrerapena }}</output>
                    </div>
                    <button type="submit" class="btn" style="margin-top:8px">Gorde aurrerapena</button>
                </form>
            @else
                <p style="margin:14px 0 0"><span class="lbl">Aurrerapena</span> <b>% {{ $eskaria->aurrerapena }}</b></p>
            @endcan

            @if ($eskaria->aurrekoak->isNotEmpty())
                <h3 style="margin-top:18px;font-size:15px">Honen zain dago</h3>
                @foreach ($eskaria->aurrekoak as $x)
                    <p style="margin:6px 0 0;display:flex;gap:8px;align-items:center;flex-wrap:wrap"><a class="lk" href="{{ route('eskariak.show', $x) }}">#{{ $x->id }} {{ $x->izenburua }}</a><x-egoera :egoera="$x->egoera" /></p>
                @endforeach
            @endif
            @if ($eskaria->ondorengoak->isNotEmpty())
                <h3 style="margin-top:18px;font-size:15px">Honen zain daudenak</h3>
                @foreach ($eskaria->ondorengoak as $x)
                    <p style="margin:6px 0 0"><a class="lk" href="{{ route('eskariak.show', $x) }}">#{{ $x->id }} {{ $x->izenburua }}</a></p>
                @endforeach
            @endif
            <p style="margin:16px 0 0"><a href="{{ route('plangintza', ['noiztik' => $eskaria->hasiera_data->copy()->subWeek()->toDateString()]) }}">Ikusi Gantt diagraman</a></p>
        </div>

        <div class="card">
            <h2>Xehetasunak</h2>
            <dl class="kv">
                <dt>Eskatzailea</dt><dd>{{ $eskaria->sortzailea->name }}<br><span class="lbl">{{ $eskaria->eskatzaileSaila->izena }}</span></dd>
                <dt>Arduraduna</dt><dd>{{ $eskaria->arduradunSaila->izena }}</dd>
                <dt>Estazioa</dt><dd>{{ $eskaria->estazioa?->izena ?? '—' }}</dd>
                <dt>Sortua</dt><dd>{{ Data::ordua($eskaria->created_at) }}</dd>
                @if ($eskaria->itxiera_data)
                    <dt>Itxia</dt><dd>{{ Data::ordua($eskaria->itxiera_data) }}</dd>
                @endif
            </dl>
        </div>
    </aside>
</section>
</x-layouts.app>
