<?php

namespace Tests\Feature;

use App\Enums\Egoera;
use App\Enums\JardueraMota;
use App\Models\Eskaria;
use App\Models\Estazioa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EskariaTest extends TestCase
{
    use RefreshDatabase;

    private function datuak(array $gainidatzi = []): array
    {
        return [
            'izenburua' => 'Proba-eskaria testerako',
            'deskribapena' => 'Deskribapen nahiko luzea testerako.',
            'arduradun_saila_id' => $this->saila('RB')->id,
            'lehentasuna' => 3,
            'hasiera_data' => today()->toDateString(),
            'muga_data' => today()->addWeek()->toDateString(),
            ...$gainidatzi,
        ];
    }

    public function test_eskaria_sortu_eranskinekin(): void
    {
        Storage::fake('local');
        $user = $this->kidea('MK');
        $estazioa = Estazioa::create(['izena' => 'Proba-estazioa']);

        $this->actingAs($user)->post('/eskariak', $this->datuak([
            'estazioa_id' => $estazioa->id,
            'eranskinak' => [
                UploadedFile::fake()->image('argazkia.jpg'),
                UploadedFile::fake()->create('planoa.pdf', 200, 'application/pdf'),
            ],
        ]))->assertRedirect();

        $eskaria = Eskaria::sole();
        $this->assertSame(Egoera::Zain, $eskaria->egoera);
        $this->assertSame($this->saila('MK')->id, $eskaria->eskatzaile_saila_id);
        $this->assertSame($user->id, $eskaria->sortzailea_id);
        $this->assertSame($estazioa->id, $eskaria->estazioa_id);
        $this->assertCount(2, $eskaria->eranskinak);
        $this->assertSame(JardueraMota::Sortu, $eskaria->jarduerak->first()->mota);

        foreach ($eskaria->eranskinak as $f) {
            Storage::disk('local')->assertExists($f->bidea);
            // Diskoan izen ausazkoa; jatorrizkoa datu-basean bakarrik.
            $this->assertStringNotContainsString($f->jatorrizko_izena, $f->bidea);
        }
    }

    public function test_baliozkotze_erroreak_euskaraz(): void
    {
        $this->actingAs($this->kidea('MK'))
            ->post('/eskariak', $this->datuak(['izenburua' => '', 'muga_data' => today()->subDay()->toDateString()]))
            ->assertSessionHasErrors([
                'izenburua' => 'Izenburua derrigorrezkoa da.',
                'muga_data' => 'Muga-data ezin da hasiera-data baino lehenagokoa izan.',
            ]);
        $this->assertDatabaseCount('eskariak', 0);
    }

    public function test_ezin_zaio_norberaren_sailari_eskaririk_bidali(): void
    {
        $this->actingAs($this->kidea('MK'))
            ->post('/eskariak', $this->datuak(['arduradun_saila_id' => $this->saila('MK')->id]))
            ->assertSessionHasErrors(['arduradun_saila_id' => 'Ezin diozu eskaririk bidali zure sailari.']);
    }

    public function test_fitxategi_debekatuak_eta_handiegiak_baztertzen_dira(): void
    {
        Storage::fake('local');
        $user = $this->kidea('MK');

        $this->actingAs($user)->post('/eskariak', $this->datuak([
            'eranskinak' => [UploadedFile::fake()->create('script.php', 1, 'text/x-php')],
        ]))->assertSessionHasErrors('eranskinak.0');

        $this->actingAs($user)->post('/eskariak', $this->datuak([
            'eranskinak' => [UploadedFile::fake()->create('handia.pdf', 10241, 'application/pdf')],
        ]))->assertSessionHasErrors('eranskinak.0');

        $this->assertDatabaseCount('eskariak', 0);
        $this->assertEmpty(Storage::disk('local')->allFiles());
    }

    public function test_sailik_gabeko_erabiltzaileak_ezin_du_eskaririk_sortu(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get('/eskariak/berria')->assertForbidden();
        $this->actingAs($admin)->post('/eskariak', $this->datuak())->assertForbidden();
    }

    public function test_zerrenda_eta_iragazkiak(): void
    {
        $mk = $this->kidea('MK');
        $rb = $this->saila('RB');
        $niri = Eskaria::factory()->eskatzailea($this->kidea('DS'))->arduraduna($this->saila('MK'))->create(['izenburua' => 'Mekatronikarentzat']);
        $nik = Eskaria::factory()->eskatzailea($mk)->arduraduna($rb)->create(['izenburua' => 'Robotikarentzat']);
        $itxia = Eskaria::factory()->eskatzailea($mk)->arduraduna($rb)->egoeran(Egoera::Amaituta)->create(['izenburua' => 'Amaitutakoa']);

        $this->actingAs($mk)->get('/eskariak')->assertOk()
            ->assertSee($niri->izenburua)->assertDontSee($nik->izenburua);

        $this->actingAs($mk)->get('/eskariak?ikuspegia=nik')->assertOk()
            ->assertSee($nik->izenburua)->assertDontSee($itxia->izenburua);

        $this->actingAs($mk)->get('/eskariak?ikuspegia=nik&egoera=amaituta')
            ->assertSee($itxia->izenburua)->assertDontSee($nik->izenburua);

        $this->actingAs($mk)->get('/eskariak?ikuspegia=denak&q=Robotika')
            ->assertSee($nik->izenburua)->assertDontSee($niri->izenburua);

        $this->actingAs($mk)->get('/eskariak?ikuspegia=denak&q=%23'.$niri->id)
            ->assertSee($niri->izenburua);

        $this->actingAs($mk)->get('/eskariak?ikuspegia=denak&bista=taula')->assertOk()
            ->assertSee($niri->izenburua)->assertSee($itxia->izenburua);
    }

    public function test_fitxa_erakutsi(): void
    {
        $eskaria = Eskaria::factory()->create();

        $this->actingAs($this->kidea('IN'))->get(route('eskariak.show', $eskaria))
            ->assertOk()->assertSee($eskaria->izenburua)->assertSee('Oharrak eta jarduera');
    }

    public function test_eskatzaileak_editatu_dezake_zain_dagoen_bitartean(): void
    {
        $mk = $this->kidea('MK');
        $eskaria = Eskaria::factory()->eskatzailea($mk)->arduraduna($this->saila('RB'))->create();

        $this->actingAs($mk)->put(route('eskariak.update', $eskaria), $this->datuak(['izenburua' => 'Izenburu berria']))
            ->assertRedirect(route('eskariak.show', $eskaria));
        $this->assertSame('Izenburu berria', $eskaria->fresh()->izenburua);

        // Arduradunak ezin du editatu.
        $this->actingAs($this->kidea('RB'))->get(route('eskariak.edit', $eskaria))->assertForbidden();

        // Hasita dagoenean, eskatzaileak ere ez.
        $eskaria->forceFill(['egoera' => Egoera::Hasita])->save();
        $this->actingAs($mk)->put(route('eskariak.update', $eskaria), $this->datuak())->assertForbidden();
    }

    public function test_mendekotasunak_gordetzen_dira(): void
    {
        $mk = $this->kidea('MK');
        $aurrekoa = Eskaria::factory()->create();

        $this->actingAs($mk)->post('/eskariak', $this->datuak(['aurrekoak' => [$aurrekoa->id]]))->assertRedirect();

        $berria = Eskaria::latest('id')->first();
        $this->assertTrue($berria->aurrekoak->contains($aurrekoa));
    }
}
