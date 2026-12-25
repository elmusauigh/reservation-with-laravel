<?php

namespace Tests\Feature;

use App\Models\Reservation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\RoomlyTestCase;

class ReservationTest extends RoomlyTestCase
{
    private User $client;

    protected function setUp(): void
    {
        parent::setUp();
        $this->salle();
        $this->client = $this->utilisateur();
    }

    public function test_creation_exige_connexion(): void
    {
        $this->post('/reservations')->assertRedirect('/connexion');
        $this->assertDatabaseCount('reservations', 0);
    }

    public function test_identite_et_statut_viennent_du_serveur(): void
    {
        $this->actingAs($this->client)->post('/reservations', $this->formulaire([
            'nom' => 'Autre', 'user_id' => 650, 'statut' => 'Confirmée', 'tarif_15min' => 0,
        ]))->assertSessionHasNoErrors()->assertStatus(303);
        $this->assertDatabaseHas('reservations', [
            'user_id' => $this->client->id, 'nom' => 'Client Test', 'statut' => 'En attente', 'tarif_15min' => null,
        ]);
        $this->assertDatabaseCount('justificatifs', 1);
    }

    public function test_un_identifiant_cache_ne_contourne_pas_le_justificatif(): void
    {
        $this->actingAs($this->client)->post('/reservations', $this->horaires(['edit' => 1]))
            ->assertSessionHasErrors(['fichier', 'id_carte']);
        $this->assertDatabaseCount('reservations', 0);
    }

    public function test_reservation_suivante_reutilise_la_carte_et_tous_les_blocs(): void
    {
        $fichier = $this->document(str_repeat('x', 300000).str_repeat('z', 300000));
        $original = $fichier->get();
        $this->actingAs($this->client)->post('/reservations', $this->formulaire(['fichier' => $fichier]))
            ->assertStatus(303);
        $this->get('/client')->assertOk()->assertSee('Remplacer mon justificatif')->assertDontSee('TEST-123');
        $this->post('/reservations', $this->horaires(['heure_debut' => '10:00', 'heure_fin' => '11:00']))
            ->assertSessionHasNoErrors()->assertStatus(303);
        $this->assertDatabaseHas('justificatifs', ['reservation_id' => 2, 'id_carte' => 'TEST-123']);
        $this->assertDatabaseCount('justificatifs_blocs', 4);
        $this->actingAs($this->utilisateur(true))->get('/owner/reservations/2/justificatif?apercu=1')
            ->assertOk()->assertContent($original);
    }

    public function test_impossible_de_reutiliser_la_piece_d_un_autre_compte(): void
    {
        $this->actingAs($this->client)->post('/reservations', $this->formulaire())->assertStatus(303);
        $autre = $this->utilisateur(false, 'autre@example.com');
        $this->actingAs($autre)->get('/client')->assertOk()->assertDontSee('Remplacer mon justificatif');
        $this->post('/reservations', $this->horaires([
            'user_id' => $this->client->id, 'reservation_id' => 1, 'heure_debut' => '10:00', 'heure_fin' => '11:00',
        ]))->assertSessionHasErrors(['id_carte', 'fichier']);
        $this->assertDatabaseCount('reservations', 1);
    }

    public function test_remplacement_partiel_refuse(): void
    {
        $this->actingAs($this->client)->post('/reservations', $this->formulaire())->assertStatus(303);
        $suite = $this->horaires(['heure_debut' => '10:00', 'heure_fin' => '11:00']);
        $this->post('/reservations', $suite + ['id_carte' => 'NOUVELLE'])->assertSessionHasErrors('fichier');
        $this->post('/reservations', $suite + ['fichier' => $this->document()])->assertSessionHasErrors('id_carte');
        $this->assertDatabaseCount('reservations', 1);
    }

    public function test_nouvelle_piece_reutilisee_sans_changer_la_premiere_reservation(): void
    {
        $this->actingAs($this->client)->post('/reservations', $this->formulaire())->assertStatus(303);
        $this->post('/reservations', $this->formulaire([
            'heure_debut' => '10:00', 'heure_fin' => '11:00', 'id_carte' => 'CARTE-2',
            'fichier' => $this->document('nouveau'),
        ]))->assertStatus(303);
        $this->post('/reservations', $this->horaires(['heure_debut' => '11:00', 'heure_fin' => '12:00']))
            ->assertSessionHasNoErrors()->assertStatus(303);
        $this->assertDatabaseHas('justificatifs', ['reservation_id' => 1, 'id_carte' => 'TEST-123']);
        $this->assertDatabaseHas('justificatifs', ['reservation_id' => 3, 'id_carte' => 'CARTE-2']);
        $this->assertStringEndsWith('nouveau', DB::table('justificatifs')->where('reservation_id', 3)->value('contenu'));
    }

    public function test_capacite_et_equipements_controles(): void
    {
        $this->actingAs($this->client)->post('/reservations', $this->formulaire(['participants' => 9]))
            ->assertSessionHasErrors('salle');
        $this->post('/reservations', $this->formulaire(['equipment' => ['Tableau blanc']]))
            ->assertSessionHasErrors('equipment');
        $this->assertDatabaseCount('reservations', 0);
    }

    public function test_quarts_d_heure_et_telephone(): void
    {
        $this->actingAs($this->client)->post('/reservations', $this->formulaire([
            'heure_debut' => '09:07', 'telephone' => 'incorrect',
        ]))->assertSessionHasErrors(['heure_debut', 'telephone']);
    }

    public function test_heure_passee_refusee_le_jour_meme(): void
    {
        $this->travelTo(now()->setTime(14, 0));
        $this->actingAs($this->client)->post('/reservations', $this->formulaire([
            'date_reservation' => now()->toDateString(),
        ]))->assertSessionHasErrors('heure_debut');
    }

    public function test_chevauchement_refuse_et_creneau_adjacent_accepte(): void
    {
        $this->demande($this->client);
        $this->actingAs($this->client)->post('/reservations', $this->formulaire([
            'heure_debut' => '09:45', 'heure_fin' => '11:00',
        ]))->assertSessionHasErrors('heure_debut');
        $this->post('/reservations', $this->formulaire([
            'heure_debut' => '10:00', 'heure_fin' => '11:00',
        ]))->assertStatus(303);
        $this->assertDatabaseCount('reservations', 2);
    }

    public function test_edition_conserve_le_document_et_remet_en_attente(): void
    {
        $r = $this->demande($this->client, ['statut' => 'Confirmée', 'tarif_15min' => '22.50']);
        DB::table('justificatifs')->insert([
            'reservation_id' => $r->id, 'id_carte' => 'TEST',
            'mime' => 'image/png', 'contenu' => $this->document()->get(),
        ]);
        $this->actingAs($this->client)->get('/client?edit='.$r->id)->assertOk()->assertSee('Quitter');
        $this->put('/reservations/'.$r->id, $this->horaires(['objet' => 'Modification', 'version' => $r->version()]))
            ->assertSessionHasNoErrors()->assertStatus(303);
        $this->assertDatabaseHas('reservations', [
            'id' => $r->id, 'statut' => 'En attente', 'tarif_15min' => null, 'objet' => 'Modification',
        ]);
        $this->assertDatabaseHas('justificatifs', ['id_carte' => 'TEST']);
    }

    public function test_autre_client_ne_peut_ni_modifier_ni_annuler(): void
    {
        $r = $this->demande($this->utilisateur(false, 'autre@example.com'));
        $this->actingAs($this->client)->get('/client?edit='.$r->id)->assertNotFound();
        $this->put('/reservations/'.$r->id, $this->horaires(['version' => $r->version()]))->assertNotFound();
        $this->delete('/reservations/'.$r->id)->assertNotFound();
    }

    public function test_annulation_libere_le_creneau_et_conserve_historique(): void
    {
        $r = $this->demande($this->client);
        $this->actingAs($this->client)->delete('/reservations/'.$r->id)->assertStatus(303);
        $this->assertSame('Annulée', $r->refresh()->statut);
        $this->post('/reservations', $this->formulaire())->assertStatus(303);
        $this->assertDatabaseCount('reservations', 2);
    }

    public function test_pas_de_modification_apres_le_debut(): void
    {
        $r = $this->demande($this->client, ['date_reservation' => now()->subDay()->toDateString()]);
        $this->actingAs($this->client)->delete('/reservations/'.$r->id)->assertSessionHasErrors('compte');
        $this->assertSame('En attente', $r->refresh()->statut);
    }

    public function test_remplacement_supprime_les_anciens_blocs(): void
    {
        $this->actingAs($this->client)->post('/reservations', $this->formulaire([
            'fichier' => $this->document(str_repeat('x', 300000)),
        ]))->assertStatus(303);
        $this->assertDatabaseCount('justificatifs_blocs', 1);
        $r = Reservation::firstOrFail();
        $this->put('/reservations/'.$r->id, $this->formulaire([
            'id_carte' => 'TEST-456', 'version' => $r->version(),
        ]))->assertStatus(303);
        $this->assertDatabaseCount('justificatifs_blocs', 0);
        $this->assertDatabaseHas('justificatifs', ['id_carte' => 'TEST-456']);
    }
}
