<?php

namespace App\Http\Requests;

use App\Models\Salle;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SalleRequest extends FormRequest
{
    protected function getRedirectUrl()
    {
        $salle = $this->route('salle');
        return route('owner', $salle ? ['modifier' => $salle->id] : []);
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('tarif_15min'))) {
            $this->merge(['tarif_15min' => str_replace(',', '.', $this->input('tarif_15min'))]);
        }
    }

    public function authorize(): bool
    {
        return (bool) $this->user()?->is_owner;
    }

    public function rules(): array
    {
        $unique = Rule::unique('salles', 'nom');

        if ($this->route('salle') instanceof Salle) {
            $unique->ignore($this->route('salle'));
        }

        return [
            'nom' => [
                'required',
                'string',
                'max:100',
                $unique,
            ],

            'capacite' => 'required|integer|min:1|max:2147483647',

            'tarif_15min' => [
                'nullable',
                'numeric',
                'min:0',
                'max:99999999.99',
                'decimal:0,2',
            ],

            'active' => 'required|boolean',

            'description' => 'nullable|string|max:2000',

            'equipment' => 'nullable|array',

            'equipment.*' => [
                'string',
                'distinct',
                Rule::in(Salle::EQUIPEMENTS),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'nom.required' => 'Le nom de la salle est obligatoire.',

            'nom.unique' => 'Cette salle existe déjà.',

            'capacite.min' => 'La capacité doit être positive.',

            'tarif_15min.min' => 'Le tarif ne peut pas être négatif.',

            'active.required' => 'Indiquez la disponibilité.',
        ];
    }
}
