<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Detail KK: {{ $kartuKeluarga->nomor_kk }}</h2>
            <a href="{{ route('kartu-keluarga.index') }}" class="text-sm text-gray-600 hover:underline">&larr; Kembali</a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-6xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if(session('success'))
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded">{{ session('success') }}</div>
            @endif

            <div class="bg-white shadow-sm sm:rounded-lg p-6 grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <h3 class="font-semibold text-lg mb-3">Informasi Kartu Keluarga</h3>
                    <dl class="space-y-2 text-sm">
                        <div><dt class="text-gray-500">Nomor KK</dt><dd class="font-mono font-medium">{{ $kartuKeluarga->nomor_kk }}</dd></div>
                        <div><dt class="text-gray-500">Kepala Keluarga</dt><dd class="font-medium">{{ $kartuKeluarga->kepala_keluarga }}</dd></div>
                        <div><dt class="text-gray-500">Kopdes</dt><dd>{{ $kartuKeluarga->kopdes->name ?? '-' }}</dd></div>
                        <div><dt class="text-gray-500">Alamat</dt><dd>{{ $kartuKeluarga->alamat ?? '-' }}</dd></div>
                    </dl>
                </div>
                <div>
                    <h3 class="font-semibold text-lg mb-3">Foto Dokumen KK</h3>
                    @if($kartuKeluarga->photo_path)
                        <img src="{{ asset('storage/' . $kartuKeluarga->photo_path) }}" alt="Foto KK" class="max-h-64 rounded border">
                        <p class="text-xs text-gray-500 mt-1">Path: storage/{{ $kartuKeluarga->photo_path }}</p>
                    @else
                        <p class="text-sm text-gray-500">Belum ada foto dokumen yang diupload.</p>
                    @endif
                </div>
            </div>

            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <h3 class="font-semibold text-lg mb-4">Daftar Anggota Keluarga (Data Master Validasi Beras)</h3>
                <table class="min-w-full divide-y divide-gray-200 mb-6">
                    <thead>
                        <tr>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">NIK</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Nama</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Hubungan</th>
                            <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 uppercase">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @forelse($kartuKeluarga->anggotaKeluargas as $anggota)
                            <tr>
                                <td class="px-4 py-2 font-mono text-sm">{{ $anggota->nik }}</td>
                                <td class="px-4 py-2 font-medium">{{ $anggota->nama }}</td>
                                <td class="px-4 py-2 text-sm text-gray-600">{{ $anggota->hubungan }}</td>
                                <td class="px-4 py-2 text-right">
                                    <form action="{{ route('kartu-keluarga.anggota.destroy', [$kartuKeluarga, $anggota]) }}" method="POST" onsubmit="return confirm('Hapus anggota ini?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="text-red-600 hover:underline text-sm">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-4 py-3 text-center text-gray-500 text-sm">Belum ada anggota keluarga.</td></tr>
                        @endforelse
                    </tbody>
                </table>

                <form action="{{ route('kartu-keluarga.anggota.store', $kartuKeluarga) }}" method="POST" class="border-t pt-4">
                    @csrf
                    <h4 class="font-medium text-sm mb-2">Tambah Anggota Keluarga</h4>
                    <div class="grid grid-cols-1 md:grid-cols-4 gap-2">
                        <input type="text" name="nik" placeholder="NIK" required class="rounded-md border-gray-300 shadow-sm text-sm">
                        <input type="text" name="nama" placeholder="Nama Lengkap" required class="rounded-md border-gray-300 shadow-sm text-sm">
                        <input type="text" name="hubungan" placeholder="Hubungan (mis. Anak)" required class="rounded-md border-gray-300 shadow-sm text-sm">
                        <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded-md text-sm hover:bg-blue-700">+ Tambah</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
