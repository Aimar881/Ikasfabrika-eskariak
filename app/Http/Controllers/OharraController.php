<?php

namespace App\Http\Controllers;

use App\Http\Requests\OharraRequest;
use App\Models\Eskaria;
use App\Services\EskariaZerbitzua;
use Illuminate\Http\RedirectResponse;

class OharraController extends Controller
{
    public function __construct(private readonly EskariaZerbitzua $zerbitzua) {}

    public function store(OharraRequest $request, Eskaria $eskaria): RedirectResponse
    {
        $this->zerbitzua->gehituOharra(
            $eskaria,
            $request->user(),
            $request->validated('testua'),
            $request->file('eranskinak', []),
        );

        return redirect()->to(route('eskariak.show', $eskaria).'#jarduera')->with('mezua', 'Oharra gehitu da.');
    }
}
