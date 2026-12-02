<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Data Kartu Keluarga & Dokumen</h2>
            <a href="{{ route('kartu-keluarga.create') }}" class="bg-blue-600 text-white px-4 py-2 rounded-md text-sm hover:bg-blue-700">+ Input Kartu Keluarga</a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            @if(session('success'))
                <div class="mb-4 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded">{{ session('success') }}</div>
            @endif
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead>
                        <tr>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Nomor KK</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Kepala Keluarga</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Kopdes</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Jumlah Anggota</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Foto KK</th>
                            <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 uppercase">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @forelse($kartuKeluargas as $kk)
                            <tr>
                                <td class="px-4 py-3 font-mono font-medium">{{ $kk->nomor_kk }}</td>
                                <td class="px-4 py-3">{{ $kk->kepala_keluarga }}</td>
                                <td class="px-4 py-3 text-sm text-gray-600">{{ $kk->kopdes->name ?? '-' }}</td>
                                <td class="px-4 py-3 text-sm">{{ $kk->anggotaKeluargas->count() }} orang</td>
                                <td class="px-4 py-3 text-sm">
                                    @if($kk->photo_path)
                                        <span class="text-green-600 font-medium">Tersimpan</span>
                                    @else
                                        <span class="text-gray-400">Belum ada</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right space-x-2">
                                    <a href="{{ route('kartu-keluarga.show', $kk) }}" class="text-indigo-600 hover:underline text-sm">Detail & Anggota</a>
                                    <form action="{{ route('kartu-keluarga.destroy', $kk) }}" method="POST" class="inline" onsubmit="return confirm('Hapus KK ini?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="text-red-600 hover:underline text-sm">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-4 py-4 text-center text-gray-500">Belum ada data Kartu Keluarga.</td></tr>
                        @endforelse
                    </tbody>
                </table>
                <div class="mt-4">{{ $kartuKeluargas->links() }}</div>
            </div>
        </div>
    </div>
</x-app-layout>
