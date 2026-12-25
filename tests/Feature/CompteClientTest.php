<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CompteClientTest extends TestCase
{
    private User $client;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'compte_test',
            'database.connections.compte_test' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
            ],
        ]);

        (require database_path('migrations/2026_12_25_160000_create_notifications_table.php'))->up();

        Schema::connection('compte_test')->create('salles', function (Blueprint $table) {
            $table->id();
            $table->string('nom')->unique();
            $table->boolean('active')->default(true);
            $table->integer('capacite')->default(8);
            $table->decimal('tarif_15min', 10, 2)->nullable();
            $table->string('description')->default('');
            $table->string('equipements')->default('');
        });

        Schema::connection('compte_test')->create('photos_salles', function (Blueprint $table) {
            $table->integer('salle_id')->primary();
        });

        Schema::connection('compte_test')->create('reservations', function (Blueprint $table) {
            $table->id();
            $table->integer('user_id');
            $table->string('salle');
            $table->string('objet');
            $table->string('statut');
            $table->date('date_reservation');
            $table->time('heure_debut');
            $table->time('heure_fin');
            $table->integer('participants');
            $table->decimal('tarif_15min', 10, 2)->nullable();
            $table->string('motif_refus')->nullable();
        });

        Schema::connection('compte_test')->create('justificatifs', function (Blueprint $table) {
            $table->integer('reservation_id')->primary();
            $table->string('id_carte');
            $table->string('mime');
            $table->binary('contenu');
        });

        DB::connection('compte_test')->table('salles')->insert([
            'nom' => 'Salle Atlas',
            'tarif_15min' => '34.99',
        ]);

        $this->client = new User();
        $this->client->id = 10;
        $this->client->nom = 'Amine Test';
        $this->client->email = 'amine@example.com';
        $this->client->is_owner = false;
    }

    private function reserver(array $champs = []): int
    {
        return DB::connection('compte_test')->table('reservations')->insertGetId($champs + [
            'user_id' => $this->client->id,
            'salle' => 'Salle Atlas',
            'objet' => 'Atelier Roomly',
            'statut' => 'En attente',
            'date_reservation' => '2027-03-09',
            'heure_debut' => '09:15:00',
            'heure_fin' => '10:45:00',
            'participants' => 4,
        ]);
    }

    public function test_le_visiteur_ne_voit_que_le_catalogue(): void
    {
        $this->reserver();
        $this->get('/client')->assertOk()
            ->assertSee('Salle Atlas')
            ->assertDontSee('Mon compte')
            ->assertDontSee($this->client->email)
            ->assertDontSee('Atelier Roomly');
    }

    public function test_compte_sans_reservation(): void
    {
        $this->actingAs($this->client)->get('/client')->assertOk()
            ->assertSee('Mon compte')
            ->assertSee($this->client->nom)
            ->assertSee($this->client->email)
            ->assertSee('Vous n’avez pas encore de réservation.')
            ->assertSee('Découvrir les salles');
    }

    public function test_historique_limite_au_client_connecte(): void
    {
        $this->reserver();
        $autre = $this->reserver([
            'user_id' => 20, 'objet' => 'Réunion confidentielle', 'statut' => 'Confirmée',
        ]);

        $reponse = $this->actingAs($this->client)->get('/client?user_id=20');
        $reponse->assertOk()
            ->assertSee('Atelier Roomly')
            ->assertDontSee('Réunion confidentielle')
            ->assertDontSee(route('reservation.pdf', $autre))
            ->assertViewHas('reservations', fn ($liste) => $liste->total() === 1);

        $this->assertTrue($reponse->headers->hasCacheControlDirective('no-store'));
    }

    public function test_demande_en_attente_au_tarif_actuel(): void
    {
        $id = $this->reserver();
        $this->actingAs($this->client)->get('/client')->assertOk()
            ->assertSee('09/03/2027')
            ->assertSee('09:15 – 10:45')
            ->assertSee('En attente')
            ->assertSee('Total estimé')
            ->assertSee('209,94 MAD')
            ->assertDontSee(route('reservation.pdf', $id));
    }

    public function test_facture_au_tarif_enregistre_meme_si_la_salle_est_desactivee(): void
    {
        $id = $this->reserver(['statut' => 'Confirmée', 'tarif_15min' => '25.00']);
        DB::connection('compte_test')->table('salles')->update(['active' => false]);

        $this->actingAs($this->client)->get('/client')->assertOk()
            ->assertSee('Confirmée')
            ->assertSee('150,00 MAD')
            ->assertDontSee('209,94 MAD')
            ->assertSee('Facture PDF')
            ->assertSee('js/telechargement.js')
            ->assertSee(route('reservation.document', $id))
            ->assertSee(route('reservation.pdf', $id));
    }

    public function test_confirmation_sans_tarif(): void
    {
        $id = $this->reserver(['statut' => 'Confirmée']);
        $this->actingAs($this->client)->get('/client')->assertOk()
            ->assertSee('Tarif non défini')
            ->assertSee('Confirmation PDF')
            ->assertSee(route('reservation.pdf', $id))
            ->assertDontSee('Facture PDF');
    }

    public function test_tarif_zero_distinct_du_tarif_absent(): void
    {
        $this->reserver(['statut' => 'Confirmée', 'tarif_15min' => '0.00']);
        $this->actingAs($this->client)->get('/client')->assertOk()
            ->assertSee('0,00 MAD')
            ->assertSee('Facture PDF')
            ->assertDontSee('Tarif non défini');
    }

    public function test_motif_du_refus_affiche_comme_texte_sans_pdf(): void
    {
        $motif = 'Salle <indisponible>';
        $id = $this->reserver(['statut' => 'Refusée', 'motif_refus' => $motif]);
        $this->actingAs($this->client)->get('/client')->assertOk()
            ->assertSee('Refusée')
            ->assertSee($motif)
            ->assertDontSee($motif, false)
            ->assertDontSee(route('reservation.pdf', $id));
    }

    public function test_annulation_sans_total_ni_facture(): void
    {
        $id = $this->reserver(['statut' => 'Annulée', 'tarif_15min' => '25.00']);
        $this->actingAs($this->client)->get('/client')->assertOk()
            ->assertSee('Annulée')
            ->assertDontSee('150,00 MAD')
            ->assertDontSee(route('reservation.pdf', $id));
    }

    public function test_historique_pagine_par_ordre_de_creation_decroissant(): void
    {
        for ($i = 1; $i <= 7; $i++) {
            $this->reserver(['objet' => "Demande numéro $i"]);
        }

        $this->actingAs($this->client)->get('/client')->assertOk()
            ->assertSeeInOrder(['Demande numéro 7', 'Demande numéro 2'])
            ->assertDontSee('Demande numéro 1')
            ->assertSee('historique=2#compte');

        $this->get('/client?historique=2')->assertOk()
            ->assertSee('Demande numéro 1')
            ->assertDontSee('Demande numéro 2')
            ->assertSee('historique=1#compte');
    }
}
