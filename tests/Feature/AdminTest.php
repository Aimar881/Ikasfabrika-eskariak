<?php

namespace Tests\Feature;

use App\Enums\Rola;
use App\Models\Estazioa;
use App\Models\User;
use Database\Seeders\SailakSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_kideek_ezin_dute_administrazioa_ikusi(): void
    {
        $kidea = $this->kidea('MK');

        $this->actingAs($kidea)->get('/admin/erabiltzaileak')->assertForbidden();
        $this->actingAs($kidea)->get('/admin/estazioak')->assertForbidden();
        $this->actingAs($kidea)->post('/admin/erabiltzaileak', [])->assertForbidden();
    }

    public function test_administratzaileak_erabiltzailea_sortzen_du(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get('/admin/erabiltzaileak/berria')->assertOk()->assertSee('Erabiltzaile berria');

        $this->actingAs($admin)->post('/admin/erabiltzaileak', [
            'name' => 'Kide Berria', 'email' => 'kide@proba.test', 'saila_id' => $this->saila('DS')->id,
            'rola' => 'kidea', 'aktibo' => '1', 'password' => 'pasahitza123', 'password_confirmation' => 'pasahitza123',
        ])->assertRedirect('/admin/erabiltzaileak');

        $user = User::where('email', 'kide@proba.test')->sole();
        $this->assertSame(Rola::Kidea, $user->rola);
        $this->assertTrue(Hash::check('pasahitza123', $user->password));
    }

    public function test_kide_batek_saila_behar_du_eta_pasahitz_ahulak_baztertzen_dira(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post('/admin/erabiltzaileak', [
            'name' => 'X', 'email' => 'x@proba.test', 'rola' => 'kidea', 'password' => '123', 'password_confirmation' => '123',
        ])->assertSessionHasErrors(['saila_id', 'password']);
    }

    public function test_administratzaileak_ezin_du_bere_burua_desaktibatu(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->put(route('admin.erabiltzaileak.update', $admin), [
            'name' => $admin->name, 'email' => $admin->email, 'rola' => 'kidea', 'saila_id' => $this->saila('MK')->id, 'aktibo' => '0',
        ])->assertRedirect();

        $admin->refresh();
        $this->assertTrue($admin->aktibo);
        $this->assertTrue($admin->isAdmin());
    }

    public function test_estazioak_kudeatu(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post('/admin/estazioak', ['izena' => 'Proba-estazioa', 'ordena' => 3])->assertRedirect();
        $estazioa = Estazioa::sole();
        $this->assertSame(3, $estazioa->ordena);

        $this->actingAs($admin)->put(route('admin.estazioak.update', $estazioa), ['izena' => 'Berria', 'ordena' => 1, 'aktibo' => '0']);
        $this->assertFalse($estazioa->fresh()->aktibo);

        $this->actingAs($admin)->delete(route('admin.estazioak.destroy', $estazioa))->assertRedirect();
        $this->assertDatabaseCount('estazioak', 0);
    }

    public function test_erabiltzailea_sortzeko_komandoa(): void
    {
        $this->seed(SailakSeeder::class);

        $this->artisan('eskariak:erabiltzailea', ['--admin' => true, '--izena' => 'Admin', '--email' => 'admin@proba.test', '--no-interaction' => true])
            ->expectsQuestion('Pasahitza (gutxienez 10 karaktere, letrak eta zenbakiak)', 'pasahitza123')
            ->assertSuccessful();

        $this->assertTrue(User::where('email', 'admin@proba.test')->sole()->isAdmin());
    }
}
