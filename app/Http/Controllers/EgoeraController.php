<?php

namespace App\Http\Controllers;

use App\Http\Requests\EgoeraRequest;
use App\Models\Eskaria;
use App\Services\EskariaZerbitzua;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class EgoeraController extends Controller
{
    public function __construct(private readonly EskariaZerbitzua $zerbitzua) {}

    public function egoera(EgoeraRequest $request, Eskaria $eskaria): RedirectResponse
    {
        $berria = $request->egoera();
        $this->zerbitzua->aldatuEgoera($eskaria, $request->user(), $berria, $request->validated('oharra'));

        return back()->with('mezua', "Egoera aldatu da: {$berria->izena()}.");
    }

    public function aurrerapena(Request $request, Eskaria $eskaria): RedirectResponse
    {
        $this->authorize('aldatuAurrerapena', $eskaria);
        $datuak = $request->validate(
            ['aurrerapena' => ['required', 'integer', 'min:0', 'max:100']],
            [], ['aurrerapena' => 'aurrerapena'],
        );

        $this->zerbitzua->aldatuAurrerapena($eskaria, $request->user(), (int) $datuak['aurrerapena']);

        return back()->with('mezua', "Aurrerapena: % {$datuak['aurrerapena']}.");
    }
}
