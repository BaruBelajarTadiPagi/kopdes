<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Kopdes extends Model
{
    protected $fillable = ['name', 'address', 'latitude', 'longitude'];

    public function users()
    {
        return $this->hasMany(User::class);
    }

    public function kartuKeluargas()
    {
        return $this->hasMany(KartuKeluarga::class);
    }
}
