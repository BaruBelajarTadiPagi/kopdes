<?php

namespace App\Http\Controllers;

use App\Models\AnggotaKeluarga;
use App\Models\KartuKeluarga;
use App\Models\Kopdes;
use App\Services\MistrapService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class KartuKeluargaController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $query = KartuKeluarga::with(['kopdes', 'anggotaKeluargas'])->latest();

        if ($user->role === 'admin_kopdes_daerah' && $user->kopdes_id) {
            $query->where('kopdes_id', $user->kopdes_id);
        }

        $kartuKeluargas = $query->paginate(10);

        return view('kartu-keluarga.index', compact('kartuKeluargas'));
    }

    public function create()
    {
        $kopdesList = Kopdes::orderBy('name')->get();

        return view('kartu-keluarga.create', compact('kopdesList'));
    }

    /**
     * Scan a photo of a Kartu Keluarga document and extract data via the AI vision model.
     */
    public function scanFoto(Request $request, MistrapService $mistrap)
    {
        $request->validate([
            'photo' => 'required|image|mimes:jpeg,png,jpg,webp|max:5120',
        ]);

        try {
            $data = $mistrap->extractKartuKeluarga($request->file('photo'));
        } catch (\Throwable $e) {
            return response()->json([
                'message' => 'Gagal mengekstrak data dari foto: '.$e->getMessage(),
            ], 422);
        }

        return response()->json([
            'message' => 'Data berhasil diekstrak dari foto.',
            'data' => $data,
        ]);
    }

    public function store(Request $request)
    {
        $user = auth()->user();
        $validated = $request->validate([
            'nomor_kk' => 'required|string|max:30|unique:kartu_keluargas,nomor_kk',
            'kepala_keluarga' => 'required|string|max:255',
            'alamat' => 'nullable|string',
            'kopdes_id' => $user->role === 'admin_kopdes_daerah' ? 'nullable' : 'required|exists:kopdes,id',
            'photo' => 'nullable|image|mimes:jpeg,png,jpg|max:5120',
            'anggota_nama' => 'nullable|array',
            'anggota_nama.*' => 'nullable|string|max:255',
            'anggota_nik' => 'nullable|array',
            'anggota_nik.*' => 'nullable|string|max:30',
            'anggota_hubungan' => 'nullable|array',
            'anggota_hubungan.*' => 'nullable|string|max:100',
        ]);

        $kopdesId = $user->role === 'admin_kopdes_daerah' ? $user->kopdes_id : $validated['kopdes_id'];
        if (! $kopdesId) {
            return back()->withErrors(['kopdes_id' => 'User belum terhubung ke Kopdes manapun.'])->withInput();
        }

        $photoPath = null;
        if ($request->hasFile('photo')) {
            $file = $request->file('photo');
            $filename = time().'_'.preg_replace('/[^a-zA-Z0-9._-]/', '_', $file->getClientOriginalName());
            $photoPath = $file->storeAs('kk/'.$validated['nomor_kk'], $filename, 'public');
        }

        $kk = KartuKeluarga::create([
            'nomor_kk' => $validated['nomor_kk'],
            'kepala_keluarga' => $validated['kepala_keluarga'],
            'alamat' => $validated['alamat'] ?? null,
            'kopdes_id' => $kopdesId,
            'photo_path' => $photoPath,
        ]);

        // Save initial family members if provided
        if (! empty($validated['anggota_nama'])) {
            foreach ($validated['anggota_nama'] as $idx => $nama) {
                $nik = $validated['anggota_nik'][$idx] ?? null;
                $hubungan = $validated['anggota_hubungan'][$idx] ?? 'Anggota Keluarga';
                if (! empty($nama) && ! empty($nik)) {
                    AnggotaKeluarga::create([
                        'kartu_keluarga_id' => $kk->id,
                        'nik' => $nik,
                        'nama' => $nama,
                        'hubungan' => $hubungan,
                    ]);
                }
            }
        }

        return redirect()->route('kartu-keluarga.show', $kk)->with('success', 'Kartu Keluarga berhasil disimpan.');
    }

    public function show(KartuKeluarga $kartuKeluarga)
    {
        $kartuKeluarga->load(['kopdes', 'anggotaKeluargas']);

        return view('kartu-keluarga.show', compact('kartuKeluarga'));
    }

    public function storeAnggota(Request $request, KartuKeluarga $kartuKeluarga)
    {
        $validated = $request->validate([
            'nik' => 'required|string|max:30|unique:anggota_keluargas,nik',
            'nama' => 'required|string|max:255',
            'hubungan' => 'required|string|max:100',
        ]);

        $kartuKeluarga->anggotaKeluargas()->create($validated);

        return back()->with('success', 'Anggota keluarga berhasil ditambahkan.');
    }

    public function destroyAnggota(KartuKeluarga $kartuKeluarga, AnggotaKeluarga $anggota)
    {
        if ($anggota->kartu_keluarga_id !== $kartuKeluarga->id) {
            abort(404);
        }
        $anggota->delete();

        return back()->with('success', 'Anggota keluarga berhasil dihapus.');
    }

    public function destroy(KartuKeluarga $kartuKeluarga)
    {
        if ($kartuKeluarga->photo_path) {
            Storage::disk('public')->delete($kartuKeluarga->photo_path);
        }
        $kartuKeluarga->delete();

        return redirect()->route('kartu-keluarga.index')->with('success', 'Kartu Keluarga berhasil dihapus.');
    }
}
