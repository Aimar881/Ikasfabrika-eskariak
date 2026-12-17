<?php

namespace Tests\Feature;

use App\Enums\Egoera;
use App\Models\Eskaria;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EgoeraTest extends TestCase
{
    use RefreshDatabase;

    private User $eskatzailea;

    private User $arduraduna;

    private Eskaria $eskaria;

    protected function setUp(): void
    {
        parent::setUp();
        $this->eskatzailea = $this->kidea('MK');
        $this->arduraduna = $this->kidea('RB');
        $this->eskaria = Eskaria::factory()->eskatzailea($this->eskatzailea)->arduraduna($this->saila('RB'))->create();
    }

    private function aldatu(User $nork, string $egoera, ?string $oharra = null)
    {
        return $this->actingAs($nork)->post(route('eskariak.egoera', $this->eskaria), array_filter(['egoera' => $egoera, 'oharra' => $oharra]));
    }

    public function test_arduradunak_lana_hasi_eta_amaitu_dezake(): void
    {
        $this->aldatu($this->arduraduna, 'hasita')->assertRedirect();
        $this->assertSame(Egoera::Hasita, $this->eskaria->fresh()->egoera);

        $this->aldatu($this->arduraduna, 'amaituta', 'Eginda.')->assertRedirect();
        $e = $this->eskaria->fresh();
        $this->assertSame(Egoera::Amaituta, $e->egoera);
        $this->assertSame(100, $e->aurrerapena);
        $this->assertNotNull($e->itxiera_data);
        $this->assertDatabaseHas('jarduerak', ['eskaria_id' => $e->id, 'egoera_berria' => 'amaituta', 'testua' => 'Eginda.']);
    }

    public function test_eskatzaileak_ezin_du_egoera_aldatu(): void
    {
        $this->aldatu($this->eskatzailea, 'hasita')->assertForbidden();
        $this->assertSame(Egoera::Zain, $this->eskaria->fresh()->egoera);
    }

    public function test_beste_sail_batek_ezin_du_egoera_aldatu(): void
    {
        $this->aldatu($this->kidea('IN'), 'hasita')->assertForbidden();
    }

    public function test_trantsizio_baliogabeak_debekatuta(): void
    {
        // Zain → Amaituta zuzenean ez.
        $this->aldatu($this->arduraduna, 'amaituta')->assertForbidden();
        // Balio ezezaguna: baliozkotze-errorea.
        $this->aldatu($this->arduraduna, 'asmatua')->assertSessionHasErrors('egoera');
    }

    public function test_blokeatzeko_oharra_derrigorrezkoa(): void
    {
        $this->aldatu($this->arduraduna, 'hasita');

        $this->aldatu($this->arduraduna, 'blokeatuta')
            ->assertSessionHasErrors(['oharra' => 'Idatzi zergatik dagoen blokeatuta.']);
        $this->assertSame(Egoera::Hasita, $this->eskaria->fresh()->egoera);

        $this->aldatu($this->arduraduna, 'blokeatuta', 'Piezaren zain.')->assertRedirect();
        $this->assertSame(Egoera::Blokeatuta, $this->eskaria->fresh()->egoera);

        $this->aldatu($this->arduraduna, 'hasita')->assertRedirect();
        $this->assertSame(Egoera::Hasita, $this->eskaria->fresh()->egoera);
    }

    public function test_eskatzaileak_ezeztatu_dezake_zain_badago_bakarrik(): void
    {
        $this->aldatu($this->arduraduna, 'ezeztatuta')->assertForbidden();

        $this->aldatu($this->eskatzailea, 'ezeztatuta')->assertRedirect();
        $this->assertSame(Egoera::Ezeztatuta, $this->eskaria->fresh()->egoera);

        // Ezeztatuta dagoenean ez dago trantsiziorik.
        $this->aldatu($this->arduraduna, 'hasita')->assertForbidden();
    }

    public function test_hasitako_eskaria_ezin_da_ezeztatu(): void
    {
        $this->aldatu($this->arduraduna, 'hasita');
        $this->aldatu($this->eskatzailea, 'ezeztatuta')->assertForbidden();
    }

    public function test_aurrerapenak_zain_dagoena_hasten_du(): void
    {
        $this->actingAs($this->arduraduna)->post(route('eskariak.aurrerapena', $this->eskaria), ['aurrerapena' => 40])->assertRedirect();

        $e = $this->eskaria->fresh();
        $this->assertSame(40, $e->aurrerapena);
        $this->assertSame(Egoera::Hasita, $e->egoera);
    }

    public function test_aurrerapena_arduradunak_bakarrik_eta_0_100_artean(): void
    {
        $this->actingAs($this->eskatzailea)->post(route('eskariak.aurrerapena', $this->eskaria), ['aurrerapena' => 40])->assertForbidden();
        $this->actingAs($this->arduraduna)->post(route('eskariak.aurrerapena', $this->eskaria), ['aurrerapena' => 140])->assertSessionHasErrors('aurrerapena');
    }

    public function test_fitxak_erabiltzailearen_ekintzak_bakarrik_erakusten_ditu(): void
    {
        $this->actingAs($this->arduraduna)->get(route('eskariak.show', $this->eskaria))
            ->assertSee('Hasi lana')->assertDontSee('Ezeztatu eskaria');

        $this->actingAs($this->eskatzailea)->get(route('eskariak.show', $this->eskaria))
            ->assertSee('Ezeztatu eskaria')->assertDontSee('Hasi lana');

        $this->actingAs($this->kidea('IN'))->get(route('eskariak.show', $this->eskaria))
            ->assertSee('sailak bakarrik alda dezake')->assertDontSee('Gehitu oharra');
    }
}
