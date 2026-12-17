<?php

namespace Tests\Feature;

use App\Models\Eranskina;
use App\Models\Eskaria;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class OharraEtaEranskinaTest extends TestCase
{
    use RefreshDatabase;

    private Eskaria $eskaria;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->eskaria = Eskaria::factory()->eskatzailea($this->kidea('MK'))->arduraduna($this->saila('RB'))->create();
    }

    public function test_parte_hartzaileek_oharrak_gehi_ditzakete_fitxategiekin(): void
    {
        $this->actingAs($this->kidea('RB'))->post(route('eskariak.oharrak', $this->eskaria), [
            'testua' => 'Lehen zirriborroa prest.',
            'eranskinak' => [UploadedFile::fake()->image('zirriborroa.png')],
        ])->assertRedirect();

        $oharra = $this->eskaria->jarduerak()->where('mota', 'oharra')->sole();
        $this->assertSame('Lehen zirriborroa prest.', $oharra->testua);
        $this->assertCount(1, $oharra->eranskinak);

        $this->actingAs($this->kidea('MK'))->get(route('eskariak.show', $this->eskaria))
            ->assertSee('Lehen zirriborroa prest.')->assertSee('zirriborroa.png');
    }

    public function test_hirugarren_sail_batek_ezin_du_oharrik_idatzi(): void
    {
        $this->actingAs($this->kidea('DS'))->post(route('eskariak.oharrak', $this->eskaria), ['testua' => 'Kaixo'])->assertForbidden();
        $this->assertDatabaseMissing('jarduerak', ['mota' => 'oharra']);
    }

    public function test_ohar_hutsa_ez_da_onartzen(): void
    {
        $this->actingAs($this->kidea('MK'))->post(route('eskariak.oharrak', $this->eskaria), ['testua' => ''])
            ->assertSessionHasErrors(['testua' => 'Idatzi ohar bat edo erantsi fitxategi bat.']);
    }

    public function test_oharraren_html_ihes_egiten_da(): void
    {
        $this->actingAs($this->kidea('MK'))->post(route('eskariak.oharrak', $this->eskaria), ['testua' => '<script>alert(1)</script>']);

        $this->actingAs($this->kidea('MK'))->get(route('eskariak.show', $this->eskaria))
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
    }

    private function eranskina(UploadedFile $f): Eranskina
    {
        $this->actingAs($this->kidea('MK'))->post(route('eskariak.oharrak', $this->eskaria), ['eranskinak' => [$f]]);

        return Eranskina::latest('id')->firstOrFail();
    }

    public function test_deskarga_saioa_behar_du_eta_goiburu_seguruak_ditu(): void
    {
        $f = $this->eranskina(UploadedFile::fake()->create('planoa.pdf', 50, 'application/pdf'));

        auth()->logout();
        $this->get(route('eranskinak.deskargatu', $f))->assertRedirect('/saioa-hasi');

        $erantzuna = $this->actingAs($this->kidea('DS'))->get(route('eranskinak.deskargatu', $f))->assertOk();
        $this->assertStringContainsString('attachment', $erantzuna->headers->get('Content-Disposition'));
        $this->assertStringContainsString('planoa.pdf', $erantzuna->headers->get('Content-Disposition'));
        $erantzuna->assertHeader('X-Content-Type-Options', 'nosniff');
        $erantzuna->assertHeader('Content-Type', 'application/octet-stream');
    }

    public function test_irudiak_bakarrik_dute_aurrebista(): void
    {
        $irudia = $this->eranskina(UploadedFile::fake()->image('argazkia.png'));
        $this->actingAs($this->kidea('MK'))->get(route('eranskinak.aurrebista', $irudia))
            ->assertOk()->assertHeader('Content-Type', 'image/png');

        $pdf = $this->eranskina(UploadedFile::fake()->create('dok.pdf', 10, 'application/pdf'));
        $this->actingAs($this->kidea('MK'))->get(route('eranskinak.aurrebista', $pdf))->assertNotFound();
    }

    public function test_svg_fitxategiak_ez_dira_onartzen(): void
    {
        // SVGek script-ak izan ditzakete (XSS): ez daude luzapen onartuen artean.
        $this->actingAs($this->kidea('MK'))->post(route('eskariak.oharrak', $this->eskaria), [
            'eranskinak' => [UploadedFile::fake()->createWithContent('marrazkia.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>')],
        ])->assertSessionHasErrors('eranskinak.0');

        $this->assertDatabaseCount('eranskinak', 0);
    }
}
