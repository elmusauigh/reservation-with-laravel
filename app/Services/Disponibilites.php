<?php

namespace App\Services;

use App\Models\Reservation;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class Disponibilites
{
    public function jour(array $salles, string $jour): array
    {
        $occupe = DB::table('reservations')->whereIn('salle', $salles)
            ->where('date_reservation', $jour)->whereIn('statut', Reservation::OCCUPE)
            ->orderBy('heure_debut')->get(['salle', 'heure_debut', 'heure_fin'])->groupBy('salle');

        $resultat = [];
        foreach ($salles as $salle) {
            $resultat[$salle] = $this->plages($jour, $occupe->get($salle, []));
        }
        return $resultat;
    }

    public function mois(string $salle, CarbonImmutable $premier, ?int $exclure): array
    {
        $dernier = $premier->endOfMonth();
        $debut = max(now()->toDateString(), $premier->toDateString());
        if ($debut > $dernier->toDateString()) {
            return [];
        }

        $occupe = DB::table('reservations')->where('salle', $salle)
            ->whereBetween('date_reservation', [$debut, $dernier->toDateString()])
            ->whereIn('statut', Reservation::OCCUPE)
            ->when($exclure, fn ($q) => $q->where('id', '<>', $exclure))
            ->orderBy('heure_debut')->get(['date_reservation', 'heure_debut', 'heure_fin'])
            ->groupBy('date_reservation');

        $jours = [];
        for ($date = CarbonImmutable::parse($debut); $date <= $dernier; $date = $date->addDay()) {
            $jour = $date->toDateString();
            $libres = $this->plages($jour, $occupe->get($jour, []));
            if ($libres) {
                $jours[$jour] = $libres;
            }
        }
        return $jours;
    }

    // Les intervalles sont triés. Deux réservations peuvent se toucher sans se chevaucher.
    private function plages(string $jour, iterable $occupe): array
    {
        $maintenant = now();
        $curseur = $jour === $maintenant->toDateString()
            ? $maintenant->hour * 60 + (intdiv($maintenant->minute, 15) + 1) * 15
            : 0;
        $limite = 23 * 60 + 45;
        $plages = [];
        foreach ($occupe as $ligne) {
            $debut = min($limite, self::minutes($ligne->heure_debut));
            $fin = self::minutes($ligne->heure_fin);
            if ($curseur < $debut) {
                $plages[] = [self::heure($curseur), self::heure($debut)];
            }
            $curseur = max($curseur, $fin);
        }
        if ($curseur < $limite) {
            $plages[] = [self::heure($curseur), self::heure($limite)];
        }
        return $plages;
    }

    public static function minutes(string $heure): int
    {
        return (int) substr($heure, 0, 2) * 60 + (int) substr($heure, 3, 2);
    }

    public static function heure(int $minutes): string
    {
        return sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60);
    }
}
