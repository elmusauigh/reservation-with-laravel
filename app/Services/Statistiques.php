<?php

namespace App\Services;

use App\Models\Reservation;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class Statistiques
{
    public function tableau(Collection $salles): array
    {
        $debut = now()->startOfMonth()->subMonths(5);
        $totaux = DB::table('reservations')
            ->whereBetween('date_reservation', [$debut->toDateString(), now()->endOfMonth()->toDateString()])
            ->selectRaw("substr(date_reservation, 1, 7) as mois, count(*) as total,
                sum(case when statut = ? then 1 else 0 end) as confirmes", ['Confirmée'])
            ->groupBy('mois')->get()->keyBy('mois');
        $mois = [];
        $maximum = 1;
        for ($i = 0; $i < 6; $i++) {
            $date = $debut->copy()->addMonths($i);
            $ligne = $totaux->get($date->format('Y-m'));
            $mois[$date->format('m/Y')] = [$ligne->total ?? 0, $ligne->confirmes ?? 0];
            $maximum = max($maximum, $ligne->total ?? 0);
        }

        $revenus = $salles->mapWithKeys(fn ($s) => [$s->nom => ['centimes' => 0, 'sans_tarif' => 0]])->all();
        $revenuTotal = $sansTarif = 0;
        $confirmees = Reservation::where('statut', 'Confirmée')
            ->select('id', 'salle', 'statut', 'heure_debut', 'heure_fin', 'tarif_15min')->lazyById(500);
        foreach ($confirmees as $r) {
            $revenus[$r->salle] ??= ['centimes' => 0, 'sans_tarif' => 0];
            $total = $r->totalCentimes();
            if ($total === null) {
                ++$revenus[$r->salle]['sans_tarif'];
                ++$sansTarif;
            } else {
                $revenus[$r->salle]['centimes'] += $total;
                $revenuTotal += $total;
            }
        }
        uasort($revenus, fn ($a, $b) => $b['centimes'] <=> $a['centimes']);
        $pending = Reservation::where('statut', 'En attente')->count();
        $ouvertes = $salles->where('active', true)->count();
        return compact('pending', 'ouvertes', 'mois', 'maximum', 'revenus', 'revenuTotal', 'sansTarif');
    }
}
