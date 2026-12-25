<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Salle extends Model
{
    public const EQUIPEMENTS = ['Wi-Fi', 'Écran', 'Vidéoprojecteur', 'Tableau blanc', 'Visioconférence'];

    public function listeEquipements(): array
    {
        return $this->equipements ? array_map('trim', explode('·', $this->equipements)) : [];
    }

    public function facturerConfirmations(): void
    {
        if ($this->tarif_15min !== null) {
            $this->reservations()->where('statut', 'Confirmée')->whereNull('tarif_15min')
                ->update([
                    'tarif_15min' => $this->tarif_15min,
                    'salle_facturee' => $this->nom,
                    'date_facture' => now()->toDateString(),
                ]);
        }
    }

    protected $table = 'salles';

    public $timestamps = false;

    protected $fillable = [
        'nom',
        'capacite',
        'tarif_15min',
        'active',
        'equipements',
        'description',
    ];

    protected function casts(): array
    {
        return [
            'active' => 'boolean',
            'capacite' => 'integer',
            'tarif_15min' => 'decimal:2',
        ];
    }

    public function reservations()
    {
        return $this->hasMany(Reservation::class, 'salle', 'nom');
    }

    public function photo()
    {
        return $this->hasOne(PhotoSalle::class, 'salle_id');
    }
}
