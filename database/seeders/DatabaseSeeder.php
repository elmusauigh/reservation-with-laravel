<?php

namespace Database\Seeders;

use App\Models\Salle;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $exemples = [
            ['Salle Atlas', 8, 'Wi-Fi · Écran', 'Pour les réunions d’équipe.', '25.00'],
            ['Salle Horizon', 14, 'Wi-Fi · Vidéoprojecteur', 'Un espace pour les présentations.', '27.00'],
            ['Espace Créatif', 6, 'Wi-Fi · Tableau blanc', 'Pour les ateliers collaboratifs.', '20.00'],
            ['Salle Panorama', 20, implode(' · ', Salle::EQUIPEMENTS), 'Une grande salle pour vos conférences.', '34.99'],
        ];
        foreach ($exemples as [$nom, $capacite, $equipements, $description, $tarif]) {
            Salle::firstOrCreate(['nom' => $nom], [
                'capacite' => $capacite, 'equipements' => $equipements,
                'description' => $description, 'tarif_15min' => $tarif, 'active' => true,
            ]);
        }
    }
}
