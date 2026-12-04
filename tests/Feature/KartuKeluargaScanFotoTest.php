<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\MistrapService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Mockery;
use Tests\TestCase;

class KartuKeluargaScanFotoTest extends TestCase
{
    use RefreshDatabase;

    public function test_scan_foto_extracts_data_via_mistrap(): void
    {
        $user = User::factory()->create(['role' => 'admin_pusat']);

        $extracted = [
            'nomor_kk' => '3171012345678901',
            'kepala_keluarga' => 'BUDI SANTOSO',
            'alamat' => 'JL. CONTOH NO. 1',
            'anggota' => [
                ['nik' => '3171012345678901', 'nama' => 'BUDI SANTOSO', 'hubungan' => 'Kepala Keluarga'],
                ['nik' => '3171012345678902', 'nama' => 'SITI AMINAH', 'hubungan' => 'Istri'],
            ],
        ];

        $mock = Mockery::mock(MistrapService::class);
        $mock->shouldReceive('extractKartuKeluarga')->once()->andReturn($extracted);
        $this->app->instance(MistrapService::class, $mock);

        $response = $this->actingAs($user)->postJson(route('kartu-keluarga.scan-foto'), [
            'photo' => UploadedFile::fake()->image('kk.jpg', 800, 600),
        ]);

        $response->assertOk()
            ->assertJsonPath('data.nomor_kk', '3171012345678901')
            ->assertJsonPath('data.kepala_keluarga', 'BUDI SANTOSO')
            ->assertJsonPath('data.alamat', 'JL. CONTOH NO. 1')
            ->assertJsonCount(2, 'data.anggota');
    }

    public function test_scan_foto_requires_an_image(): void
    {
        $user = User::factory()->create(['role' => 'admin_pusat']);

        $response = $this->actingAs($user)->postJson(route('kartu-keluarga.scan-foto'), []);

        $response->assertStatus(422);
    }

    public function test_scan_foto_requires_auth(): void
    {
        $response = $this->postJson(route('kartu-keluarga.scan-foto'), [
            'photo' => UploadedFile::fake()->image('kk.jpg', 800, 600),
        ]);

        $response->assertUnauthorized();
    }
}
