<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Justificatif extends Model
{
    protected $table = 'justificatifs';

    protected $primaryKey = 'reservation_id';

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = [
        'reservation_id',
        'id_carte',
        'mime',
        'contenu',
    ];

    protected $hidden = [
        'id_carte',
        'contenu',
    ];

    public static function duClient(int $clientId): Builder
    {
        return static::query()
            ->whereIn('reservation_id', Reservation::select('id')->where('user_id', $clientId))
            ->where('id_carte', '<>', '')
            ->whereIn('mime', ['image/jpeg', 'image/png', 'application/pdf'])
            ->whereRaw('length(contenu) > 0')
            ->orderByDesc('reservation_id');
    }

    // Dans la transaction de réservation, garder une copie indépendante des pièces précédentes.
    public static function reutiliserPour(Reservation $demande): bool
    {
        $source = static::duClient($demande->user_id)->lockForUpdate()->first(['reservation_id']);
        if (!$source) {
            return false;
        }

        foreach ([
            'justificatifs' => ['id_carte', 'mime', 'contenu'],
            'justificatifs_blocs' => ['position_bloc', 'contenu'],
        ] as $table => $colonnes) {
            $copie = DB::table($table)->selectRaw('? as reservation_id', [$demande->id])
                ->addSelect($colonnes)->where('reservation_id', $source->reservation_id);
            DB::table($table)->insertUsing(['reservation_id', ...$colonnes], $copie);
        }
        return true;
    }

    public function reservation()
    {
        return $this->belongsTo(
            Reservation::class,
            'reservation_id'
        );
    }

    public function blocs()
    {
        return $this->hasMany(
            JustificatifBloc::class,
            'reservation_id',
            'reservation_id'
        )->orderBy('position_bloc');
    }
}
