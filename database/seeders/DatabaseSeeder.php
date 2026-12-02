<?php

namespace Database\Seeders;

use App\Models\AnggotaKeluarga;
use App\Models\KartuKeluarga;
use App\Models\Kopdes;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $kopdes = Kopdes::create([
            'name' => 'Kopdes Contoh Daerah',
            'address' => 'Jl. Merdeka No. 1, Contoh Daerah',
            'latitude' => -6.200000,
            'longitude' => 106.816666,
        ]);

        User::create([
            'name' => 'Developer',
            'email' => 'developer@kopdes.test',
            'password' => Hash::make('password'),
            'role' => 'developer',
        ]);

        User::create([
            'name' => 'Admin Pusat',
            'email' => 'pusat@kopdes.test',
            'password' => Hash::make('password'),
            'role' => 'admin_pusat',
        ]);

        User::create([
            'name' => 'Admin Kopdes Daerah',
            'email' => 'daerah@kopdes.test',
            'password' => Hash::make('password'),
            'role' => 'admin_kopdes_daerah',
            'kopdes_id' => $kopdes->id,
        ]);

        $kk = KartuKeluarga::create([
            'nomor_kk' => '3201010101010001',
            'kepala_keluarga' => 'Budi Santoso',
            'alamat' => 'RT 01 RW 02, Desa Contoh',
            'kopdes_id' => $kopdes->id,
        ]);

        AnggotaKeluarga::create([
            'kartu_keluarga_id' => $kk->id,
            'nik' => '3201010101010001',
            'nama' => 'Budi Santoso',
            'hubungan' => 'Kepala Keluarga',
        ]);

        AnggotaKeluarga::create([
            'kartu_keluarga_id' => $kk->id,
            'nik' => '3201010101010002',
            'nama' => 'Siti Aminah',
            'hubungan' => 'Istri',
        ]);
    }
}
