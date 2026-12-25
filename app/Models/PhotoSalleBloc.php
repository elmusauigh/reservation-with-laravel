<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PhotoSalleBloc extends Model
{
    protected $table = 'photos_salles_blocs';

    public $timestamps = false;

    public $incrementing = false;

    protected $hidden = [
        'contenu',
    ];

    public function photo()
    {
        return $this->belongsTo(
            PhotoSalle::class,
            'salle_id',
            'salle_id'
        );
    }
}