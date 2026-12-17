@use('App\Enums\Lehentasuna')
@php
    $berria = ! $eskaria->exists;
    $aukeratuak = collect(old('aurrekoak', $berria ? [] : $eskaria->aurrekoak->pluck('id')->all()))->map(fn ($v) => (int) $v)->all();
    $konfig = config('eskariak.eranskinak');
@endphp
<x-layouts.app :izenburua="$berria ? 'Eskari berria' : 'Editatu #'.$eskaria->id">
<section class="head">
    <div class="wrap" style="padding-block:20px 24px">
        <a class="crumb" href="{{ $berria ? route('eskariak.index') : route('eskariak.show', $eskaria) }}"><x-ik izena="back" :tamaina="16" />{{ $berria ? 'Eskari guztiak' : '#'.$eskaria->id.' eskaria' }}</a>
        <h1>{{ $berria ? 'Eskari berria' : 'Editatu eskaria' }}</h1>
        <p class="sub">{{ $nireSaila->izena }} sailaren izenean {{ $berria ? 'bidaliko da' : 'bidalia' }}. Arduradun sailak aldatuko du egoera.</p>
    </div>
</section>

<section class="wrap sec">
    @if ($errors->any())
        <div class="alert bad" role="alert" style="max-width:820px;margin:0 0 20px"><x-ik izena="info" /><span>Zuzendu adierazitako eremuak.</span></div>
    @endif
    <form class="form" method="POST" action="{{ $berria ? route('eskariak.store') : route('eskariak.update', $eskaria) }}" enctype="multipart/form-data" novalidate>
        @csrf
        @unless ($berria) @method('PUT') @endunless

        <div class="fld">
            <label for="izenburua">Izenburua</label>
            <input type="text" id="izenburua" name="izenburua" maxlength="160" required value="{{ old('izenburua', $eskaria->izenburua) }}" @error('izenburua') aria-invalid="true" aria-describedby="izenburua-e" @enderror>
            <x-errorea eremua="izenburua" />
        </div>

        <fieldset class="fld" @error('arduradun_saila_id') aria-describedby="arduradun_saila_id-e" @enderror>
            <legend>Zein sailek egin behar du?</legend>
            <div class="chips">
                @foreach ($sailak as $s)
                    <label>
                        <input type="radio" name="arduradun_saila_id" value="{{ $s->id }}" required @checked((int) old('arduradun_saila_id', $eskaria->arduradun_saila_id) === $s->id)>
                        <span class="dp"><em>{{ $s->kodea }}</em></span>
                        <span>{{ $s->izena }}</span>
                    </label>
                @endforeach
            </div>
            <x-errorea eremua="arduradun_saila_id" />
        </fieldset>

        <div class="fld">
            <label for="deskribapena">Deskribapena</label>
            <textarea id="deskribapena" name="deskribapena" rows="6" maxlength="10000" required placeholder="Zer behar duzu, zergatik, eta noiz jotzen da amaitutzat?" @error('deskribapena') aria-invalid="true" aria-describedby="deskribapena-e" @enderror>{{ old('deskribapena', $eskaria->deskribapena) }}</textarea>
            <x-errorea eremua="deskribapena" />
        </div>

        <div class="two">
            <div class="fld">
                <label for="estazioa_id">Estazioa <span class="lbl" style="font-weight:400">(aukerakoa)</span></label>
                <select id="estazioa_id" name="estazioa_id">
                    <option value="">{{ $estazioak->isEmpty() ? 'Ez dago estaziorik definituta' : 'Bat ere ez / lerro osoa' }}</option>
                    @foreach ($estazioak as $s)
                        <option value="{{ $s->id }}" @selected((int) old('estazioa_id', $eskaria->estazioa_id) === $s->id)>{{ $s->izena }}</option>
                    @endforeach
                </select>
                <x-errorea eremua="estazioa_id" />
            </div>
            <div class="fld">
                <label for="lehentasuna">Lehentasuna</label>
                <select id="lehentasuna" name="lehentasuna">
                    @foreach (Lehentasuna::cases() as $l)
                        <option value="{{ $l->value }}" @selected((int) old('lehentasuna', $eskaria->lehentasuna?->value) === $l->value)>{{ $l->izena() }}</option>
                    @endforeach
                </select>
                <x-errorea eremua="lehentasuna" />
            </div>
            <div class="fld">
                <label for="hasiera_data">Hasiera-data</label>
                <input type="date" id="hasiera_data" name="hasiera_data" required value="{{ old('hasiera_data', $eskaria->hasiera_data?->toDateString()) }}" @error('hasiera_data') aria-invalid="true" @enderror>
                <x-errorea eremua="hasiera_data" />
            </div>
            <div class="fld">
                <label for="muga_data">Muga-data</label>
                <input type="date" id="muga_data" name="muga_data" required value="{{ old('muga_data', $eskaria->muga_data?->toDateString()) }}" @error('muga_data') aria-invalid="true" @enderror>
                <x-errorea eremua="muga_data" />
            </div>
        </div>

        <div class="fld">
            <label for="aurrekoak">Beste eskari baten zain dago? <span class="lbl" style="font-weight:400">(aukerakoa, gehienez 5; Ctrl tekla hainbat aukeratzeko)</span></label>
            <select id="aurrekoak" name="aurrekoak[]" multiple size="5">
                @foreach ($irekiak as $x)
                    <option value="{{ $x->id }}" @selected(in_array($x->id, $aukeratuak, true))>#{{ $x->id }} {{ $x->izenburua }}</option>
                @endforeach
            </select>
            <x-errorea eremua="aurrekoak" />
        </div>

        @if ($berria)
        <div class="fld">
            <span style="font-weight:600;font-size:15px">Eranskinak</span>
            <div class="dz" data-dropzone="eranskinak">
                <x-ik izena="up" :tamaina="30" />
                <span>Arrastatu fitxategiak hona, edo</span>
                <label class="btn" for="eranskinak" style="cursor:pointer">Aukeratu fitxategiak
                    <input type="file" id="eranskinak" name="eranskinak[]" multiple class="vh" data-max-mb="{{ intdiv($konfig['max_kb'], 1024) }}" accept="{{ collect($konfig['luzapenak'])->map(fn ($l) => '.'.$l)->implode(',') }}">
                </label>
                <small>Irudiak, PDF, STEP, STL, DXF, XLSX… · Gehienez {{ intdiv($konfig['max_kb'], 1024) }} MB fitxategiko, {{ $konfig['max_kopurua'] }} fitxategi</small>
            </div>
            <ul class="ups" data-fitxategi-zerrenda="eranskinak"></ul>
            <x-errorea eremua="eranskinak" />
            @foreach ($errors->get('eranskinak.*') as $mezuak)
                <p class="err">{{ $mezuak[0] }}</p>
            @endforeach
        </div>
        @endif

        <div class="fbar">
            <button type="submit" class="btn pri">{{ $berria ? 'Bidali eskaria' : 'Gorde aldaketak' }}</button>
            <a class="btn" href="{{ $berria ? route('eskariak.index') : route('eskariak.show', $eskaria) }}">Utzi</a>
        </div>
    </form>
</section>
</x-layouts.app>
