<?php

namespace App\Http\Controllers;

use App\Services\Gantt;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class PlangintzaController extends Controller
{
    public function __invoke(Request $request): View
    {
        $asteak = (int) $request->query('asteak', 6);
        $asteak = in_array($asteak, Gantt::ASTEAK, true) ? $asteak : 6;
        $taldea = $request->query('taldea') === 'estazioa' ? 'estazioa' : 'saila';

        $noiztik = null;
        if (is_string($request->query('noiztik')) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $request->query('noiztik'))) {
            $noiztik = rescue(fn () => Carbon::createFromFormat('!Y-m-d', $request->query('noiztik')), null, false) ?: null;
        }

        $gantt = new Gantt($asteak, $noiztik);

        return view('plangintza', [
            'gantt' => $gantt,
            'taldeak' => $gantt->taldeak($taldea),
            'taldea' => $taldea,
        ]);
    }
}
