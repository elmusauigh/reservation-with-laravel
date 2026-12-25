<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PhotoRequest extends FormRequest
{
    protected $redirectRoute = 'owner';

    public function authorize(): bool
    {
        return (bool) $this->user()?->is_owner;
    }

    public function rules(): array
    {
        return [
            'photo' => [
                'required',
                'image',
                'mimes:jpg,jpeg,png',
                'max:5120',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'photo.required' => 'Choisissez une photo.',

            'photo.image' => 'Le fichier doit être une image.',

            'photo.mimes' => 'Formats acceptés : JPG et PNG.',

            'photo.max' => 'La photo ne doit pas dépasser 5 Mo.',
        ];
    }
}
