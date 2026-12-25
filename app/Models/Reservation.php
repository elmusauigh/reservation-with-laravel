<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Reservation extends Model
{
    public const OCCUPE = ['En attente', 'Confirmée'];

    protected static function booted(): void
    {
        // SQLite ne gère pas ON UPDATE CURRENT_TIMESTAMP comme MySQL.
        static::updating(function (Reservation $reservation) {
            if ($reservation->getConnection()->getDriverName() === 'sqlite') {
                $reservation->attributes['date_modification'] = now()->format('Y-m-d H:i:s.u');
            }
        });
    }

    // La colonne SQL est une DATE. Garder le même format dans MySQL et SQLite.
    public function setDateReservationAttribute($value): void
    {
        $this->attributes['date_reservation'] = $this->asDateTime($value)->toDateString();
    }

    public function modifiable(): bool
    {
        return in_array($this->statut, self::OCCUPE, true)
            && ($this->date_reservation->toDateString().' '.substr($this->heure_debut, 0, 5)) > now()->format('Y-m-d H:i');
    }

    public function version(): string
    {
        return (string) $this->getRawOriginal('date_modification');
    }

    protected $table = 'reservations';

    public $timestamps = false;

    protected $fillable = [
        'objet',
        'salle',
        'participants',
        'date_reservation',
        'heure_debut',
        'heure_fin',
        'equipements',
        'informations',
        'telephone',
    ];

    protected function casts(): array
    {
        return [
            'date_reservation' => 'date',
            'date_creation' => 'datetime',
            'date_modification' => 'datetime',
            'date_facture' => 'date',
            'participants' => 'integer',
            'tarif_15min' => 'decimal:2',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function salleReservee()
    {
        return $this->belongsTo(Salle::class, 'salle', 'nom');
    }

    public function nombreTranches(): int
    {
        $debut = (int) substr($this->heure_debut, 0, 2) * 60 + (int) substr($this->heure_debut, 3, 2);
        $fin = (int) substr($this->heure_fin, 0, 2) * 60 + (int) substr($this->heure_fin, 3, 2);

        return intdiv($fin - $debut, 15);
    }

    public function totalCentimes(): ?int
    {
        // Seule une estimation suit les changements du tarif de la salle.
        $tarif = match ($this->statut) {
            'En attente' => $this->salleReservee?->tarif_15min,
            'Confirmée' => $this->tarif_15min,
            default => null,
        };

        if ($tarif === null) {
            return null;
        }

        // Les deux modèles exposent un tarif décimal à deux chiffres après la virgule.
        return $this->nombreTranches() * (int) str_replace('.', '', $tarif);
    }

    public function justificatif()
    {
        return $this->hasOne(
            Justificatif::class,
            'reservation_id'
        );
    }
}
