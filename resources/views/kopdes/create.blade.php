<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Tambah Kopdes & Pilih Lokasi Maps</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <form action="{{ route('kopdes.store') }}" method="POST" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Nama Kopdes</label>
                        <input type="text" name="name" value="{{ old('name') }}" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                        @error('name') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Alamat</label>
                        <textarea name="address" rows="2" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">{{ old('address') }}</textarea>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Latitude</label>
                            <input type="text" id="latitude" name="latitude" value="{{ old('latitude', '-6.200000') }}" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Longitude</label>
                            <input type="text" id="longitude" name="longitude" value="{{ old('longitude', '106.816666') }}" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Pilih Lokasi di Google Maps (Klik pada peta)</label>
                        <div id="map" class="w-full h-80 rounded-md border border-gray-300 bg-gray-100 flex items-center justify-center text-gray-500 text-sm">
                            Memuat Google Maps... (Pastikan GOOGLE_MAPS_API_KEY di .env sudah diisi)
                        </div>
                    </div>

                    <div class="flex justify-end space-x-2 pt-4">
                        <a href="{{ route('kopdes.index') }}" class="px-4 py-2 bg-gray-200 rounded-md text-sm">Batal</a>
                        <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-md text-sm hover:bg-blue-700">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        function initMap() {
            const lat = parseFloat(document.getElementById('latitude').value) || -6.200000;
            const lng = parseFloat(document.getElementById('longitude').value) || 106.816666;
            const pos = { lat: lat, lng: lng };
            const map = new google.maps.Map(document.getElementById('map'), {
                center: pos,
                zoom: 13
            });
            let marker = new google.maps.Marker({ position: pos, map: map, draggable: true });

            map.addListener('click', (e) => {
                marker.setPosition(e.latLng);
                document.getElementById('latitude').value = e.latLng.lat().toFixed(8);
                document.getElementById('longitude').value = e.latLng.lng().toFixed(8);
            });
            marker.addListener('dragend', (e) => {
                document.getElementById('latitude').value = e.latLng.lat().toFixed(8);
                document.getElementById('longitude').value = e.latLng.lng().toFixed(8);
            });
        }
    </script>
    <script async defer src="https://maps.googleapis.com/maps/api/js?key={{ env('GOOGLE_MAPS_API_KEY') }}&callback=initMap"></script>
</x-app-layout>
