<?php

namespace App\Policies;

use App\Enums\Egoera;
use App\Models\Eskaria;
use App\Models\User;

/**
 * Baimen-arauak (maketan onartutakoak):
 *  - Saioa hasita duen edonork ikus ditzake eskari guztiak.
 *  - Sail bateko kideak eskariak sor ditzake beste sail batentzat.
 *  - Arduradun sailak bakarrik aldatzen ditu egoera eta aurrerapena.
 *  - Eskatzaile sailak eskaria ezezta dezake, oraindik "Zain" badago.
 *  - Eskatzaileak eta arduradunak idatz ditzakete oharrak eta erantsi fitxategiak.
 */
class EskariaPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Eskaria $eskaria): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->saila_id !== null;
    }

    /** Izenburua, deskribapena, datak… editatu: eskatzaileak, lana hasi aurretik. */
    public function update(User $user, Eskaria $eskaria): bool
    {
        return $eskaria->egoera === Egoera::Zain
            && $user->sailekoaDa($eskaria->eskatzaile_saila_id);
    }

    public function aldatuEgoera(User $user, Eskaria $eskaria, Egoera $berria): bool
    {
        if ($berria === Egoera::Ezeztatuta) {
            return $eskaria->egoera === Egoera::Zain
                && $user->sailekoaDa($eskaria->eskatzaile_saila_id);
        }

        return $user->sailekoaDa($eskaria->arduradun_saila_id)
            && in_array($berria, $eskaria->egoera->arduradunarenTrantsizioak(), true);
    }

    public function aldatuAurrerapena(User $user, Eskaria $eskaria): bool
    {
        return $eskaria->irekita()
            && $user->sailekoaDa($eskaria->arduradun_saila_id);
    }

    public function oharra(User $user, Eskaria $eskaria): bool
    {
        return $this->parteHartzaileaDa($user, $eskaria);
    }

    /** @return list<Egoera> Erabiltzaileak eskari honetan egin ditzakeen trantsizioak. */
    public static function trantsizioak(User $user, Eskaria $eskaria): array
    {
        $policy = new self;

        return array_values(array_filter(
            [...$eskaria->egoera->arduradunarenTrantsizioak(), Egoera::Ezeztatuta],
            fn (Egoera $e) => $policy->aldatuEgoera($user, $eskaria, $e),
        ));
    }

    private function parteHartzaileaDa(User $user, Eskaria $eskaria): bool
    {
        return $user->sailekoaDa($eskaria->eskatzaile_saila_id)
            || $user->sailekoaDa($eskaria->arduradun_saila_id);
    }
}
