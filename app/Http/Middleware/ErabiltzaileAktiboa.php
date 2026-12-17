<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Desaktibatutako erabiltzaileen saioa berehala ixten du. */
class ErabiltzaileAktiboa
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user() && ! $request->user()->aktibo) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('saioa.hasi')->withErrors(['email' => 'Zure kontua desaktibatuta dago.']);
        }

        return $next($request);
    }
}
