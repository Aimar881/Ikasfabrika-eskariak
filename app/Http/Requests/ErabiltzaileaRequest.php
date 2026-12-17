<?php

namespace App\Http\Requests;

use App\Enums\Rola;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class ErabiltzaileaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isAdmin();
    }

    public function rules(): array
    {
        $erabiltzailea = $this->route('erabiltzailea');
        $berria = ! $erabiltzailea instanceof User;

        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:190',
                Rule::unique('users', 'email')->ignore($erabiltzailea?->id)],
            'saila_id' => ['nullable', 'integer', Rule::exists('sailak', 'id'),
                Rule::requiredIf(fn () => $this->input('rola') === Rola::Kidea->value)],
            'rola' => ['required', Rule::enum(Rola::class)],
            'aktibo' => ['boolean'],
            'password' => [$berria ? 'required' : 'nullable', 'confirmed', Password::min(10)->letters()->numbers()],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'izena',
            'email' => 'helbide elektronikoa',
            'saila_id' => 'saila',
            'rola' => 'rola',
            'password' => 'pasahitza',
        ];
    }

    public function messages(): array
    {
        return ['saila_id.required' => 'Kide batek sail bat izan behar du.'];
    }
}
