<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Estazioa;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Estazioen zerrenda behin-behinekoa da (lerroaren plana oraindik ez dago itxita),
 * beraz administratzaileak kudeatzen du hemendik, kodean ezer asmatu gabe.
 */
class EstazioaController extends Controller
{
    public function index(): View
    {
        return view('admin.estazioak', [
            'estazioak' => Estazioa::withCount('eskariak')->ordenatuta()->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Estazioa::create($this->baliozkotu($request));

        return back()->with('mezua', 'Estazioa gehitu da.');
    }

    public function update(Request $request, Estazioa $estazioa): RedirectResponse
    {
        $estazioa->update($this->baliozkotu($request, $estazioa));

        return back()->with('mezua', 'Estazioa eguneratu da.');
    }

    public function destroy(Estazioa $estazioa): RedirectResponse
    {
        if ($estazioa->eskariak()->exists()) {
            return back()->withErrors(['estazioa' => 'Estazio honek eskariak ditu: desaktibatu ezabatu ordez.']);
        }
        $estazioa->delete();

        return back()->with('mezua', 'Estazioa ezabatu da.');
    }

    /** @return array<string, mixed> */
    private function baliozkotu(Request $request, ?Estazioa $estazioa = null): array
    {
        $datuak = $request->validate([
            'izena' => ['required', 'string', 'max:80', Rule::unique('estazioak', 'izena')->ignore($estazioa?->id)],
            'ordena' => ['nullable', 'integer', 'min:0', 'max:999'],
        ], [], ['izena' => 'izena', 'ordena' => 'ordena']);

        return [...$datuak, 'ordena' => (int) ($datuak['ordena'] ?? 0), 'aktibo' => $request->boolean('aktibo', true)];
    }
}
