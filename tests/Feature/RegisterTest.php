<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;

class RegisterTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'register_test',

            'database.connections.register_test' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
            ],
        ]);

        Schema::connection('register_test')->create(
            'users',
            function (Blueprint $table) {

                $table->id();

                $table->string('nom', 100);

                $table->string('email', 150)->unique();

                $table->string('mot_de_passe');

                $table->boolean('is_owner')->default(false);

                $table->timestamp('date_creation')
                    ->useCurrent();
            }
        );
    }

    private function donnees(): array
    {
        return [
            'nom' => 'Mohamed Amine',
            'email' => 'mohamed@example.com',
            'mot_de_passe' => 'Test123456',
            'confirmation' => 'Test123456',
        ];
    }

    public function test_page_inscription_accessible(): void
    {
        $this->get('/inscription')
            ->assertOk()
            ->assertViewIs('auth.inscription')
            ->assertSee('Créer mon compte');
    }

    public function test_inscription_valide(): void
    {
        $response = $this->post(
            '/inscription',
            $this->donnees()
        );

        $response->assertRedirect('/connexion');

        $response->assertSessionHas('success');

        $this->assertDatabaseHas('users', [
            'email' => 'mohamed@example.com',
            'nom' => 'Mohamed Amine',
        ]);

        $this->assertDatabaseCount('users', 1);
    }

    public function test_mot_de_passe_hache(): void
    {
        $this->post('/inscription', $this->donnees());

        $user = User::firstOrFail();

        $this->assertNotEquals(
            'Test123456',
            $user->mot_de_passe
        );

        $this->assertTrue(
            Hash::check(
                'Test123456',
                $user->mot_de_passe
            )
        );
    }

    public function test_email_deja_utilise(): void
    {
        $this->post('/inscription', $this->donnees());

        $response = $this->post(
            '/inscription',
            $this->donnees()
        );

        $response->assertSessionHasErrors('email');

        $this->assertDatabaseCount('users', 1);
    }

    public function test_mots_de_passe_differents(): void
    {
        $data = $this->donnees();

        $data['confirmation'] = 'Autre123456';

        $this->post('/inscription', $data)
            ->assertSessionHasErrors('confirmation');

        $this->assertDatabaseCount('users', 0);
    }

    public function test_mot_de_passe_trop_court(): void
    {
        $data = $this->donnees();

        $data['mot_de_passe'] = '123';

        $data['confirmation'] = '123';

        $this->post('/inscription', $data)
            ->assertSessionHasErrors('mot_de_passe');

        $this->assertDatabaseCount('users', 0);
    }

    public function test_champs_obligatoires(): void
    {
        $this->post('/inscription', [])
            ->assertSessionHasErrors([
                'nom',
                'email',
                'mot_de_passe',
                'confirmation',
            ]);

        $this->assertDatabaseCount('users', 0);
    }

    public function test_nouveau_compte_est_client(): void
    {
        $data = $this->donnees();

        $data['is_owner'] = 1;

        $this->post('/inscription', $data);

        $user = User::firstOrFail();

        $this->assertFalse($user->is_owner);
    }

    public function test_email_converti_en_minuscules(): void
    {
        $data = $this->donnees();

        $data['email'] = 'MOHAMED@EXAMPLE.COM';

        $this->post('/inscription', $data);

        $this->assertDatabaseHas('users', [
            'email' => 'mohamed@example.com',
        ]);
    }

    public function test_limitation_des_tentatives(): void
    {
        for ($i = 0; $i < 5; $i++) {

            $this->post('/inscription', []);

        }

        $this->post('/inscription', [])
            ->assertStatus(429);
    }
}