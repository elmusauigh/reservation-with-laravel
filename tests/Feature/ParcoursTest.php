<?php

namespace Tests\Feature;

use App\Models\Reservation;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Tests\RoomlyTestCase;

class ParcoursTest extends RoomlyTestCase
{
    public function test_inscription_connexion_reservation_puis_facture(): void
    {
        $this->salle();
        $compte = ['nom' => 'Essai Client', 'email' => 'essai@example.com',
            'mot_de_passe' => 'RoomlyTest123', 'confirmation' => 'RoomlyTest123'];
        $this->post('/inscription', $compte)->assertRedirect('/connexion');
        $this->post('/connexion', $compte)->assertRedirect('/client');
        $client = User::where('email', $compte['email'])->firstOrFail();
        $this->get('/client')->assertOk()->assertSee('Envoyer ma demande');
        $this->post('/reservations', $this->formulaire())->assertStatus(303);
        $r = Reservation::firstOrFail();
        $jour = $r->date_reservation->toDateString();
        $this->get('/client?jour='.$jour)->assertOk()
            ->assertViewHas('plages', fn ($plages) => $plages['Atlas'] === [['00:00', '09:00'], ['10:00', '23:45']]);
        $this->post('/reservations', $this->formulaire())->assertSessionHasErrors('heure_debut');
        $this->assertDatabaseCount('reservations', 1);
        $this->get('/reservations/'.$r->id.'/pdf')->assertNotFound();
        $this->actingAs($this->utilisateur(true))->get('/owner')->assertOk()->assertSee('Voir le justificatif');
        $this->patch('/owner/reservations/'.$r->id, ['action' => 'approve', 'version' => $r->version()])
            ->assertSessionHasNoErrors();
        $this->actingAs($client)->get('/client')->assertOk()->assertSee('Facture PDF');
        $this->get('/reservations/'.$r->id.'/pdf')->assertOk()->assertDownload('Roomly-facture-1.pdf');
    }

    public function test_piece_pdf_en_blocs_avec_apercu(): void
    {
        $this->salle();
        $pdf = "%PDF-1.4\n".str_repeat('A', 580000)."\n%%EOF";
        $this->actingAs($this->utilisateur())->post('/reservations', $this->formulaire([
            'fichier' => UploadedFile::fake()->createWithContent('test.pdf', $pdf),
        ]))->assertStatus(303);
        $this->assertDatabaseCount('justificatifs_blocs', 2);
        $this->actingAs($this->utilisateur(true))->get('/owner/reservations/1/justificatif?apercu=1')
            ->assertHeader('Content-Type', 'application/pdf')->assertContent($pdf);
    }

    public function test_fichier_invalide_ne_laisse_aucune_demande(): void
    {
        $this->salle();
        $this->actingAs($this->utilisateur())->post('/reservations', $this->formulaire([
            'fichier' => UploadedFile::fake()->createWithContent('faux.png', 'Texte'),
        ]))->assertSessionHasErrors('fichier');
        $this->assertDatabaseCount('reservations', 0);
        $this->assertDatabaseCount('justificatifs', 0);
    }
}
