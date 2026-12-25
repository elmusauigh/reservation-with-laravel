<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TABLES = [
        'users', 'salles', 'reservations', 'justificatifs', 'justificatifs_blocs',
        'photos_salles', 'photos_salles_blocs',
    ];

    public function up(): void
    {
        // Une installation historique de Roomly sous XAMPP possède déjà ces tables.
        $existantes = array_filter(self::TABLES, fn ($nom) => Schema::hasTable($nom));
        if ($existantes === self::TABLES && Schema::hasColumns('users', ['nom', 'mot_de_passe', 'is_owner'])
            && Schema::hasColumns('reservations', ['user_id', 'date_modification', 'tarif_15min'])) {
            return;
        }
        if ($existantes) {
            throw new RuntimeException('Schéma existant incomplet. Utilisez une base vide pour installer Roomly.');
        }

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('nom', 100);
            $table->string('email', 150)->unique();
            $table->string('mot_de_passe');
            $table->timestamp('date_creation')->useCurrent();
            $table->boolean('is_owner')->default(false);
        });

        Schema::create('salles', function (Blueprint $table) {
            $table->id();
            $table->string('nom', 100)->unique();
            $table->unsignedInteger('capacite');
            $table->boolean('active')->default(true);
            $table->string('equipements')->default('');
            $table->text('description');
            $table->decimal('tarif_15min', 10, 2)->nullable();
        });

        Schema::create('reservations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users');
            $table->string('nom', 100);
            $table->string('email', 150);
            $table->string('telephone', 25)->nullable();
            $table->string('objet');
            $table->string('salle', 100);
            $table->unsignedInteger('participants');
            $table->date('date_reservation');
            $table->time('heure_debut');
            $table->time('heure_fin');
            $table->text('equipements')->nullable();
            $table->text('informations')->nullable();
            $table->string('statut', 30)->default('En attente');
            $table->string('motif_refus', 300)->nullable();
            $table->timestamp('date_creation')->useCurrent();
            $table->dateTime('date_modification', 6)->useCurrent()->useCurrentOnUpdate();
            $table->decimal('tarif_15min', 10, 2)->nullable();
            $table->string('salle_facturee', 100)->nullable();
            $table->date('date_facture')->nullable();
            $table->index(['salle', 'date_reservation', 'heure_debut', 'heure_fin'], 'roomly_plage');
            $table->index(['date_reservation', 'statut', 'heure_debut'], 'roomly_dates');
        });

        $this->documents('justificatifs', 'reservation_id', 'reservations');
        $this->documents('photos_salles', 'salle_id', 'salles');
    }

    private function documents(string $nom, string $cle, string $parent): void
    {
        Schema::create($nom, function (Blueprint $table) use ($cle, $parent) {
            $table->foreignId($cle)->primary()->constrained($parent)->cascadeOnDelete();
            if ($cle === 'reservation_id') {
                $table->string('id_carte', 50);
            }
            $table->string('mime', 30);
            $table->binary('contenu');
        });
        Schema::create($nom.'_blocs', function (Blueprint $table) use ($cle, $nom) {
            $table->foreignId($cle)->constrained($nom, $cle)->cascadeOnDelete();
            $table->unsignedInteger('position_bloc');
            $table->binary('contenu');
            $table->primary([$cle, 'position_bloc']);
        });

        // Un bloc de 256 Kio dépasse la capacité d'un BLOB MySQL standard.
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            foreach ([$nom, $nom.'_blocs'] as $table) {
                DB::statement("ALTER TABLE " . DB::getQueryGrammar()->wrapTable($table) . " MODIFY contenu MEDIUMBLOB NOT NULL");
            }
        }
    }

    public function down(): void
    {
        // Ne pas supprimer les tables d'une base historique importée.
        if (!Schema::hasIndex('reservations', 'roomly_plage')) {
            return;
        }
        foreach (array_reverse(self::TABLES) as $nom) {
            Schema::dropIfExists($nom);
        }
    }
};
