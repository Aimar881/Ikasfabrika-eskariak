<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ProfilaController extends Controller
{
    public function edit(): View
    {
        return view('profila');
    }

    public function pasahitza(Request $request): RedirectResponse
    {
        $datuak = $request->validate([
            'oraingo_pasahitza' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(10)->letters()->numbers()],
        ], [], ['oraingo_pasahitza' => 'oraingo pasahitza', 'password' => 'pasahitz berria']);

        $request->user()->update(['password' => $datuak['password']]);

        return back()->with('mezua', 'Pasahitza aldatu da.');
    }
}
