@use('App\Enums\Rola')
@php($berria = ! $erabiltzailea->exists)
<x-layouts.app :izenburua="$berria ? 'Erabiltzaile berria' : 'Editatu erabiltzailea'">
<section class="head"><div class="wrap" style="padding-block:20px 24px">
    <a class="crumb" href="{{ route('admin.erabiltzaileak.index') }}"><x-ik izena="back" :tamaina="16" />Erabiltzaileak</a>
    <h1>{{ $berria ? 'Erabiltzaile berria' : $erabiltzailea->name }}</h1>
</div></section>
<section class="wrap sec">
    <form class="form" method="POST" action="{{ $berria ? route('admin.erabiltzaileak.store') : route('admin.erabiltzaileak.update', $erabiltzailea) }}" novalidate>
        @csrf
        @unless ($berria) @method('PUT') @endunless
        <div class="two">
            <div class="fld">
                <label for="name">Izen-abizenak</label>
                <input type="text" id="name" name="name" required maxlength="120" value="{{ old('name', $erabiltzailea->name) }}" @error('name') aria-invalid="true" @enderror>
                <x-errorea eremua="name" />
            </div>
            <div class="fld">
                <label for="email">Helbide elektronikoa</label>
                <input type="email" id="email" name="email" required maxlength="190" value="{{ old('email', $erabiltzailea->email) }}" autocomplete="off" @error('email') aria-invalid="true" @enderror>
                <x-errorea eremua="email" />
            </div>
            <div class="fld">
                <label for="saila_id">Saila</label>
                <select id="saila_id" name="saila_id">
                    <option value="">Sailik gabe (administratzaileentzat bakarrik)</option>
                    @foreach ($sailak as $s)
                        <option value="{{ $s->id }}" @selected((int) old('saila_id', $erabiltzailea->saila_id) === $s->id)>{{ $s->izena }}</option>
                    @endforeach
                </select>
                <x-errorea eremua="saila_id" />
            </div>
            <div class="fld">
                <label for="rola">Rola</label>
                <select id="rola" name="rola">
                    @foreach (Rola::cases() as $r)
                        <option value="{{ $r->value }}" @selected(old('rola', $erabiltzailea->rola?->value) === $r->value)>{{ $r->izena() }}</option>
                    @endforeach
                </select>
                <x-errorea eremua="rola" />
            </div>
            <div class="fld">
                <label for="password">{{ $berria ? 'Pasahitza' : 'Pasahitz berria (hutsik: ez aldatu)' }}</label>
                <input type="password" id="password" name="password" autocomplete="new-password" @if ($berria) required @endif @error('password') aria-invalid="true" @enderror>
                <small>Gutxienez 10 karaktere, letrak eta zenbakiak.</small>
                <x-errorea eremua="password" />
            </div>
            <div class="fld">
                <label for="password_confirmation">Errepikatu pasahitza</label>
                <input type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password">
            </div>
        </div>
        <input type="hidden" name="aktibo" value="0">
        <label class="chk"><input type="checkbox" name="aktibo" value="1" @checked(old('aktibo', $erabiltzailea->aktibo))> Kontu aktiboa (saioa has dezake)</label>
        <div class="fbar">
            <button type="submit" class="btn pri">{{ $berria ? 'Sortu erabiltzailea' : 'Gorde aldaketak' }}</button>
            <a class="btn" href="{{ route('admin.erabiltzaileak.index') }}">Utzi</a>
        </div>
    </form>
</section>
</x-layouts.app>
