<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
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
            'nom' => 'required|string|max:100',

            'email' => 'required|email|max:150|unique:users,email',

            'mot_de_passe' => [
                'required',
                'string',
                'min:8',
                'max:72',

                function ($attribute, $value, $fail) {

                    if (is_string($value) && strlen($value) > 72) {
                        $fail('Le mot de passe dépasse 72 octets.');
                    }

                },
            ],

            'confirmation' => 'required|string|same:mot_de_passe',
        ];
    }

    public function messages(): array
    {
        return [
            'nom.required' => 'Le nom est obligatoire.',

            'nom.max' => 'Le nom ne doit pas dépasser 100 caractères.',

            'email.required' => 'L’adresse email est obligatoire.',

            'email.email' => 'Adresse email invalide.',

            'email.unique' => 'Cette adresse email existe déjà.',

            'email.max' => 'Email trop long.',

            'mot_de_passe.required' => 'Le mot de passe est obligatoire.',

            'mot_de_passe.min' => 'Minimum 8 caractères.',

            'mot_de_passe.max' => 'Maximum 72 caractères.',

            'confirmation.required' => 'Confirmez votre mot de passe.',

            'confirmation.same' => 'Les mots de passe ne correspondent pas.',
        ];
    }
}