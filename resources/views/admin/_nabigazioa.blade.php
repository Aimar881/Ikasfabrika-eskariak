<div class="seg" role="group" aria-label="Administrazioa" style="margin-top:14px">
    <a href="{{ route('admin.erabiltzaileak.index') }}" aria-current="{{ request()->routeIs('admin.erabiltzaileak.*') ? 'true' : 'false' }}">Erabiltzaileak</a>
    <a href="{{ route('admin.estazioak.index') }}" aria-current="{{ request()->routeIs('admin.estazioak.*') ? 'true' : 'false' }}">Estazioak</a>
</div>
