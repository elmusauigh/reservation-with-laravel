<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PhotoSalleTest extends TestCase
{
    // Deux images de 1 pixel pour tester les réponses sans dépendre de l'extension GD.
    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAAAXNSR0IArs4c6QAAAARnQU1BAACxjwv8YQUAAAAJcEhZ'
        . 'cwAADsMAAA7DAcdvqGQAAAANSURBVBhXY2BgaPgPAAIEAYBcyFJwAAAAAElFTkSuQmCC';

    private const JPEG = '/9j/4AAQSkZJRgABAQEAYABgAAD/2wBDAAMCAgMCAgMDAwMEAwMEBQgFBQQEBQoHBwYIDAoMDAsKCwsNDhIQDQ4RDgsL'
        . 'EBYQERMUFRUVDA8XGBYUGBIUFRT/2wBDAQMEBAUEBQkFBQkUDQsNFBQUFBQUFBQUFBQUFBQUFBQUFBQUFBQUFBQUFBQU'
        . 'FBQUFBQUFBQUFBQUFBQUFBQUFBT/wAARCAABAAEDASIAAhEBAxEB/8QAHwAAAQUBAQEBAQEAAAAAAAAAAAECAwQFBgcI'
        . 'CQoL/8QAtRAAAgEDAwIEAwUFBAQAAAF9AQIDAAQRBRIhMUEGE1FhByJxFDKBkaEII0KxwRVS0fAkM2JyggkKFhcYGRol'
        . 'JicoKSo0NTY3ODk6Q0RFRkdISUpTVFVWV1hZWmNkZWZnaGlqc3R1dnd4eXqDhIWGh4iJipKTlJWWl5iZmqKjpKWmp6ip'
        . 'qrKztLW2t7i5usLDxMXGx8jJytLT1NXW19jZ2uHi4+Tl5ufo6erx8vP09fb3+Pn6/8QAHwEAAwEBAQEBAQEBAQAAAAAA'
        . 'AAECAwQFBgcICQoL/8QAtREAAgECBAQDBAcFBAQAAQJ3AAECAxEEBSExBhJBUQdhcRMiMoEIFEKRobHBCSMzUvAVYnLR'
        . 'ChYkNOEl8RcYGRomJygpKjU2Nzg5OkNERUZHSElKU1RVVldYWVpjZGVmZ2hpanN0dXZ3eHl6goOEhYaHiImKkpOUlZaX'
        . 'mJmaoqOkpaanqKmqsrO0tba3uLm6wsPExcbHyMnK0tPU1dbX2Nna4uPk5ebn6Onq8vP09fb3+Pn6/9oADAMBAAIRAxEA'
        . 'PwD80qKKK/qs8Q//2Q==';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'photo_test',
            'database.connections.photo_test' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
            ],
        ]);

        $schema = Schema::connection('photo_test');
        $schema->create('salles', function (Blueprint $table) {
            $table->id();
            $table->string('nom');
            $table->boolean('active')->default(true);
            $table->integer('capacite')->default(8);
            $table->decimal('tarif_15min', 10, 2)->nullable();
            $table->string('description')->default('');
            $table->string('equipements')->default('');
        });
        $schema->create('reservations', function (Blueprint $table) {
            $table->string('salle');
            $table->string('statut');
            $table->date('date_reservation');
            $table->time('heure_debut');
            $table->time('heure_fin');
        });
        $schema->create('photos_salles', function (Blueprint $table) {
            $table->integer('salle_id')->primary();
            $table->string('mime');
            $table->binary('contenu');
        });
        $schema->create('photos_salles_blocs', function (Blueprint $table) {
            $table->integer('salle_id');
            $table->integer('position_bloc');
            $table->binary('contenu');
            $table->primary(['salle_id', 'position_bloc']);
        });

        DB::connection('photo_test')->table('salles')->insert([
            ['id' => 1, 'nom' => 'Salle Atlas', 'active' => true],
            ['id' => 2, 'nom' => 'Salle Horizon', 'active' => true],
            ['id' => 3, 'nom' => 'Salle fermée', 'active' => false],
        ]);
    }

    private function photo(string $contenu, string $mime = 'image/png', int $salle = 1): void
    {
        DB::connection('photo_test')->table('photos_salles')->insert([
            'salle_id' => $salle, 'mime' => $mime, 'contenu' => $contenu,
        ]);
    }

    private function bloc(int $salle, int $position, string $contenu): void
    {
        DB::connection('photo_test')->table('photos_salles_blocs')->insert([
            'salle_id' => $salle, 'position_bloc' => $position, 'contenu' => $contenu,
        ]);
    }

    public function test_catalogue_affiche_uniquement_les_photos_disponibles(): void
    {
        $this->photo(base64_decode(self::PNG));
        $this->photo(base64_decode(self::JPEG), 'image/jpeg', 3);

        $this->get('/client')->assertOk()
            ->assertSee('src="'.route('salles.photo', 1).'"', false)
            ->assertSee('alt="Salle Atlas"', false)
            ->assertSee('Photo à venir')
            ->assertDontSee(route('salles.photo', 2))
            ->assertDontSee(route('salles.photo', 3))
            ->assertViewHas('salles', fn ($salles) => $salles->every(
                fn ($salle) => !$salle->relationLoaded('photo')
            ));
    }

    public function test_photo_png_accessible_aux_visiteurs(): void
    {
        $image = base64_decode(self::PNG);
        $this->photo($image);

        $this->get('/salles/1/photo')->assertOk()
            ->assertHeader('Content-Type', 'image/png')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertContent($image);
    }

    public function test_photo_jpeg(): void
    {
        $image = base64_decode(self::JPEG);
        $this->photo($image, 'image/jpeg');

        $this->get('/salles/1/photo')->assertOk()
            ->assertHeader('Content-Type', 'image/jpeg')
            ->assertContent($image);
    }

    public function test_blocs_reassembles_dans_l_ordre_et_par_salle(): void
    {
        $image = base64_decode(self::PNG);
        $this->photo(substr($image, 0, 8));
        $this->bloc(1, 1, substr($image, 32));
        $this->bloc(2, 0, 'Autre salle');
        $this->bloc(1, 0, substr($image, 8, 24));

        $this->get('/salles/1/photo')->assertOk()->assertContent($image);
    }

    public function test_bloc_manquant(): void
    {
        $image = base64_decode(self::PNG);
        $this->photo(substr($image, 0, 48));
        $this->bloc(1, 1, substr($image, 60));

        $this->get('/salles/1/photo')->assertNotFound();
    }

    public function test_salle_sans_photo_ou_inexistante(): void
    {
        $this->get('/salles/2/photo')->assertNotFound();
        $this->get('/salles/999/photo')->assertNotFound();
    }

    public function test_photo_de_salle_inactive_non_publique(): void
    {
        $this->photo(base64_decode(self::PNG), 'image/png', 3);
        $this->get('/salles/3/photo')->assertNotFound();
    }

    public function test_format_non_autorise(): void
    {
        $this->photo('Document privé', 'application/pdf');
        $this->get('/salles/1/photo')->assertNotFound();
    }

    public function test_contenu_invalide_ou_type_incorrect(): void
    {
        $this->photo('Image illisible');
        $this->photo(base64_decode(self::JPEG), 'image/png', 2);

        $this->get('/salles/1/photo')->assertNotFound();
        $this->get('/salles/2/photo')->assertNotFound();
    }

    public function test_cache_actualise_apres_remplacement(): void
    {
        $this->photo(base64_decode(self::PNG));
        $url = '/salles/1/photo';
        $reponse = $this->get($url)->assertOk()->assertHeader('ETag');
        $headers = ['If-None-Match' => $reponse->headers->get('ETag')];
        $this->get($url, $headers)->assertStatus(304);

        $nouvelle = base64_decode(self::JPEG);
        DB::connection('photo_test')->table('photos_salles')->where('salle_id', 1)
            ->update(['contenu' => $nouvelle, 'mime' => 'image/jpeg']);
        $this->get($url, $headers)->assertOk()->assertContent($nouvelle);
    }
}
