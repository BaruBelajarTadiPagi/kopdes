<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AnggotaKeluarga extends Model
{
    protected $fillable = ['kartu_keluarga_id', 'nik', 'nama', 'hubungan'];

    public function kartuKeluarga()
    {
        return $this->belongsTo(KartuKeluarga::class);
    }

    public function pembelianBeras()
    {
        return $this->hasMany(PembelianBeras::class);
    }
}
