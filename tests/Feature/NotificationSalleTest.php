<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\SalleDesactivee;
use Illuminate\Support\Facades\DB;
use Tests\RoomlyTestCase;

class NotificationSalleTest extends RoomlyTestCase
{
    private User $client;
    private User $autre;
    private const URL = '/owner/salles/1/active';

    protected function setUp(): void
    {
        parent::setUp();
        $this->salle();
        $this->client = $this->utilisateur();
        $this->autre = $this->utilisateur(false, 'autre@example.com');
        $this->actingAs($this->utilisateur(true));
    }

    private function confirmer()
    {
        $page = $this->patch(self::URL, ['active' => 0])->assertOk()->assertViewIs('admin.desactivation');
        return $this->patch(self::URL, [
            'active' => 0, 'confirmation' => $page->viewData('confirmation'),
        ])->assertRedirect();
    }

    public function test_aucune_notification_avant_confirmation_ou_si_annulation(): void
    {
        $this->demande($this->client);
        $this->patch(self::URL, ['active' => 0])->assertOk()->assertSee('recevra une notification');
        $this->get('/owner')->assertOk();
        $this->assertDatabaseCount('notifications', 0);
        $this->assertDatabaseHas('salles', ['active' => 1]);
    }

    public function test_une_notification_par_client_avec_ses_seuls_creneaux(): void
    {
        $r1 = $this->demande($this->client, ['statut' => 'Confirmée']);
        $r2 = $this->demande($this->client, ['heure_debut' => '12:00:00', 'heure_fin' => '13:00:00']);
        $r3 = $this->demande($this->autre, ['heure_debut' => '16:00:00', 'heure_fin' => '17:00:00']);
        $this->confirmer()->assertSessionHas('salle_message', fn ($texte) => str_contains($texte, '2 clients notifiés'));
        $this->assertDatabaseCount('notifications', 2);
        $notification = $this->client->unreadNotifications()->sole();
        $this->assertSame(SalleDesactivee::class, $notification->type);
        $this->assertSame([$r1->id, $r2->id], array_column($notification->data['creneaux'], 'id'));
        $this->assertSame([$r3->id], array_column($this->autre->unreadNotifications()->sole()->data['creneaux'], 'id'));
        $this->actingAs($this->client)->get('/client')->assertOk()
            ->assertSee('Le propriétaire a désactivé la salle « Atlas »')->assertSee('Marquer comme lue')
            ->assertSee('de 09:00 à 10:00')->assertSee('de 12:00 à 13:00')->assertDontSee('de 16:00 à 17:00');
        $this->assertSame('Confirmée', $r1->refresh()->statut);
        $this->assertSame('En attente', $r2->refresh()->statut);
    }

    public function test_exclut_reservations_passees_annulees_refusees_et_autres_salles(): void
    {
        $this->travelTo(now()->setTime(12, 0));
        $this->demande($this->autre, ['date_reservation' => now()->toDateString()]);
        $this->demande($this->autre, ['statut' => 'Annulée']);
        $this->demande($this->autre, ['statut' => 'Refusée']);
        $this->demande($this->autre, ['salle' => 'Horizon']);
        $this->demande($this->client, ['date_reservation' => now()->toDateString(),
            'heure_debut' => '13:00:00', 'heure_fin' => '14:00:00']);
        $this->confirmer();
        $this->assertSame(0, $this->autre->unreadNotifications()->count());
        $this->assertSame(1, $this->client->unreadNotifications()->count());
    }

    public function test_lecture_privee_et_persistante(): void
    {
        $this->demande($this->client);
        $this->confirmer();
        $id = $this->client->unreadNotifications()->sole()->id;
        $url = '/notifications/'.$id.'/lue';
        $this->actingAs($this->autre)->getJson('/notifications')->assertOk()
            ->assertJsonPath('nombre', 0)->assertDontSee('Atlas');
        $this->patch($url)->assertNotFound();
        $this->actingAs($this->client)->getJson('/notifications')->assertOk()
            ->assertJsonPath('nombre', 1)->assertSee('Atlas');
        $this->patch($url)->assertStatus(303)->assertRedirect(route('client').'#compte');
        $this->get('/client')->assertOk()->assertDontSee('Marquer comme lue');
        $this->getJson('/notifications')->assertJsonPath('nombre', 0);
        $this->assertSame(1, $this->client->readNotifications()->count());
        $this->post('/deconnexion');
        $this->getJson('/notifications')->assertUnauthorized();
        $this->patchJson($url)->assertUnauthorized();
    }

    public function test_modification_et_renommage_notifient_aussi(): void
    {
        $this->demande($this->client);
        $data = ['nom' => 'Atlas Sud', 'capacite' => 12, 'active' => 0];
        $url = '/owner/salles/1';
        $page = $this->put($url, $data)->assertOk();
        $this->assertDatabaseCount('notifications', 0);
        $this->put($url, $data + ['confirmation' => $page->viewData('confirmation')])->assertRedirect();
        $this->assertSame('Atlas Sud', $this->client->unreadNotifications()->sole()->data['salle']);
        $this->put($url, $data)->assertRedirect();
        $this->assertDatabaseCount('notifications', 1);
    }

    public function test_pas_de_doublon_sur_repetition_ou_reactivation(): void
    {
        $this->demande($this->client);
        $this->confirmer();
        $this->patch(self::URL, ['active' => 0])->assertRedirect();
        $this->patch(self::URL, ['active' => 1])->assertRedirect();
        $this->assertDatabaseCount('notifications', 1);
        $this->confirmer();
        $this->assertDatabaseCount('notifications', 2);
    }

    public function test_si_la_transaction_est_annulee_aucune_alerte_ne_reste(): void
    {
        $this->demande($this->client);
        DB::beginTransaction();
        $this->confirmer();
        $this->assertDatabaseCount('notifications', 1);
        DB::rollBack();
        $this->assertDatabaseCount('notifications', 0);
        $this->assertDatabaseHas('salles', ['active' => 1]);
    }
}
