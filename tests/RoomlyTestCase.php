<?php

namespace Tests;

use App\Models\Reservation;
use App\Models\Salle;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

abstract class RoomlyTestCase extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config([
            'database.default' => 'roomly_test',
            'database.connections.roomly_test' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => ''],
            'cache.default' => 'array', 'session.driver' => 'array', 'mail.default' => 'array',
        ]);

        // Connexion propre à chaque test. Aucune opération sur la base de XAMPP.
        (require database_path('migrations/2026_12_24_000000_create_roomly_tables.php'))->up();
        (require database_path('migrations/2026_12_25_160000_create_notifications_table.php'))->up();
    }

    protected function utilisateur(bool $owner = false, string $email = 'client@example.com'): User
    {
        $user = new User();
        $user->nom = $owner ? 'Admin Test' : 'Client Test';
        $user->email = $owner ? 'owner@example.com' : $email;
        $user->mot_de_passe = 'Test123456';
        $user->is_owner = $owner;
        $user->save();
        return $user;
    }

    protected function salle(array $options = []): Salle
    {
        return Salle::create($options + [
            'nom' => 'Atlas', 'capacite' => 8, 'equipements' => 'Wi-Fi · Écran',
            'tarif_15min' => '25.00', 'active' => true, 'description' => 'Salle de réunion',
        ]);
    }

    protected function horaires(array $options = []): array
    {
        return $options + [
            'salle' => 'Atlas', 'objet' => 'Réunion équipe', 'participants' => 4,
            'date_reservation' => now()->addDay()->toDateString(),
            'heure_debut' => '09:00', 'heure_fin' => '10:00',
        ];
    }

    protected function demande(User $user, array $options = []): Reservation
    {
        $id = DB::table('reservations')->insertGetId($this->horaires($options + [
            'user_id' => $user->id, 'nom' => $user->nom, 'email' => $user->email,
            'heure_debut' => '09:00:00', 'heure_fin' => '10:00:00',
        ]));
        return Reservation::findOrFail($id);
    }

    protected function document(string $suite = ''): UploadedFile
    {
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAAAXNSR0IArs4c6QAAAARnQU1BAACxjwv8YQUAAAAJcEhZcwAADsMAAA7DAcdvqGQAAAANSURBVBhXY2BgaPgPAAIEAYBcyFJwAAAAAElFTkSuQmCC');
        return UploadedFile::fake()->createWithContent('exemple.png', $png.$suite);
    }

    protected function formulaire(array $options = []): array
    {
        return $this->horaires($options + [
            'id_carte' => 'TEST-123', 'fichier' => $this->document(), 'equipment' => ['Wi-Fi'],
        ]);
    }
}
