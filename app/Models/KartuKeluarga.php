<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KartuKeluarga extends Model
{
    protected $fillable = ['nomor_kk', 'kepala_keluarga', 'alamat', 'kopdes_id', 'photo_path'];

    public function kopdes()
    {
        return $this->belongsTo(Kopdes::class);
    }

    public function anggotaKeluargas()
    {
        return $this->hasMany(AnggotaKeluarga::class);
    }

    public function pembelianBeras()
    {
        return $this->hasMany(PembelianBeras::class);
    }
}
