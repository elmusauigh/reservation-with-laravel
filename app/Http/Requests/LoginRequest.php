<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->email)) {

            $this->merge([
                'email' => mb_strtolower(trim($this->email)),
            ]);

        }
    }

    public function rules(): array
    {
        return [
            'email' => 'required|email|max:150',

            'mot_de_passe' => 'required|string',
        ];
    }

    public function messages(): array
    {
        return [
            'email.required' =>
                'Veuillez saisir votre adresse email.',

            'email.email' =>
                'Adresse email invalide.',

            'email.max' =>
                'Adresse email trop longue.',

            'mot_de_passe.required' =>
                'Veuillez saisir votre mot de passe.',
        ];
    }
}