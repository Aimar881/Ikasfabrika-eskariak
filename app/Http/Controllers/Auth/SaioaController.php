<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SaioaController extends Controller
{
    private const SAIAKERAK = 5;

    public function create(): View
    {
        return view('auth.saioa-hasi');
    }

    public function store(Request $request): RedirectResponse
    {
        $datuak = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ], [], ['email' => 'helbide elektronikoa', 'password' => 'pasahitza']);

        $giltza = Str::transliterate(Str::lower($datuak['email']).'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($giltza, self::SAIAKERAK)) {
            throw ValidationException::withMessages([
                'email' => __('auth.throttle', ['seconds' => RateLimiter::availableIn($giltza)]),
            ]);
        }

        // Erabiltzaile aktiboak bakarrik sar daitezke.
        if (! Auth::attempt([...$datuak, 'aktibo' => true], $request->boolean('gogoratu'))) {
            RateLimiter::hit($giltza, 60);

            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }

        RateLimiter::clear($giltza);
        $request->session()->regenerate();
        $request->user()->forceFill(['azken_saioa' => now()])->saveQuietly();

        return redirect()->intended(route('ataria'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('saioa.hasi');
    }
}
