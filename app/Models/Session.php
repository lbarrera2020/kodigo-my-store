<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Session extends Model
{
    protected $table = 'user_sessions';
    protected $fillable = [
        'user_id',
        'ip_address',
        'country',
        'city',
        'latitude',
        'longitude'
    ];

    /** Obtener el usuario asociado a la sesión */
    /* Un usuario puede tener muchas sesiones */
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
