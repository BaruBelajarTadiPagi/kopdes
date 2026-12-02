<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PembelianBeras extends Model
{
    protected $table = 'pembelian_beras';

    protected $fillable = [
        'kartu_keluarga_id',
        'anggota_keluarga_id',
        'user_id',
        'minggu_kuota',
        'tanggal_pembelian',
        'jumlah',
    ];

    protected $casts = [
        'tanggal_pembelian' => 'date',
    ];

    public function kartuKeluarga()
    {
        return $this->belongsTo(KartuKeluarga::class);
    }

    public function anggotaKeluarga()
    {
        return $this->belongsTo(AnggotaKeluarga::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
