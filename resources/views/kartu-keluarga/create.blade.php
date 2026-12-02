<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Input Kartu Keluarga & Upload Foto Dokumen</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <form action="{{ route('kartu-keluarga.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Nomor KK</label>
                            <input type="text" name="nomor_kk" value="{{ old('nomor_kk') }}" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                            @error('nomor_kk') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Kepala Keluarga</label>
                            <input type="text" name="kepala_keluarga" value="{{ old('kepala_keluarga') }}" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                            @error('kepala_keluarga') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    @if(auth()->user()->role !== 'admin_kopdes_daerah')
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Kopdes</label>
                            <select name="kopdes_id" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                                <option value="">-- Pilih Kopdes --</option>
                                @foreach($kopdesList as $k)
                                    <option value="{{ $k->id }}" {{ old('kopdes_id') == $k->id ? 'selected' : '' }}>{{ $k->name }}</option>
                                @endforeach
                            </select>
                            @error('kopdes_id') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                        </div>
                    @endif

                    <div>
                        <label class="block text-sm font-medium text-gray-700">Alamat</label>
                        <textarea name="alamat" rows="2" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">{{ old('alamat') }}</textarea>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700">Foto Dokumen KK (Disimpan di storage/kk/{nomor_kk}/)</label>
                        <input type="file" name="photo" accept="image/*" class="mt-1 block w-full text-sm text-gray-600">
                        @error('photo') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div class="border-t pt-4 mt-4">
                        <div class="flex justify-between items-center mb-2">
                            <h3 class="font-medium text-gray-800">Anggota Keluarga (Data Master Validasi)</h3>
                            <button type="button" onclick="addAnggotaRow()" class="text-sm bg-gray-100 hover:bg-gray-200 px-3 py-1 rounded">+ Tambah Baris</button>
                        </div>
                        <div id="anggota-container" class="space-y-2">
                            <div class="grid grid-cols-3 gap-2">
                                <input type="text" name="anggota_nik[]" placeholder="NIK" class="rounded-md border-gray-300 shadow-sm text-sm">
                                <input type="text" name="anggota_nama[]" placeholder="Nama Lengkap" class="rounded-md border-gray-300 shadow-sm text-sm">
                                <input type="text" name="anggota_hubungan[]" placeholder="Hubungan (mis. Kepala Keluarga)" class="rounded-md border-gray-300 shadow-sm text-sm">
                            </div>
                        </div>
                    </div>

                    <div class="flex justify-end space-x-2 pt-4">
                        <a href="{{ route('kartu-keluarga.index') }}" class="px-4 py-2 bg-gray-200 rounded-md text-sm">Batal</a>
                        <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-md text-sm hover:bg-blue-700">Simpan KK</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        function addAnggotaRow() {
            const container = document.getElementById('anggota-container');
            const div = document.createElement('div');
            div.className = 'grid grid-cols-3 gap-2';
            div.innerHTML = `
                <input type="text" name="anggota_nik[]" placeholder="NIK" class="rounded-md border-gray-300 shadow-sm text-sm">
                <input type="text" name="anggota_nama[]" placeholder="Nama Lengkap" class="rounded-md border-gray-300 shadow-sm text-sm">
                <input type="text" name="anggota_hubungan[]" placeholder="Hubungan (mis. Istri/Anak)" class="rounded-md border-gray-300 shadow-sm text-sm">
            `;
            container.appendChild(div);
        }
    </script>
</x-app-layout>
