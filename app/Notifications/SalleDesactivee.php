<?php

namespace App\Notifications;

use App\Models\Reservation;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Collection;

class SalleDesactivee extends Notification
{
    public function __construct(
        private string $salle,
        private Collection $reservations,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'salle' => $this->salle,
            'creneaux' => $this->reservations->map(fn (Reservation $r) => [
                'id' => $r->id,
                'date' => $r->date_reservation->format('d/m/Y'),
                'debut' => substr($r->heure_debut, 0, 5),
                'fin' => substr($r->heure_fin, 0, 5),
                'statut' => $r->statut,
            ])->values()->all(),
        ];
    }
}
