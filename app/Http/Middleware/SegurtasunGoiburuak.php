<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/**
 * Segurtasun-goiburuak erantzun guztietan. CSPak script-ak nonce bidez bakarrik onartzen ditu;
 * kanpoko baliabiderik ez dago (letra-tipoak ere zerbitzaritik bertatik kargatzen dira).
 */
class SegurtasunGoiburuak
{
    public function handle(Request $request, Closure $next): Response
    {
        Vite::useCspNonce();

        $response = $next($request);

        $nonce = Vite::cspNonce();
        $dev = app()->environment('local') && Vite::isRunningHot();
        $viteDev = $dev ? ' '.rtrim((string) file_get_contents(public_path('hot'))) : '';
        $ws = $dev ? ' ws: wss:' : '';

        $headers = [
            'Content-Security-Policy' => implode('; ', [
                "default-src 'self'",
                "script-src 'self' 'nonce-{$nonce}'{$viteDev}",
                "style-src 'self' 'unsafe-inline'{$viteDev}",
                "img-src 'self' data:",
                "font-src 'self' data:{$viteDev}",
                "connect-src 'self'{$viteDev}{$ws}",
                "frame-ancestors 'none'",
                "base-uri 'self'",
                "form-action 'self'",
                "object-src 'none'",
            ]),
            'X-Frame-Options' => 'DENY',
            'X-Content-Type-Options' => 'nosniff',
            'Referrer-Policy' => 'same-origin',
            'Permissions-Policy' => 'camera=(), microphone=(), geolocation=()',
        ];

        if ($request->isSecure()) {
            $headers['Strict-Transport-Security'] = 'max-age=31536000';
        }

        foreach ($headers as $izena => $balioa) {
            if (! $response->headers->has($izena)) {
                $response->headers->set($izena, $balioa);
            }
        }

        return $response;
    }
}
