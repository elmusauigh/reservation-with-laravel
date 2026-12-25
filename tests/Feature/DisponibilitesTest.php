<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Disponibilites;
use Illuminate\Support\Carbon;
use Tests\RoomlyTestCase;

class DisponibilitesTest extends RoomlyTestCase
{
    private User $client;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2027-01-08 10:07:00'));
        $this->client = $this->utilisateur();
        $this->salle();
    }

    private function libres(string $jour = '2027-01-09'): array
    {
        return app(Disponibilites::class)->jour(['Atlas'], $jour)['Atlas'];
    }

    public function test_quart_d_heure_suivant_a_casablanca(): void
    {
        $this->assertSame('Africa/Casablanca', config('app.timezone'));
        $this->assertSame([['10:15', '23:45']], $this->libres('2027-01-08'));
    }

    public function test_fin_de_journee(): void
    {
        $this->travelTo(Carbon::parse('2027-01-08 23:38:00'));
        $this->assertSame([], $this->libres('2027-01-08'));
    }

    public function test_les_intervalles_contigus_et_chevauchants_sont_fusionnes(): void
    {
        $this->demande($this->client);
        $this->demande($this->client, ['heure_debut' => '09:45:00', 'heure_fin' => '11:00:00']);
        $this->demande($this->client, ['heure_debut' => '11:00:00', 'heure_fin' => '12:00:00', 'statut' => 'Confirmée']);
        $this->assertSame([['00:00', '09:00'], ['12:00', '23:45']], $this->libres());
    }

    public function test_annulations_et_refus_liberent_la_salle(): void
    {
        foreach (['Annulée', 'Refusée'] as $statut) {
            $this->demande($this->client, ['statut' => $statut]);
        }
        $this->assertSame([['00:00', '23:45']], $this->libres());
    }

    public function test_filtres_combines(): void
    {
        $this->salle(['nom' => 'Petite', 'capacite' => 2]);
        $this->salle(['nom' => 'Autre', 'equipements' => 'Wi-Fi']);
        $this->salle(['nom' => 'Fermée', 'active' => false]);
        $this->get('/client?places=6&outil='.urlencode('Écran').'&jour=2027-01-09')
            ->assertOk()->assertSee('Atlas')->assertDontSee('Petite')->assertDontSee('Autre')
            ->assertDontSee('Fermée')->assertSee('Semaine suivante');
    }

    public function test_date_invalide_revient_a_aujourdhui(): void
    {
        $this->get('/client?jour=2027-02-30')->assertOk()->assertViewHas('jour', '2027-01-08');
    }

    public function test_creneau_preselectionne_dans_le_formulaire(): void
    {
        $this->actingAs($this->client)->get('/client?jour=2027-01-09&piece=1&debut=00:00&places=3')
            ->assertOk()->assertViewHas('formulaire', fn ($f) => $f['heure_fin'] === '01:00'
                && $f['salle'] === 'Atlas' && $f['participants'] === 3);
    }

    public function test_calendrier_mensuel_prive(): void
    {
        $this->getJson('/disponibilites?mois=2027-01&salle=Atlas')->assertUnauthorized();
        $this->actingAs($this->client)->getJson('/disponibilites?mois=2027-13&salle=Atlas')
            ->assertUnprocessable();
    }

    public function test_calendrier_sans_jours_passes_ni_identite(): void
    {
        $this->demande($this->client);
        $this->actingAs($this->client)->getJson('/disponibilites?mois=2027-01&salle=Atlas')
            ->assertOk()->assertJsonPath('2027-01-09.1.0', '10:00')
            ->assertJsonMissingPath('2027-01-07')->assertDontSee('client@example.com');
    }

    public function test_seul_le_client_peut_exclure_sa_demande_en_edition(): void
    {
        $r = $this->demande($this->client);
        $url = '/disponibilites?mois=2027-01&salle=Atlas&edit='.$r->id;
        $this->actingAs($this->client)->getJson($url)->assertJsonPath('2027-01-09.0.1', '23:45');
        $this->actingAs($this->utilisateur(false, 'autre@example.com'))->getJson($url)->assertNotFound();
    }
}
