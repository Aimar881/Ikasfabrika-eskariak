<?php

namespace App\Http\Controllers;

use App\Enums\Egoera;
use App\Enums\Lehentasuna;
use App\Http\Requests\EskariaRequest;
use App\Models\Eskaria;
use App\Models\Estazioa;
use App\Models\Saila;
use App\Policies\EskariaPolicy;
use App\Services\EskariaZerbitzua;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EskariaController extends Controller
{
    public const IKUSPEGIAK = ['niri' => 'Nire sailari', 'nik' => 'Nire sailak bidaliak', 'denak' => 'Guztiak'];

    public const EGOERA_IRAGAZKIAK = ['irekiak' => 'Irekiak', 'zain' => 'Zain', 'hasita' => 'Hasita',
        'blokeatuta' => 'Blokeatuta', 'amaituta' => 'Amaituta', 'ezeztatuta' => 'Ezeztatuta', 'denak' => 'Denak'];

    public function __construct(private readonly EskariaZerbitzua $zerbitzua) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $sailaId = $user->saila_id;

        $ikuspegia = $request->query('ikuspegia', $sailaId ? 'niri' : 'denak');
        $ikuspegia = array_key_exists($ikuspegia, self::IKUSPEGIAK) ? $ikuspegia : 'denak';
        $egoera = $request->query('egoera', 'irekiak');
        $egoera = array_key_exists($egoera, self::EGOERA_IRAGAZKIAK) ? $egoera : 'irekiak';
        $bista = $request->query('bista') === 'taula' ? 'taula' : 'zerrenda';
        $q = mb_substr(trim((string) $request->query('q', '')), 0, 100);

        $oinarria = Eskaria::query()
            ->when($ikuspegia === 'niri', fn (Builder $b) => $b->where('arduradun_saila_id', $sailaId))
            ->when($ikuspegia === 'nik', fn (Builder $b) => $b->where('eskatzaile_saila_id', $sailaId))
            ->when($q !== '', function (Builder $b) use ($q) {
                $zenbakia = ltrim($q, '#');
                $b->where(fn (Builder $w) => $w
                    ->where('izenburua', 'like', '%'.addcslashes($q, '%_\\').'%')
                    ->when(ctype_digit($zenbakia), fn (Builder $w) => $w->orWhere('id', (int) $zenbakia)));
            });

        // Egoera bakoitzeko kopuruak (iragazki-botoietarako).
        $kopuruak = (clone $oinarria)->toBase()->selectRaw('egoera, count(*) as n')->groupBy('egoera')->pluck('n', 'egoera');
        $kopuruakIragazkiz = collect(self::EGOERA_IRAGAZKIAK)->map(fn ($l, $k) => match ($k) {
            'denak' => $kopuruak->sum(),
            'irekiak' => collect(Egoera::irekiak())->sum(fn (Egoera $e) => $kopuruak[$e->value] ?? 0),
            default => $kopuruak[$k] ?? 0,
        });

        $eskariak = (clone $oinarria)
            ->when($bista === 'zerrenda', fn (Builder $b) => match ($egoera) {
                'denak' => $b,
                'irekiak' => $b->irekiak(),
                default => $b->where('egoera', $egoera),
            })
            ->when($bista === 'taula', fn (Builder $b) => $b->whereIn('egoera', ['zain', 'hasita', 'blokeatuta', 'amaituta']))
            ->with(['eskatzaileSaila', 'arduradunSaila', 'estazioa'])
            ->withCount([
                'jarduerak as oharrak_count' => fn (Builder $b) => $b->where('mota', 'oharra'),
                'eranskinak',
            ])
            ->orderByRaw("case when egoera in ('amaituta','ezeztatuta') then 1 else 0 end")
            ->orderByDesc('lehentasuna')
            ->orderBy('muga_data')
            ->paginate($bista === 'taula' ? 200 : 25)
            ->withQueryString();

        $estatistikak = $sailaId ? [
            ['Nire sailari irekiak', Eskaria::irekiak()->where('arduradun_saila_id', $sailaId)->count(), true],
            ['Zain, hasteko', Eskaria::where('arduradun_saila_id', $sailaId)->where('egoera', Egoera::Zain)->count(), false],
            ['Atzeratuta', Eskaria::atzeratuak()->where(fn ($w) => $w->where('arduradun_saila_id', $sailaId)->orWhere('eskatzaile_saila_id', $sailaId))->count(), false],
            ['Nire sailak bidaliak, irekiak', Eskaria::irekiak()->where('eskatzaile_saila_id', $sailaId)->count(), false],
        ] : [];

        return view('eskariak.index', compact('eskariak', 'ikuspegia', 'egoera', 'bista', 'q', 'kopuruakIragazkiz', 'estatistikak'));
    }

    public function create(Request $request): View
    {
        $this->authorize('create', Eskaria::class);

        return view('eskariak.form', $this->formDatuak($request, new Eskaria([
            'lehentasuna' => Lehentasuna::Normala,
            'hasiera_data' => today(),
            'muga_data' => today()->addWeek(),
        ])));
    }

    public function store(EskariaRequest $request): RedirectResponse
    {
        $eskaria = $this->zerbitzua->sortu(
            $request->user(),
            $request->eskariDatuak(),
            $request->file('eranskinak', []),
            $request->aurrekoak(),
        );

        return redirect()->route('eskariak.show', $eskaria)->with('mezua', "#{$eskaria->id} eskaria bidali da.");
    }

    public function show(Request $request, Eskaria $eskaria): View
    {
        $eskaria->load([
            'eskatzaileSaila', 'arduradunSaila', 'sortzailea', 'estazioa',
            'eranskinNagusiak', 'jarduerak.egilea.saila', 'jarduerak.eranskinak',
            'aurrekoak', 'ondorengoak',
        ]);

        return view('eskariak.show', [
            'eskaria' => $eskaria,
            'trantsizioak' => EskariaPolicy::trantsizioak($request->user(), $eskaria),
        ]);
    }

    public function edit(Request $request, Eskaria $eskaria): View
    {
        $this->authorize('update', $eskaria);

        return view('eskariak.form', $this->formDatuak($request, $eskaria->load('aurrekoak')));
    }

    public function update(EskariaRequest $request, Eskaria $eskaria): RedirectResponse
    {
        $this->zerbitzua->eguneratu($eskaria, $request->user(), $request->eskariDatuak(), $request->aurrekoak());

        return redirect()->route('eskariak.show', $eskaria)->with('mezua', 'Aldaketak gorde dira.');
    }

    /** @return array<string, mixed> */
    private function formDatuak(Request $request, Eskaria $eskaria): array
    {
        return [
            'eskaria' => $eskaria,
            'sailak' => Saila::where('id', '!=', $request->user()->saila_id)->orderBy('izena')->get(),
            'nireSaila' => $request->user()->saila,
            'estazioak' => Estazioa::where('aktibo', true)->ordenatuta()->get(),
            'irekiak' => Eskaria::irekiak()->whereKeyNot($eskaria->id)->orderByDesc('id')->limit(200)->get(['id', 'izenburua']),
        ];
    }
}
