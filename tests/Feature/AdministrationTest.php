<?php

namespace Tests\Feature;

use App\Models\Salle;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\RoomlyTestCase;

class AdministrationTest extends RoomlyTestCase
{
    private User $admin;
    private User $client;
    private Salle $atlas;

    protected function setUp(): void
    {
        parent::setUp();
        $this->client = $this->utilisateur();
        $this->admin = $this->utilisateur(true);
        $this->atlas = $this->salle();
        $this->actingAs($this->admin);
    }

    private function piece(array $options = []): array
    {
        return $options + ['nom' => 'Horizon', 'capacite' => 14, 'active' => 1,
            'tarif_15min' => '27.00', 'equipment' => ['Wi-Fi', 'Écran']];
    }

    public function test_creation_et_unicite_salle(): void
    {
        $this->post('/owner/salles', $this->piece())->assertSessionHasNoErrors()->assertRedirect();
        $this->assertDatabaseHas('salles', ['nom' => 'Horizon', 'equipements' => 'Wi-Fi · Écran']);
        $this->post('/owner/salles', $this->piece())->assertSessionHasErrors('nom');
    }

    public function test_client_sans_droit_administratif(): void
    {
        $this->actingAs($this->client)->post('/owner/salles', $this->piece())->assertForbidden();
        $this->patch('/owner/salles/1/active', ['active' => 0])->assertForbidden();
        $this->patch('/owner/reservations/1', ['action' => 'approve'])->assertForbidden();
        $this->post('/owner/salles/1/photo', ['photo' => $this->document()])->assertForbidden();
    }

    public function test_renommage_preserve_la_facture_initiale(): void
    {
        $r = $this->demande($this->client, ['statut' => 'Confirmée', 'salle_facturee' => 'Atlas', 'tarif_15min' => '25.00']);
        $this->put('/owner/salles/1', $this->piece())->assertSessionHasNoErrors();
        $this->assertSame('Horizon', $r->refresh()->salle);
        $this->assertSame('Atlas', $r->salle_facturee);
        $this->assertSame('25.00', $r->tarif_15min);
    }

    public function test_premier_tarif_facture_les_confirmations_sans_tarif(): void
    {
        $this->atlas->update(['tarif_15min' => null]);
        $r = $this->demande($this->client, ['statut' => 'Confirmée']);
        $this->put('/owner/salles/1', $this->piece(['nom' => 'Atlas']))->assertSessionHasNoErrors();
        $this->assertSame('27.00', $r->refresh()->tarif_15min);
        $this->assertNotNull($r->date_facture);
    }

    public function test_desactivation_sans_perte_de_reservations(): void
    {
        $demande = $this->demande($this->client);
        $alerte = $this->patch('/owner/salles/1/active', ['active' => 0])
            ->assertOk()->assertViewIs('admin.desactivation')->assertSee('Atlas')
            ->assertSee('1 demande en attente')->assertSee('Désactiver quand même')
            ->assertSee('Annuler')->assertSee(route('owner').'#salles');
        $this->assertTrue($this->atlas->refresh()->active);
        $this->patch('/owner/salles/1/active', [
            'active' => 0, 'confirmation' => $alerte->viewData('confirmation'),
        ])->assertRedirect();
        $this->assertFalse($this->atlas->refresh()->active);
        $this->assertSame('En attente', $demande->refresh()->statut);
        $this->assertDatabaseCount('reservations', 1);
        $this->actingAs($this->client)->post('/reservations', $this->formulaire())->assertSessionHasErrors('salle');
        $this->actingAs($this->admin)->patch('/owner/salles/1/active', ['active' => 1])->assertRedirect();
        $this->assertTrue($this->atlas->refresh()->active);
    }

    public function test_desactivation_compte_seulement_les_creneaux_futurs_de_la_salle(): void
    {
        $this->travelTo(now()->setTime(12, 0));
        $jour = now()->toDateString();
        $this->demande($this->client, ['statut' => 'Confirmée', 'date_reservation' => $jour,
            'heure_debut' => '13:00:00', 'heure_fin' => '14:00:00']);
        $this->demande($this->client);
        $this->demande($this->client, ['date_reservation' => $jour]);
        $this->demande($this->client, ['salle' => 'Horizon']);
        $this->demande($this->client, ['statut' => 'Refusée']);
        $this->demande($this->client, ['statut' => 'Annulée']);
        $this->patch('/owner/salles/1/active', ['active' => 0])
            ->assertViewHas('confirmees', 1)->assertViewHas('attente', 1)
            ->assertSee(now()->format('d/m/Y').' à 13:00');
        $this->get('/owner')->assertOk()->assertSee('Désactiver');
        $this->assertTrue($this->atlas->refresh()->active);
    }

    public function test_desactivation_immediate_sans_reservation_future_active(): void
    {
        $this->demande($this->client, ['date_reservation' => now()->subDay()->toDateString(), 'statut' => 'Confirmée']);
        $this->demande($this->client, ['statut' => 'Refusée']);
        $this->demande($this->client, ['statut' => 'Annulée']);
        $this->demande($this->client, ['salle' => 'Horizon']);
        $this->patch('/owner/salles/1/active', ['active' => 0])->assertRedirect();
        $this->assertFalse($this->atlas->refresh()->active);
    }

    public function test_desactivation_par_modification_attend_avant_de_renommer(): void
    {
        $r = $this->demande($this->client, ['statut' => 'Confirmée']);
        $data = $this->piece(['active' => 0, 'description' => 'Nouvel espace']);
        $alerte = $this->put('/owner/salles/1', $data)->assertOk()
            ->assertSee('1 réservation confirmée')->assertSee('Nouvel espace')
            ->assertSee('equipment[]')->assertSee('vos autres modifications');
        $this->assertTrue($this->atlas->refresh()->active);
        $this->assertSame('Atlas', $this->atlas->nom);
        $this->assertSame('Atlas', $r->refresh()->salle);
        $this->put('/owner/salles/1', $data + ['confirmation' => $alerte->viewData('confirmation')])
            ->assertSessionHasNoErrors()->assertRedirect();
        $this->assertFalse($this->atlas->refresh()->active);
        $this->assertSame('Horizon', $r->refresh()->salle);
        $this->assertSame('Confirmée', $r->statut);
        $this->assertSame('Nouvel espace', $this->atlas->description);
    }

    public function test_desactivation_redemande_confirmation_si_le_planning_change(): void
    {
        $this->demande($this->client);
        $url = '/owner/salles/1/active';
        $alerte = $this->patch($url, ['active' => 0, 'confirmation' => 'invalide'])->assertOk();
        $this->demande($this->client, ['heure_debut' => '11:00:00', 'heure_fin' => '12:00:00']);
        $nouvelle = $this->patch($url, ['active' => 0, 'confirmation' => $alerte->viewData('confirmation')])
            ->assertOk()->assertSee('2 demandes en attente')->assertViewHas('actualise', true);
        $this->assertTrue($this->atlas->refresh()->active);
        $this->patch($url, ['active' => 0, 'confirmation' => $nouvelle->viewData('confirmation')])->assertRedirect();
        $this->assertFalse($this->atlas->refresh()->active);
    }

    public function test_ajout_et_remplacement_photo(): void
    {
        $photo = $this->document(str_repeat('a', 320000));
        $contenu = $photo->get();
        $this->post('/owner/salles/1/photo', ['photo' => $photo])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('photos_salles_blocs', 1);
        $this->get('/salles/1/photo')->assertContent($contenu);
        $this->post('/owner/salles/1/photo', ['photo' => $this->document()])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('photos_salles_blocs', 0);
        $this->assertDatabaseCount('photos_salles', 1);
    }

    public function test_approbation_fige_le_tarif_et_la_date(): void
    {
        $r = $this->demande($this->client);
        $this->patch('/owner/reservations/'.$r->id, ['action' => 'approve', 'version' => $r->version()])
            ->assertSessionHasNoErrors()->assertSessionHas('decision');
        $r->refresh();
        $this->assertSame('Confirmée', $r->statut);
        $this->assertSame(10000, $r->totalCentimes());
        $this->assertSame(now()->toDateString(), $r->date_facture->toDateString());
    }

    public function test_refus_et_motif_visibles_par_le_client(): void
    {
        $r = $this->demande($this->client);
        $this->patch('/owner/reservations/'.$r->id, [
            'action' => 'reject', 'version' => $r->version(), 'motif' => 'Travaux prévus',
        ])->assertSessionHasNoErrors();
        $this->actingAs($this->client)->get('/client')->assertOk()->assertSee('Travaux prévus')->assertSee('Refusée');
    }

    public function test_decision_sur_version_depassee_refusee(): void
    {
        $r = $this->demande($this->client);
        $this->patch('/owner/reservations/'.$r->id, ['action' => 'approve', 'version' => 'ancien'])
            ->assertSessionHasErrors('version');
        $this->assertSame('En attente', $r->refresh()->statut);
    }

    public function test_decision_non_rejouable(): void
    {
        $r = $this->demande($this->client, ['statut' => 'Annulée']);
        $this->patch('/owner/reservations/'.$r->id, ['action' => 'approve', 'version' => $r->version()])
            ->assertSessionHasErrors('version');
        $this->assertSame('Annulée', $r->refresh()->statut);
    }

    public function test_indicateurs_et_revenus(): void
    {
        $this->demande($this->client, ['statut' => 'Confirmée', 'tarif_15min' => 25, 'date_reservation' => now()->toDateString()]);
        $this->demande($this->client, ['statut' => 'Annulée', 'tarif_15min' => 25]);
        $this->demande($this->client, ['statut' => 'Confirmée']);
        $this->demande($this->client);
        $this->get('/owner')->assertOk()->assertViewHas('revenuTotal', 10000)
            ->assertViewHas('sansTarif', 1)->assertViewHas('pending', 1)
            ->assertViewHas('mois', fn ($mois) => count($mois) === 6 && $mois[now()->format('m/Y')][1] >= 1);
    }

    public function test_recherche_et_filtre_statut(): void
    {
        $this->demande($this->client, ['objet' => 'Atelier informatique']);
        $this->demande($this->client, ['statut' => 'Refusée', 'objet' => 'Atelier précédent']);
        $this->get('/owner?q=Atelier&statut=En%20attente')->assertOk()
            ->assertSee('Atelier informatique')->assertDontSee('Atelier précédent');
    }

    public function test_justificatif_prive_et_telechargement(): void
    {
        $r = $this->demande($this->client);
        $image = $this->document()->get();
        DB::table('justificatifs')->insert([
            'reservation_id' => $r->id, 'id_carte' => 'TEST', 'mime' => 'image/png', 'contenu' => $image,
        ]);
        $url = '/owner/reservations/'.$r->id.'/justificatif';
        $this->get($url.'?apercu=1')->assertOk()->assertHeader('Content-Type', 'image/png')->assertContent($image);
        $this->get($url)->assertDownload('justificatif.png');
        $this->actingAs($this->client)->get($url)->assertForbidden();
    }
}
