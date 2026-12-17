@use('App\Support\Data')
<x-layouts.app izenburua="Erabiltzaileak">
<section class="head"><div class="wrap headin">
    <div>
        <h1>Administrazioa</h1>
        <p class="sub">Erabiltzaileak sail bati lotuta daude. Ez dago izen-emate publikorik: kontuak hemendik sortzen dira.</p>
        @include('admin._nabigazioa')
    </div>
    <a class="btn pri" href="{{ route('admin.erabiltzaileak.create') }}"><x-ik izena="plus" />Erabiltzaile berria</a>
</div></section>
<section class="wrap sec">
    @if ($erabiltzaileak->isEmpty())
        <div class="card empty"><p>Ez dago erabiltzailerik.</p></div>
    @else
    <div class="tw">
        <table class="stack adm">
            <thead><tr><th>Izena</th><th>Helbide elektronikoa</th><th>Saila</th><th>Rola</th><th>Azken saioa</th><th><span class="vh">Ekintzak</span></th></tr></thead>
            <tbody>
            @foreach ($erabiltzaileak as $u)
                <tr>
                    <td data-l="Izena"><b>{{ $u->name }}</b> @unless ($u->aktibo)<span class="badge-off">Desaktibatua</span>@endunless</td>
                    <td data-l="Posta">{{ $u->email }}</td>
                    <td data-l="Saila">@if ($u->saila)<x-saila :saila="$u->saila" />@else<span class="lbl">—</span>@endif</td>
                    <td data-l="Rola">{{ $u->rola->izena() }}</td>
                    <td data-l="Azken saioa">{{ $u->azken_saioa ? Data::ordua($u->azken_saioa) : 'Inoiz ez' }}</td>
                    <td data-l=""><a class="btn" href="{{ route('admin.erabiltzaileak.edit', $u) }}"><x-ik izena="edit" />Editatu</a></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    {{ $erabiltzaileak->links() }}
    @endif
</section>
</x-layouts.app>
