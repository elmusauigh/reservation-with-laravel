<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Requests\ReservationRequest;
use App\Http\Requests\SalleRequest;
use App\Http\Requests\PhotoRequest;

class FormRequestTest extends TestCase
{
    public function test_connexion_valide(): void
    {
        $data = [
            'email' => 'client@example.com',
            'mot_de_passe' => 'Test123456',
        ];

        $validator = Validator::make(
            $data,
            (new LoginRequest())->rules()
        );

        $this->assertTrue($validator->passes());
    }

    public function test_connexion_email_invalide(): void
    {
        $data = [
            'email' => 'email-invalide',
            'mot_de_passe' => 'Test123456',
        ];

        $validator = Validator::make(
            $data,
            (new LoginRequest())->rules()
        );

        $this->assertTrue($validator->errors()->has('email'));
    }

    public function test_inscription_mot_de_passe_invalide(): void
    {
        $data = [
            'nom' => 'Mohamed',
            'mot_de_passe' => '123',
            'confirmation' => '456',
        ];

        $validator = Validator::make(
            $data,
            (new RegisterRequest())->rules()
        );

        $this->assertTrue(
            $validator->errors()->has('mot_de_passe')
        );

        $this->assertTrue(
            $validator->errors()->has('confirmation')
        );
    }

    public function test_reservation_invalide(): void
    {
        $data = [
            'participants' => -5,
            'date_reservation' => '2020-01-01',
            'heure_debut' => '14:00',
            'heure_fin' => '12:00',
        ];

        $validator = Validator::make(
            $data,
            (new ReservationRequest())->rules()
        );

        $this->assertTrue(
            $validator->errors()->has('participants')
        );

        $this->assertTrue(
            $validator->errors()->has('date_reservation')
        );

        $this->assertTrue(
            $validator->errors()->has('heure_fin')
        );
    }

    public function test_salle_invalide(): void
    {
        $data = [
            'capacite' => -10,
            'tarif_15min' => -25,
        ];

        $validator = Validator::make(
            $data,
            (new SalleRequest())->rules()
        );

        $this->assertTrue(
            $validator->errors()->has('capacite')
        );

        $this->assertTrue(
            $validator->errors()->has('tarif_15min')
        );
    }

    public function test_photo_obligatoire(): void
    {
        $validator = Validator::make(
            [],
            (new PhotoRequest())->rules()
        );

        $this->assertTrue(
            $validator->errors()->has('photo')
        );
    }

    public function test_client_ne_peut_pas_ajouter_salle(): void
    {
        $client = new User();
        $client->is_owner = false;

        $request = new SalleRequest();

        $request->setUserResolver(fn () => $client);

        $this->assertFalse($request->authorize());
    }

    public function test_proprietaire_peut_ajouter_salle(): void
    {
        $owner = new User();
        $owner->is_owner = true;

        $request = new SalleRequest();

        $request->setUserResolver(fn () => $owner);

        $this->assertTrue($request->authorize());
    }
}