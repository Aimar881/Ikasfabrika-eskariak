<?php

namespace App\Http\Requests;

use App\Enums\Lehentasuna;
use App\Models\Eskaria;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EskariaRequest extends FormRequest
{
    public function authorize(): bool
    {
        $eskaria = $this->route('eskaria');

        return $eskaria instanceof Eskaria
            ? $this->user()->can('update', $eskaria)
            : $this->user()->can('create', Eskaria::class);
    }

    public function rules(): array
    {
        $eskaria = $this->route('eskaria');
        $konfig = config('eskariak.eranskinak');

        return [
            'izenburua' => ['required', 'string', 'min:5', 'max:160'],
            'deskribapena' => ['required', 'string', 'min:10', 'max:10000'],
            'arduradun_saila_id' => [
                'required', 'integer',
                Rule::exists('sailak', 'id'),
                // Ezin zaio eskaririk bidali norberaren sailari.
                Rule::notIn([$this->user()->saila_id]),
            ],
            'estazioa_id' => ['nullable', 'integer', Rule::exists('estazioak', 'id')->where('aktibo', true)],
            'lehentasuna' => ['required', Rule::enum(Lehentasuna::class)],
            'hasiera_data' => ['required', 'date_format:Y-m-d'],
            'muga_data' => ['required', 'date_format:Y-m-d', 'after_or_equal:hasiera_data'],
            'aurrekoak' => ['nullable', 'array', 'max:5'],
            'aurrekoak.*' => [
                'integer', 'distinct',
                Rule::exists('eskariak', 'id'),
                ...($eskaria instanceof Eskaria ? [Rule::notIn([$eskaria->id])] : []),
            ],
            'eranskinak' => ['nullable', 'array', 'max:'.$konfig['max_kopurua']],
            'eranskinak.*' => ['file', 'max:'.$konfig['max_kb'], 'extensions:'.implode(',', $konfig['luzapenak'])],
        ];
    }

    public function attributes(): array
    {
        return [
            'izenburua' => 'izenburua',
            'deskribapena' => 'deskribapena',
            'arduradun_saila_id' => 'arduradun saila',
            'estazioa_id' => 'estazioa',
            'lehentasuna' => 'lehentasuna',
            'hasiera_data' => 'hasiera-data',
            'muga_data' => 'muga-data',
            'aurrekoak' => 'aurreko eskariak',
            'aurrekoak.*' => 'aurreko eskaria',
            'eranskinak' => 'eranskinak',
            'eranskinak.*' => 'eranskina',
        ];
    }

    public function messages(): array
    {
        return [
            'arduradun_saila_id.not_in' => 'Ezin diozu eskaririk bidali zure sailari.',
            'arduradun_saila_id.required' => 'Aukeratu zein sailek egin behar duen.',
            'muga_data.after_or_equal' => 'Muga-data ezin da hasiera-data baino lehenagokoa izan.',
        ];
    }

    /** @return array<string, mixed> */
    public function eskariDatuak(): array
    {
        return $this->safe()->only([
            'izenburua', 'deskribapena', 'arduradun_saila_id', 'estazioa_id',
            'lehentasuna', 'hasiera_data', 'muga_data',
        ]);
    }

    /** @return list<int> */
    public function aurrekoak(): array
    {
        return array_map('intval', $this->validated('aurrekoak') ?? []);
    }
}
