<?php

namespace App\Http\Controllers;

use App\Models\Eranskina;
use App\Services\EskariaZerbitzua;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Eranskinak kontroladore honen bidez bakarrik zerbitzatzen dira (saioa beharrezkoa).
 * Irudi seguruak (JPEG, PNG, GIF, WebP) lerroan erakus daitezke; beste guztiak deskarga gisa.
 */
class EranskinaController extends Controller
{
    public function deskargatu(Eranskina $eranskina): StreamedResponse
    {
        $this->authorize('view', $eranskina->eskaria);

        return Storage::disk(EskariaZerbitzua::DISKOA)->download(
            $eranskina->bidea,
            $eranskina->jatorrizko_izena,
            $this->goiburuak($eranskina),
        );
    }

    public function aurrebista(Eranskina $eranskina): StreamedResponse
    {
        $this->authorize('view', $eranskina->eskaria);
        abort_unless($eranskina->irudiaDa(), 404);

        return Storage::disk(EskariaZerbitzua::DISKOA)->response(
            $eranskina->bidea,
            $eranskina->jatorrizko_izena,
            $this->goiburuak($eranskina) + ['Cache-Control' => 'private, max-age=86400'],
        );
    }

    /** @return array<string, string> */
    private function goiburuak(Eranskina $eranskina): array
    {
        return [
            'Content-Type' => $eranskina->irudiaDa() ? $eranskina->mime : 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; img-src 'self'; style-src 'unsafe-inline'; sandbox",
        ];
    }
}
