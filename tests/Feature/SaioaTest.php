<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SaioaTest extends TestCase
{
    use RefreshDatabase;

    public function test_saioa_hasteko_orria_euskaraz_dago(): void
    {
        $this->get('/saioa-hasi')->assertOk()->assertSee('Saioa hasi')->assertSee('Helbide elektronikoa');
    }

    public function test_saiorik_gabe_saio_hasierara_bideratzen_da(): void
    {
        $this->get('/eskariak')->assertRedirect('/saioa-hasi');
        $this->get('/')->assertRedirect('/saioa-hasi');
    }

    public function test_kredentzial_zuzenekin_saioa_hasten_da(): void
    {
        $user = $this->kidea('MK');

        $this->post('/saioa-hasi', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('ataria'));

        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->azken_saioa);
    }

    public function test_pasahitz_okerrarekin_errorea_euskaraz(): void
    {
        $user = $this->kidea('MK');

        $this->from('/saioa-hasi')->post('/saioa-hasi', ['email' => $user->email, 'password' => 'okerra'])
            ->assertRedirect('/saioa-hasi')
            ->assertSessionHasErrors(['email' => 'Helbide elektronikoa edo pasahitza ez dira zuzenak.']);
        $this->assertGuest();
    }

    public function test_desaktibatutako_erabiltzaileak_ezin_du_saioa_hasi(): void
    {
        $user = User::factory()->desaktibatua()->create();

        $this->post('/saioa-hasi', ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_saioan_dagoen_erabiltzailea_desaktibatzean_saioa_ixten_da(): void
    {
        $user = $this->kidea('MK');
        $this->actingAs($user)->get('/eskariak')->assertOk();

        $user->update(['aktibo' => false]);

        $this->actingAs($user->fresh())->get('/eskariak')->assertRedirect('/saioa-hasi');
        $this->assertGuest();
    }

    public function test_saiakera_gehiegi_blokeatzen_dira(): void
    {
        $user = $this->kidea('MK');
        foreach (range(1, 5) as $_) {
            $this->post('/saioa-hasi', ['email' => $user->email, 'password' => 'okerra']);
        }

        $this->post('/saioa-hasi', ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_saioa_itxi(): void
    {
        $this->actingAs($this->kidea('MK'))->post('/saioa-itxi')->assertRedirect('/saioa-hasi');
        $this->assertGuest();
    }

    public function test_segurtasun_goiburuak(): void
    {
        $this->get('/saioa-hasi')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'same-origin')
            ->assertHeaderMissing('X-Powered-By-Laravel');

        $csp = $this->get('/saioa-hasi')->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("frame-ancestors 'none'", $csp);
        $this->assertStringContainsString("script-src 'self' 'nonce-", $csp);
    }
}
