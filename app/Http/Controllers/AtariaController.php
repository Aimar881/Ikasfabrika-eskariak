<?php

namespace App\Http\Controllers;

use App\Models\Eskaria;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AtariaController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();

        return view('ataria', [
            'irekiak' => Eskaria::irekiak()->count(),
            'nireSailari' => $user->saila_id
                ? Eskaria::irekiak()->where('arduradun_saila_id', $user->saila_id)->count()
                : null,
            'kpiUrl' => config('eskariak.kpi_url'),
        ]);
    }
}
