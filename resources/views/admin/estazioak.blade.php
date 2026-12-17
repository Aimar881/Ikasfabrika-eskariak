<x-layouts.app izenburua="Estazioak">
<section class="head"><div class="wrap headin">
    <div>
        <h1>Administrazioa</h1>
        <p class="sub">Ekoizpen-lerroko estazioak, eskariak eta Gantt diagrama estazioka sailkatzeko. Lerroaren plana behin betikoa ez denez, zerrenda hemendik kudeatzen da.</p>
        @include('admin._nabigazioa')
    </div>
</div></section>
<section class="wrap sec" style="display:grid;gap:16px;max-width:900px">
    @if ($errors->has('estazioa'))
        <p class="alert bad" role="alert"><x-ik izena="info" />{{ $errors->first('estazioa') }}</p>
    @endif
    <form class="card" method="POST" action="{{ route('admin.estazioak.store') }}" novalidate>
        @csrf
        <h2>Estazio berria</h2>
        <div class="two" style="margin-top:12px">
            <div class="fld"><label for="izena">Izena</label><input type="text" id="izena" name="izena" maxlength="80" required value="{{ old('izena') }}" @error('izena') aria-invalid="true" @enderror><x-errorea eremua="izena" /></div>
            <div class="fld"><label for="ordena">Ordena lerroan</label><input type="number" id="ordena" name="ordena" min="0" max="999" value="{{ old('ordena') }}"></div>
        </div>
        <div style="margin-top:12px"><button type="submit" class="btn pri"><x-ik izena="plus" />Gehitu</button></div>
    </form>

    <div class="card">
        <h2>Estazioak <span class="lbl">({{ $estazioak->count() }})</span></h2>
        @forelse ($estazioak as $s)
            <div style="border-top:1px solid var(--line);padding-block:12px;margin-top:12px" class="adm">
                <form class="row-form" method="POST" action="{{ route('admin.estazioak.update', $s) }}">
                    @csrf @method('PUT')
                    <label class="vh" for="iz-{{ $s->id }}">Izena</label>
                    <input type="text" id="iz-{{ $s->id }}" name="izena" value="{{ $s->izena }}" maxlength="80" required>
                    <label class="vh" for="or-{{ $s->id }}">Ordena</label>
                    <input type="number" id="or-{{ $s->id }}" name="ordena" value="{{ $s->ordena }}" min="0" max="999">
                    <input type="hidden" name="aktibo" value="0">
                    <label class="chk"><input type="checkbox" name="aktibo" value="1" @checked($s->aktibo)> Aktiboa</label>
                    <button type="submit" class="btn">Gorde</button>
                </form>
                <p class="lbl" style="margin:6px 0 0;display:flex;gap:12px;align-items:center;flex-wrap:wrap">
                    {{ $s->eskariak_count }} eskari
                    @if ($s->eskariak_count === 0)
                        <form method="POST" action="{{ route('admin.estazioak.destroy', $s) }}" class="inline">
                            @csrf @method('DELETE')
                            <button type="submit" class="btn dng" data-berretsi="Ezabatu {{ $s->izena }} estazioa?">Ezabatu</button>
                        </form>
                    @endif
                </p>
            </div>
        @empty
            <p class="lbl">Oraindik ez dago estaziorik. Gehitu lerroko estazioak behin betiko zerrenda onartzen denean.</p>
        @endforelse
    </div>
</section>
</x-layouts.app>
