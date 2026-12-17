<x-layouts.app izenburua="Nire profila">
<section class="head"><div class="wrap" style="padding-block:24px">
    <h1>Nire profila</h1>
    <p class="sub">{{ auth()->user()->name }} · {{ auth()->user()->email }}@if (auth()->user()->saila) · {{ auth()->user()->saila->izena }}@endif · {{ auth()->user()->rola->izena() }}</p>
</div></section>
<section class="wrap sec">
    <form class="form card" method="POST" action="{{ route('profila.pasahitza') }}" style="max-width:520px" novalidate>
        @csrf @method('PUT')
        <h2>Aldatu pasahitza</h2>
        <div class="fld">
            <label for="oraingo_pasahitza">Oraingo pasahitza</label>
            <input type="password" id="oraingo_pasahitza" name="oraingo_pasahitza" required autocomplete="current-password" @error('oraingo_pasahitza') aria-invalid="true" @enderror>
            <x-errorea eremua="oraingo_pasahitza" />
        </div>
        <div class="fld">
            <label for="password">Pasahitz berria</label>
            <input type="password" id="password" name="password" required autocomplete="new-password" @error('password') aria-invalid="true" @enderror>
            <small>Gutxienez 10 karaktere, letrak eta zenbakiak.</small>
            <x-errorea eremua="password" />
        </div>
        <div class="fld">
            <label for="password_confirmation">Errepikatu pasahitz berria</label>
            <input type="password" id="password_confirmation" name="password_confirmation" required autocomplete="new-password">
        </div>
        <div><button type="submit" class="btn pri">Gorde pasahitza</button></div>
    </form>
</section>
</x-layouts.app>
