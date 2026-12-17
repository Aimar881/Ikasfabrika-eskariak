<?php

namespace App\Console\Commands;

use App\Enums\Rola;
use App\Models\Saila;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

use function Laravel\Prompts\password;
use function Laravel\Prompts\select;
use function Laravel\Prompts\text;

/**
 * Lehen administratzailea (edo beste edozein erabiltzaile) terminaletik sortzeko.
 * Ondoren, gainerako erabiltzaileak aplikazioko administrazio-ataletik sor daitezke.
 */
class SortuErabiltzailea extends Command
{
    protected $signature = 'eskariak:erabiltzailea
        {--admin : Administratzaile gisa sortu}
        {--izena= : Izen-abizenak}
        {--email= : Helbide elektronikoa}
        {--saila= : Sailaren kodea (MK, RB, DS, MN, IN)}';

    protected $description = 'Erabiltzaile berri bat sortu (lehen administratzailea sortzeko erabilgarria)';

    public function handle(): int
    {
        $admin = (bool) $this->option('admin');
        $izena = $this->option('izena') ?: text('Izen-abizenak', required: true);
        $email = mb_strtolower($this->option('email') ?: text('Helbide elektronikoa', required: true));

        $sailaId = null;
        if ($this->option('saila')) {
            $sailaId = Saila::where('kodea', strtoupper($this->option('saila')))->value('id');
        } elseif (! $admin || $this->input->isInteractive()) {
            $aukerak = Saila::orderBy('izena')->pluck('izena', 'id')->all();
            $aukerak = $admin ? ['' => '(Sailik gabe)'] + $aukerak : $aukerak;
            $sailaId = select('Saila', $aukerak) ?: null;
        }

        $pasahitza = password('Pasahitza (gutxienez 10 karaktere, letrak eta zenbakiak)', required: true);

        $v = Validator::make(
            ['izena' => $izena, 'email' => $email, 'saila_id' => $sailaId, 'password' => $pasahitza],
            [
                'izena' => ['required', 'max:120'],
                'email' => ['required', 'email', 'max:190', 'unique:users,email'],
                'saila_id' => [$admin ? 'nullable' : 'required', 'exists:sailak,id'],
                'password' => ['required', Password::min(10)->letters()->numbers()],
            ],
        );

        if ($v->fails()) {
            foreach ($v->errors()->all() as $errorea) {
                $this->error($errorea);
            }

            return self::FAILURE;
        }

        $user = new User;
        $user->forceFill([
            'name' => $izena, 'email' => $email, 'password' => $pasahitza, 'saila_id' => $sailaId,
            'rola' => $admin ? Rola::Administratzailea : Rola::Kidea, 'aktibo' => true, 'email_verified_at' => now(),
        ])->save();

        $this->info("Erabiltzailea sortu da: {$user->email} ({$user->rola->izena()}).");

        return self::SUCCESS;
    }
}
