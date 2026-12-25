<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $table = 'users';

    public $timestamps = false;

    protected $authPasswordName = 'mot_de_passe';

    protected $rememberTokenName = null;

    protected $fillable = [
        'nom',
        'email',
        'mot_de_passe',
    ];

    protected $hidden = [
        'mot_de_passe',
    ];

    protected function casts(): array
    {
        return [
            'mot_de_passe' => 'hashed',
            'is_owner' => 'boolean',
            'date_creation' => 'datetime',
        ];
    }

    public function reservations()
    {
        return $this->hasMany(Reservation::class, 'user_id');
    }
}