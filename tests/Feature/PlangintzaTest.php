<?php

namespace Tests\Feature;

use App\Enums\Egoera;
use App\Models\Eskaria;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlangintzaTest extends TestCase
{
    use RefreshDatabase;

    public function test_gantt_diagrama_sailka_eta_estazioka(): void
    {
        $user = $this->kidea('MK');
        $ikusgai = Eskaria::factory()->eskatzailea($user)->arduraduna($this->saila('RB'))->create([
            'izenburua' => 'Gantt-eko eskaria', 'hasiera_data' => today(), 'muga_data' => today()->addDays(3),
        ]);
        $ezeztatua = Eskaria::factory()->eskatzailea($user)->arduraduna($this->saila('RB'))->egoeran(Egoera::Ezeztatuta)->create([
            'izenburua' => 'Ezeztatutako eskaria', 'hasiera_data' => today(), 'muga_data' => today()->addDays(3),
        ]);
        $urruna = Eskaria::factory()->eskatzailea($user)->arduraduna($this->saila('RB'))->create([
            'izenburua' => 'Urruneko eskaria', 'hasiera_data' => today()->addYear(), 'muga_data' => today()->addYear()->addDay(),
        ]);

        $this->actingAs($user)->get('/plangintza')->assertOk()
            ->assertSee($ikusgai->izenburua)->assertSee('Robotika')
            ->assertDontSee($ezeztatua->izenburua)->assertDontSee($urruna->izenburua);

        $this->actingAs($user)->get('/plangintza?taldea=estazioa&asteak=10')->assertOk()
            ->assertSee('Estaziorik gabe')->assertSee($ikusgai->izenburua);

        $this->actingAs($user)->get('/plangintza?asteak=99&noiztik=zabor')->assertOk();
    }
}
