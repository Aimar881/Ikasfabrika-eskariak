<x-layouts.app izenburua="Saioa hasi">
<section class="auth">
    <form class="card" method="POST" action="{{ url('/saioa-hasi') }}" novalidate>
        @csrf
        <span class="brand">@include('partials.logoa') IkasFabrika</span>
        <div>
            <h1>Eskariak</h1>
            <p class="sub" style="text-align:center;margin-inline:auto">Hasi saioa zure kontuarekin.</p>
        </div>

        @if ($errors->any())
            <p class="alert bad" role="alert"><x-ik izena="info" />{{ $errors->first() }}</p>
        @endif

        <div class="fld">
            <label for="email">Helbide elektronikoa</label>
            <input type="email" id="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" @error('email') aria-invalid="true" @enderror>
        </div>
        <div class="fld">
            <label for="password">Pasahitza</label>
            <input type="password" id="password" name="password" required autocomplete="current-password">
        </div>
        <label class="chk"><input type="checkbox" name="gogoratu" value="1"> Gogoratu gailu honetan</label>
        <button type="submit" class="btn pri">Saioa hasi</button>
        <p class="lbl" style="margin:0;text-align:center">Konturik ez? Eskatu zure saileko arduradunari edo administratzaileari.</p>
    </form>
</section>
</x-layouts.app>
