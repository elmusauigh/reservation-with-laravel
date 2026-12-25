<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JustificatifBloc extends Model
{
    protected $table = 'justificatifs_blocs';

    public $timestamps = false;

    public $incrementing = false;

    protected $hidden = [
        'contenu',
    ];

    public function justificatif()
    {
        return $this->belongsTo(
            Justificatif::class,
            'reservation_id',
            'reservation_id'
        );
    }
}