<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use App\Models\Justificatif;
use App\Models\Salle;

class ReservationRequest extends FormRequest
{
    protected function getRedirectUrl()
    {
        $id = $this->route('reservation');
        return route('client', $id ? ['edit' => $id] : []).'#reservation';
    }

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $creation = !$this->route('reservation');
        $premierePiece = $creation && (!$this->user() || !Justificatif::duClient($this->user()->id)->exists());
        return [
            'version' => $creation ? 'nullable|string' : 'required|string|max:32',

            'id_carte' => [
                Rule::requiredIf(
                    $premierePiece
                    || $this->hasFile('fichier')
                ),
                'nullable',
                'string',
                'max:50',
            ],

            'fichier' => [
                Rule::requiredIf(
                    $premierePiece
                    || $this->filled('id_carte')
                ),
                'nullable',
                'file',
                'mimes:jpg,jpeg,png,pdf',
                'max:5120',
            ],

            'telephone' => ['nullable', 'string', 'max:25', function ($attribute, $value, $fail) {
                if (!is_string($value) || !preg_match('/^\+?[0-9]{7,15}$/D', str_replace([' ', '-', '.', '(', ')'], '', $value))) {
                    $fail('Veuillez saisir un numéro de téléphone valide.');
                }
            }],

            'objet' => 'required|string|max:255',

            'salle' => [
                'required',
                'string',
                Rule::exists('salles', 'nom')->where('active', 1),
            ],

            'participants' => 'required|integer|min:1',

            'date_reservation' => [
                'required',
                'date_format:Y-m-d',
                'after_or_equal:today',
            ],

            'heure_debut' => [
                'required',
                'date_format:H:i',
                'regex:/^\d{2}:(00|15|30|45)$/',
            ],

            'heure_fin' => [
                'required',
                'date_format:H:i',
                'after:heure_debut',
                'regex:/^\d{2}:(00|15|30|45)$/',
            ],

            'equipment' => 'nullable|array',

            'equipment.*' => [
                'string',
                'distinct',
                Rule::in(Salle::EQUIPEMENTS),
            ],

            'informations' => 'nullable|string|max:5000',
        ];
    }

    public function messages(): array
    {
        return [
            'id_carte.required' => 'Indiquez votre numéro de carte d’identité.',
            'participants.required' => 'Indiquez le nombre de participants.',
            'date_reservation.required' => 'Sélectionnez une date.',
            'heure_debut.required' => 'Sélectionnez une heure de début.',
            'heure_fin.required' => 'Sélectionnez une heure de fin.',
            'equipment.*.in' => 'Équipement non reconnu.',
            'objet.required' => 'Indiquez l’objet de la réunion.',

            'salle.required' => 'Choisissez une salle.',

            'salle.exists' => 'Cette salle est indisponible.',

            'participants.min' => 'Minimum un participant.',

            'date_reservation.after_or_equal' =>
                'La date ne peut pas être passée.',

            'heure_fin.after' =>
                'L’heure de fin doit être après le début.',

            'heure_debut.regex' =>
                'Choisissez une tranche de 15 minutes.',

            'heure_fin.regex' =>
                'Choisissez une tranche de 15 minutes.',

            'fichier.required' =>
                'Veuillez joindre votre justificatif.',

            'fichier.max' => 'Maximum 5 Mo.',

            'fichier.mimes' => 'Formats acceptés : JPG, PNG et PDF.',
        ];
    }
}
