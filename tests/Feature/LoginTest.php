<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\RoomlyTestCase;

class LoginTest extends RoomlyTestCase
{
    private function creerUtilisateur(bool $owner = false): User
    {
        $user = new User();
        $user->nom = $owner ? 'Admin Test' : 'Client Test';
        $user->email = $owner ? 'admin@example.com' : 'client@example.com';
        $user->mot_de_passe = 'Test123456';
        $user->is_owner = $owner;
        $user->save();

        return $user;
    }

    public function test_page_connexion_accessible(): void
    {
        $this->get('/connexion')
            ->assertOk()
            ->assertViewIs('auth.connexion')
            ->assertSee('action="'.route('login.store').'"', false)
            ->assertSee('name="_token"', false)
            ->assertSee('name="email"', false)
            ->assertSee('name="mot_de_passe"', false)
            ->assertSee('Se connecter');
    }

    public function test_connexion_client(): void
    {
        $user = $this->creerUtilisateur();

        $this->post('/connexion', [
            'email' => $user->email,
            'mot_de_passe' => 'Test123456',
        ])->assertRedirect('/client')->assertSessionHas('success');

        $this->assertAuthenticatedAs($user);
        $this->get('/connexion')->assertRedirect('/client');
    }

    public function test_connexion_proprietaire(): void
    {
        $user = $this->creerUtilisateur(true);

        $this->post('/connexion', [
            'email' => $user->email,
            'mot_de_passe' => 'Test123456',
        ])->assertRedirect('/owner');

        $this->assertAuthenticatedAs($user);
        $this->get('/inscription')->assertRedirect('/owner');
    }

    public function test_mot_de_passe_incorrect(): void
    {
        $user = $this->creerUtilisateur();

        $this->from('/connexion')->post('/connexion', [
            'email' => $user->email,
            'mot_de_passe' => 'Erreur123',
        ])->assertRedirect('/connexion')
            ->assertSessionHasErrors('email')
            ->assertSessionHas('_old_input.email', $user->email)
            ->assertSessionMissing('_old_input.mot_de_passe');

        $this->assertGuest();
    }

    public function test_email_inexistant(): void
    {
        $this->post('/connexion', [
            'email' => 'inconnu@example.com',
            'mot_de_passe' => 'Test123456',
        ])->assertSessionHasErrors([
            'email' => 'Adresse email ou mot de passe incorrect.',
        ]);

        $this->assertGuest();
    }

    public function test_champs_obligatoires(): void
    {
        $this->post('/connexion', [])
            ->assertSessionHasErrors(['email', 'mot_de_passe']);

        $this->assertGuest();
    }

    public function test_deconnexion(): void
    {
        $this->actingAs($this->creerUtilisateur(true))
            ->withSession(['ancienne_donnee' => 'test'])
            ->post('/deconnexion')
            ->assertRedirect('/client')
            ->assertSessionMissing('ancienne_donnee')
            ->assertSessionHas('success');

        $this->assertGuest();
        $this->get('/owner')->assertRedirect('/connexion');
    }

    public function test_visiteur_ne_peut_pas_se_deconnecter(): void
    {
        $this->post('/deconnexion')->assertRedirect('/connexion');
        $this->assertGuest();
    }

    public function test_limitation_tentatives_connexion(): void
    {
        $user = $this->creerUtilisateur();
        for ($i = 0; $i < 5; $i++) {
            $this->from('/connexion')->post('/connexion', [
                'email' => $user->email,
                'mot_de_passe' => 'Erreur123',
            ])->assertSessionHasErrors('email');
        }

        $identifiants = ['email' => $user->email, 'mot_de_passe' => 'Test123456'];
        $this->post('/connexion', $identifiants)->assertSessionHasErrors('email');
        $this->assertStringContainsString('Trop de tentatives', session('errors')->first('email'));
        $this->assertGuest();

        // Simuler l'expiration du délai sans attendre quinze minutes.
        $this->travel(16)->minutes();
        $this->post('/connexion', $identifiants)->assertRedirect('/client');
        $this->assertAuthenticatedAs($user);
    }

    public function test_connexion_email_majuscules(): void
    {
        $user = $this->creerUtilisateur();

        $this->post('/connexion', [
            'email' => 'CLIENT@EXAMPLE.COM',
            'mot_de_passe' => 'Test123456',
        ])->assertRedirect('/client');

        $this->assertAuthenticatedAs($user);
    }

    public function test_client_ne_peut_pas_acceder_owner(): void
    {
        $this->actingAs($this->creerUtilisateur())
            ->get('/owner')
            ->assertForbidden();
    }

    public function test_proprietaire_accede_administration(): void
    {
        $this->actingAs($this->creerUtilisateur(true))
            ->get('/owner')
            ->assertOk()
            ->assertSee('Admin Test')
            ->assertSee('action="'.route('logout').'"', false)
            ->assertSee('Déconnexion');
    }
}
