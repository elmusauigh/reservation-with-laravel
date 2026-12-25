<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Tests\RoomlyTestCase;

class InstallationTest extends RoomlyTestCase
{
    public function test_accueil_roomly_et_donnees_exemples_sans_doublons(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);
        $this->assertDatabaseCount('salles', 4);
        $this->assertDatabaseCount('users', 0);
        $this->get('/')->assertRedirect('/client');
        $this->get('/client')->assertOk()->assertSee('Salle Atlas');
    }

    public function test_activation_du_proprietaire_sans_mot_de_passe_par_defaut(): void
    {
        $this->artisan('roomly:owner absent@example.test')->assertFailed();
        $user = User::factory()->create();
        $this->assertFalse($user->is_owner);
        $this->artisan('roomly:owner', ['email' => $user->email])->assertSuccessful();
        $this->actingAs($user->refresh())->get('/owner')->assertOk();
    }
}
