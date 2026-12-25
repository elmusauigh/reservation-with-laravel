<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PhotoSalle extends Model
{
    protected $table = 'photos_salles';

    protected $primaryKey = 'salle_id';

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = [
        'salle_id',
        'mime',
        'contenu',
    ];

    protected $hidden = [
        'contenu',
    ];

    public function salle()
    {
        return $this->belongsTo(Salle::class, 'salle_id');
    }

    public function blocs()
    {
        return $this->hasMany(
            PhotoSalleBloc::class,
            'salle_id',
            'salle_id'
        )->orderBy('position_bloc');
    }
}
