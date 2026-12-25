<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\DB;
use Tests\RoomlyTestCase;

class InstallationTest extends RoomlyTestCase
{
    public function test_setup_refuse_une_execution_hors_environnement_local(): void
    {
        $this->artisan('roomly:setup')->assertFailed();
        $this->assertDatabaseCount('salles', 0);
    }

    public function test_setup_reutilise_une_base_configuree_et_preserve_les_donnees(): void
    {
        // Connexion indépendante de .env et de la base MySQL du développeur.
        $this->app['env'] = 'local';
        config(['app.key' => 'cle-fictive', 'database.default' => 'installation_test',
            'database.connections.installation_test' => ['driver' => 'sqlite', 'database' => ':memory:']]);

        $this->artisan('roomly:setup')->assertSuccessful();
        $this->assertDatabaseCount('salles', 4);
        DB::table('salles')->where('nom', 'Salle Atlas')->update(['nom' => 'Salle personnalisée']);
        $this->artisan('roomly:setup')->assertSuccessful();
        $this->assertDatabaseCount('salles', 4);
        $this->assertDatabaseHas('salles', ['nom' => 'Salle personnalisée']);
    }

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
