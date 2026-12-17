<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Rola;
use App\Http\Controllers\Controller;
use App\Http\Requests\ErabiltzaileaRequest;
use App\Models\Saila;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ErabiltzaileaController extends Controller
{
    public function index(): View
    {
        return view('admin.erabiltzaileak.index', [
            'erabiltzaileak' => User::with('saila')->orderBy('name')->paginate(50),
        ]);
    }

    public function create(): View
    {
        return view('admin.erabiltzaileak.form', $this->formDatuak(new User(['rola' => Rola::Kidea, 'aktibo' => true])));
    }

    public function store(ErabiltzaileaRequest $request): RedirectResponse
    {
        $datuak = $request->validated();
        $user = new User;
        $user->forceFill([
            ...$datuak,
            'aktibo' => $request->boolean('aktibo'),
            'email_verified_at' => now(),
        ])->save();

        return redirect()->route('admin.erabiltzaileak.index')->with('mezua', "{$user->name} erabiltzailea sortu da.");
    }

    public function edit(User $erabiltzailea): View
    {
        return view('admin.erabiltzaileak.form', $this->formDatuak($erabiltzailea));
    }

    public function update(ErabiltzaileaRequest $request, User $erabiltzailea): RedirectResponse
    {
        $datuak = $request->validated();
        if (blank($datuak['password'] ?? null)) {
            unset($datuak['password']);
        }
        $datuak['aktibo'] = $request->boolean('aktibo');

        // Administratzaileak ezin du bere burua desaktibatu edo administratzaile-rola kendu.
        if ($erabiltzailea->is($request->user())) {
            $datuak['aktibo'] = true;
            $datuak['rola'] = Rola::Administratzailea->value;
        }

        $erabiltzailea->forceFill($datuak)->save();

        return redirect()->route('admin.erabiltzaileak.index')->with('mezua', 'Aldaketak gorde dira.');
    }

    /** @return array<string, mixed> */
    private function formDatuak(User $user): array
    {
        return ['erabiltzailea' => $user, 'sailak' => Saila::orderBy('izena')->get()];
    }
}
