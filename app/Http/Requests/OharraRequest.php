<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class OharraRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('oharra', $this->route('eskaria'));
    }

    public function rules(): array
    {
        $konfig = config('eskariak.eranskinak');

        return [
            // Testua edo fitxategia: bietako bat behintzat.
            'testua' => ['nullable', 'required_without:eranskinak', 'string', 'max:5000'],
            'eranskinak' => ['nullable', 'array', 'max:'.$konfig['max_kopurua']],
            'eranskinak.*' => ['file', 'max:'.$konfig['max_kb'], 'extensions:'.implode(',', $konfig['luzapenak'])],
        ];
    }

    public function attributes(): array
    {
        return ['testua' => 'oharra', 'eranskinak' => 'eranskinak', 'eranskinak.*' => 'eranskina'];
    }

    public function messages(): array
    {
        return ['testua.required_without' => 'Idatzi ohar bat edo erantsi fitxategi bat.'];
    }
}
