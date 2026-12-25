<?php

namespace Tests\Feature;

use Tests\RoomlyTestCase;
use App\Models\User;

class IsOwnerTest extends RoomlyTestCase
{
    public function test_visiteur_redirige_vers_connexion(): void
    {
        $response = $this->get('/owner');

        $response->assertRedirect('/connexion');
    }

    public function test_client_acces_interdit(): void
    {
        $client = new User();

        $client->id = 1;
        $client->nom = 'Client Test';
        $client->is_owner = false;

        $response = $this->actingAs($client)
                         ->get('/owner');

        $response->assertForbidden();
    }

    public function test_proprietaire_acces_autorise(): void
    {
        $owner = new User();

        $owner->id = 2;
        $owner->nom = 'Admin Test';
        $owner->is_owner = true;

        $response = $this->actingAs($owner)
                         ->get('/owner');

        $response->assertOk();

        $response->assertViewIs('owner');

        $response->assertSee('Admin Test');
    }
}
