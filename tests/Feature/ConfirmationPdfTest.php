<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;

class ConfirmationPdfTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Base temporaire indépendante de MySQL

        config([
            'database.default' => 'pdf_test',

            'database.connections.pdf_test' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
            ],
        ]);

        Schema::connection('pdf_test')->create(
            'reservations',
            function (Blueprint $table) {

                $table->id();

                $table->integer('user_id');

                $table->string('nom');

                $table->string('salle');

                $table->string('salle_facturee')->nullable();

                $table->string('objet');

                $table->string('statut');

                $table->date('date_reservation');

                $table->date('date_facture')->nullable();

                $table->time('heure_debut');

                $table->time('heure_fin');

                $table->integer('participants');

                $table->string('equipements')->nullable();

                $table->decimal('tarif_15min', 10, 2)
                    ->nullable();
            }
        );

        // Réservation fictive

        DB::connection('pdf_test')
            ->table('reservations')
            ->insert([

                'id' => 1,

                'user_id' => 10,

                'nom' => 'Client Test',

                'salle' => 'Salle Atlas',

                'salle_facturee' => 'Salle Atlas',

                'objet' => 'Réunion de test',

                'statut' => 'Confirmée',

                'date_reservation' => '2027-01-20',

                'date_facture' => '2027-01-10',

                'heure_debut' => '09:00:00',

                'heure_fin' => '11:00:00',

                'participants' => 5,

                'equipements' => 'Wi-Fi, Écran',

                'tarif_15min' => 25.00,
            ]);
    }

    private function client(int $id): User
    {
        $user = new User();

        $user->id = $id;

        $user->nom = 'Client Test';

        $user->is_owner = false;

        return $user;
    }

    public function test_tcpdf_est_installe(): void
    {
        $this->assertTrue(class_exists(\TCPDF::class));
    }

    public function test_visiteur_redirige(): void
    {
        $this->get('/reservations/1/pdf')
            ->assertRedirect('/connexion');
    }

    public function test_client_telecharge_facture(): void
    {
        $response = $this->actingAs($this->client(10))
            ->get('/reservations/1/pdf');

        $response->assertOk();

        $response->assertHeader(
            'Content-Type',
            'application/pdf'
        );

        $response->assertDownload(
            'Roomly-facture-1.pdf'
        );

        $this->assertStringStartsWith(
            '%PDF-',
            $response->getContent()
        );

    }

    public function test_telechargement_depuis_le_compte_sans_redirection(): void
    {
        foreach (['facture' => 25, 'confirmation' => null] as $type => $tarif) {
            DB::table('reservations')->where('id', 1)->update(['tarif_15min' => $tarif]);
            $response = $this->actingAs($this->client(10))->getJson('/reservations/1/document')
                ->assertOk()->assertHeaderMissing('Content-Disposition')
                ->assertJsonPath('nom', "Roomly-{$type}-1.pdf");
            $pdf = base64_decode($response->json('contenu'), true);
            $this->assertStringStartsWith('%PDF-', $pdf);
            $this->assertStringEndsWith('%%EOF', trim($pdf));
        }
    }

    public function test_document_du_compte_protege(): void
    {
        $this->getJson('/reservations/1/document')->assertUnauthorized();
        $this->actingAs($this->client(20))->getJson('/reservations/1/document')->assertNotFound();
        DB::table('reservations')->where('id', 1)->update(['statut' => 'Annulée']);
        $this->actingAs($this->client(10))->getJson('/reservations/1/document')->assertNotFound();
    }

    public function test_autre_client_refuse(): void
    {
        $this->actingAs($this->client(20))
            ->get('/reservations/1/pdf')
            ->assertNotFound();
    }

    public function test_reservation_en_attente_refusee(): void
    {
        DB::connection('pdf_test')
            ->table('reservations')
            ->where('id', 1)
            ->update([
                'statut' => 'En attente',
            ]);

        $this->actingAs($this->client(10))
            ->get('/reservations/1/pdf')
            ->assertNotFound();
    }

    public function test_confirmation_sans_tarif(): void
    {
        DB::connection('pdf_test')
            ->table('reservations')
            ->where('id', 1)
            ->update([
                'tarif_15min' => null,
                'date_facture' => null,
            ]);

        $response = $this->actingAs($this->client(10))
            ->get('/reservations/1/pdf');

        $response->assertOk();

        $response->assertDownload(
            'Roomly-confirmation-1.pdf'
        );

        $this->assertStringStartsWith(
            '%PDF-',
            $response->getContent()
        );

    }

    public function test_reservation_inexistante(): void
    {
        $this->actingAs($this->client(10))
            ->get('/reservations/999/pdf')
            ->assertNotFound();
    }
}
