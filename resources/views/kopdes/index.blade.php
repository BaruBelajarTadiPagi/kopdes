<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Data Kopdes & Lokasi Maps</h2>
            <a href="{{ route('kopdes.create') }}" class="bg-blue-600 text-white px-4 py-2 rounded-md text-sm hover:bg-blue-700">+ Tambah Kopdes</a>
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
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Nama Kopdes</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Alamat</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Koordinat (Lat, Lng)</th>
                            <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 uppercase">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @forelse($kopdes as $item)
                            <tr>
                                <td class="px-4 py-3 font-medium">{{ $item->name }}</td>
                                <td class="px-4 py-3 text-sm text-gray-600">{{ $item->address ?? '-' }}</td>
                                <td class="px-4 py-3 text-sm text-gray-600">
                                    @if($item->latitude && $item->longitude)
                                        {{ $item->latitude }}, {{ $item->longitude }}
                                    @else
                                        -
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right space-x-2">
                                    <a href="{{ route('kopdes.edit', $item) }}" class="text-indigo-600 hover:underline text-sm">Edit</a>
                                    <form action="{{ route('kopdes.destroy', $item) }}" method="POST" class="inline" onsubmit="return confirm('Hapus Kopdes ini?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="text-red-600 hover:underline text-sm">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-4 py-4 text-center text-gray-500">Belum ada data Kopdes.</td></tr>
                        @endforelse
                    </tbody>
                </table>
                <div class="mt-4">{{ $kopdes->links() }}</div>
            </div>
        </div>
    </div>
</x-app-layout>
