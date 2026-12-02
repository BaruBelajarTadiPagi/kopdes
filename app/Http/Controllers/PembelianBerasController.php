<?php

namespace App\Http\Controllers;

use App\Models\AnggotaKeluarga;
use App\Models\KartuKeluarga;
use App\Models\PembelianBeras;
use App\Services\BerasQuotaService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class PembelianBerasController extends Controller
{
    public function __construct(protected BerasQuotaService $quotaService)
    {
    }

    public function index(Request $request)
    {
        $user = auth()->user();
        $query = PembelianBeras::with(['kartuKeluarga', 'anggotaKeluarga', 'user'])->latest();

        if ($user->role === 'admin_kopdes_daerah' && $user->kopdes_id) {
            $query->whereHas('kartuKeluarga', fn ($q) => $q->where('kopdes_id', $user->kopdes_id));
        }

        $pembelianList = $query->paginate(15);

        $kkQuery = KartuKeluarga::with('anggotaKeluargas')->orderBy('nomor_kk');
        if ($user->role === 'admin_kopdes_daerah' && $user->kopdes_id) {
            $kkQuery->where('kopdes_id', $user->kopdes_id);
        }
        $kartuKeluargas = $kkQuery->get();

        $selectedKk = null;
        $quotaStatus = null;
        if ($request->filled('kartu_keluarga_id')) {
            $selectedKk = KartuKeluarga::with('anggotaKeluargas')->find($request->kartu_keluarga_id);
            if ($selectedKk) {
                $quotaStatus = $this->quotaService->getQuotaStatus($selectedKk);
            }
        }

        return view('beras.index', compact('pembelianList', 'kartuKeluargas', 'selectedKk', 'quotaStatus'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'kartu_keluarga_id' => 'required|exists:kartu_keluargas,id',
            'nama_anggota' => 'required|string|max:255',
        ]);

        $kk = KartuKeluarga::findOrFail($validated['kartu_keluarga_id']);

        // Validasi anggota keluarga harus terdaftar di KK tersebut
        $anggota = AnggotaKeluarga::where('kartu_keluarga_id', $kk->id)
            ->whereRaw('LOWER(nama) = ?', [strtolower(trim($validated['nama_anggota']))])
            ->first();

        if (!$anggota) {
            return back()
                ->withErrors(['nama_anggota' => 'Nama anggota keluarga tidak ditemukan/tidak valid pada Kartu Keluarga ini.'])
                ->withInput();
        }

        $quotaStatus = $this->quotaService->getQuotaStatus($kk);

        if (!$quotaStatus['eligible_target_week']) {
            return back()
                ->withErrors(['kartu_keluarga_id' => 'Kuota minggu ini dan minggu depan untuk KK ini sudah habis (maksimal 2x per minggu).'])
                ->withInput();
        }

        PembelianBeras::create([
            'kartu_keluarga_id' => $kk->id,
            'anggota_keluarga_id' => $anggota->id,
            'user_id' => auth()->id(),
            'minggu_kuota' => $quotaStatus['eligible_target_week'],
            'tanggal_pembelian' => Carbon::today(),
            'jumlah' => 1,
        ]);

        $isNextWeek = $quotaStatus['eligible_target_week'] === $quotaStatus['next_week'];
        $msg = $isNextWeek
            ? 'Pembelian beras berhasil dicatat menggunakan jatah MINGGU DEPAN (' . $quotaStatus['eligible_target_week'] . ').'
            : 'Pembelian beras berhasil dicatat untuk minggu ini (' . $quotaStatus['eligible_target_week'] . ').';

        return redirect()->route('beras.index', ['kartu_keluarga_id' => $kk->id])->with('success', $msg);
    }
}
