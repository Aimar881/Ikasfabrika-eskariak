<?php

namespace App\Http\Requests;

use App\Enums\Egoera;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EgoeraRequest extends FormRequest
{
    public function authorize(): bool
    {
        $berria = Egoera::tryFrom((string) $this->input('egoera'));

        // Balio baliogabea: baliozkotzeak erantzungo du (422), ez baimenak.
        return $berria === null
            || $this->user()->can('aldatuEgoera', [$this->route('eskaria'), $berria]);
    }

    public function rules(): array
    {
        return [
            'egoera' => ['required', Rule::enum(Egoera::class)],
            'oharra' => [
                Rule::requiredIf(fn () => Egoera::tryFrom((string) $this->input('egoera'))?->oharraBehar() ?? false),
                'nullable', 'string', 'max:5000',
            ],
        ];
    }

    public function messages(): array
    {
        return ['oharra.required' => 'Idatzi zergatik dagoen blokeatuta.'];
    }

    public function egoera(): Egoera
    {
        return Egoera::from($this->validated('egoera'));
    }
}
