<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Input Kartu Keluarga & Upload Foto Dokumen</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                {{-- AI scan: generate data from foto KK --}}
                <div class="mb-6 rounded-lg border border-blue-200 bg-blue-50 p-4">
                    <h3 class="font-medium text-gray-800 mb-1">Generate Data dari Foto KK (AI)</h3>
                    <p class="text-sm text-gray-600 mb-3">Ambil foto dengan kamera atau pilih foto dari folder, lalu sistem akan mengisi otomatis Nomor KK, Kepala Keluarga, Alamat, dan daftar Anggota Keluarga. Periksa kembali data sebelum menyimpan.</p>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mb-3">
                        <div class="rounded-md border border-gray-200 bg-white p-3">
                            <label class="block text-sm font-medium text-gray-700 mb-1">Dari Folder</label>
                            <input type="file" id="kk-scan-photo" accept="image/jpeg,image/png,image/jpg,image/webp" class="block w-full text-sm text-gray-600">
                        </div>
                        <div class="rounded-md border border-gray-200 bg-white p-3">
                            <label class="block text-sm font-medium text-gray-700 mb-1">Kamera</label>
                            <button type="button" id="kk-cam-open" class="px-3 py-2 bg-gray-800 text-white rounded-md text-sm hover:bg-gray-900 w-full sm:w-auto">Buka Kamera</button>
                            <div id="kk-cam-wrap" class="hidden mt-2 space-y-2">
                                <video id="kk-cam-video" autoplay playsinline muted class="w-full max-h-56 rounded-md bg-black"></video>
                                <div class="flex gap-2">
                                    <button type="button" id="kk-cam-capture" class="px-3 py-1 bg-blue-600 text-white rounded-md text-sm hover:bg-blue-700">Ambil Foto</button>
                                    <button type="button" id="kk-cam-close" class="px-3 py-1 bg-gray-200 rounded-md text-sm hover:bg-gray-300">Tutup Kamera</button>
                                </div>
                            </div>
                            <canvas id="kk-cam-canvas" class="hidden"></canvas>
                        </div>
                    </div>

                    <div id="kk-scan-preview-wrap" class="hidden mb-3">
                        <p class="text-xs text-gray-500 mb-1">Foto terpilih:</p>
                        <img id="kk-scan-preview" alt="Preview foto KK" class="max-h-56 rounded-md border bg-white">
                    </div>

                    <div class="flex justify-end">
                        <button type="button" id="kk-scan-btn" class="px-4 py-2 bg-blue-600 text-white rounded-md text-sm hover:bg-blue-700 disabled:opacity-50">Scan Foto &amp; Isi Otomatis</button>
                    </div>

                    <p id="kk-scan-status" class="text-sm mt-2 hidden"></p>
                    <div id="kk-scan-warning" class="hidden mt-2 rounded-md border border-yellow-300 bg-yellow-50 px-3 py-2 text-sm text-yellow-800"></div>
                </div>

                <form id="kk-form" action="{{ route('kartu-keluarga.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Nomor KK</label>
                            <input type="text" name="nomor_kk" id="nomor_kk" value="{{ old('nomor_kk') }}" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                            @error('nomor_kk') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Kepala Keluarga</label>
                            <input type="text" name="kepala_keluarga" id="kepala_keluarga" value="{{ old('kepala_keluarga') }}" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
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
                        <textarea name="alamat" id="alamat" rows="2" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">{{ old('alamat') }}</textarea>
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
        function addAnggotaRow(nik, nama, hubungan) {
            const container = document.getElementById('anggota-container');
            const div = document.createElement('div');
            div.className = 'grid grid-cols-3 gap-2';
            div.innerHTML = `
                <input type="text" name="anggota_nik[]" placeholder="NIK" class="rounded-md border-gray-300 shadow-sm text-sm">
                <input type="text" name="anggota_nama[]" placeholder="Nama Lengkap" class="rounded-md border-gray-300 shadow-sm text-sm">
                <input type="text" name="anggota_hubungan[]" placeholder="Hubungan (mis. Istri/Anak)" class="rounded-md border-gray-300 shadow-sm text-sm">
            `;
            // Avoid injecting values through innerHTML; set them as properties.
            const inputs = div.querySelectorAll('input');
            inputs[0].value = nik || '';
            inputs[1].value = nama || '';
            inputs[2].value = hubungan || '';
            container.appendChild(div);
        }

        function setKkStatus(message, type) {
            const el = document.getElementById('kk-scan-status');
            el.textContent = message;
            el.className = 'text-sm mt-2 ' + (type === 'error' ? 'text-red-600' : 'text-green-600');
            el.classList.remove('hidden');
        }

        function setKkWarning(message) {
            const el = document.getElementById('kk-scan-warning');
            if (!message) {
                el.classList.add('hidden');
                el.textContent = '';
                return;
            }
            el.textContent = message;
            el.classList.remove('hidden');
        }

        // ---- Photo source handling ----
        let currentScanFile = null;
        const BLUR_THRESHOLD = 100; // Laplacian variance below this = likely blurry

        function setScanFile(file, previewUrl) {
            currentScanFile = file || null;
            const wrap = document.getElementById('kk-scan-preview-wrap');
            const img = document.getElementById('kk-scan-preview');
            if (file) {
                img.src = previewUrl || URL.createObjectURL(file);
                wrap.classList.remove('hidden');
            } else {
                wrap.classList.add('hidden');
                img.removeAttribute('src');
            }
        }

        document.getElementById('kk-scan-photo').addEventListener('change', async function () {
            const file = this.files && this.files[0];
            setKkWarning(null);
            if (!file) { setScanFile(null); return; }
            setScanFile(file);
            const score = await blurScoreFromFile(file);
            if (score !== null && score < BLUR_THRESHOLD) {
                setKkWarning('Peringatan: foto dari folder tampak kurang jelas / blur (skor ' + Math.round(score) + '). Disarankan ambil ulang agar data terbaca dengan akurat.');
            }
        });

        // ---- Camera ----
        let camStream = null;

        async function openCamera() {
            setKkWarning(null);
            if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                setKkStatus('Kamera tidak didukung di browser ini.', 'error');
                return;
            }
            if (!window.isSecureContext) {
                setKkStatus('Kamera membutuhkan koneksi aman (HTTPS atau localhost).', 'error');
                return;
            }
            try {
                camStream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' }, audio: false });
                const video = document.getElementById('kk-cam-video');
                video.srcObject = camStream;
                document.getElementById('kk-cam-wrap').classList.remove('hidden');
            } catch (err) {
                setKkStatus('Tidak bisa mengakses kamera: ' + (err.message || err.name || 'izin ditolak'), 'error');
            }
        }

        function closeCamera() {
            if (camStream) { camStream.getTracks().forEach(function (t) { t.stop(); }); camStream = null; }
            const video = document.getElementById('kk-cam-video');
            video.srcObject = null;
            document.getElementById('kk-cam-wrap').classList.add('hidden');
        }

        async function captureFromCamera() {
            const video = document.getElementById('kk-cam-video');
            const canvas = document.getElementById('kk-cam-canvas');
            const w = video.videoWidth || 1280;
            const h = video.videoHeight || 720;
            canvas.width = w; canvas.height = h;
            const ctx = canvas.getContext('2d');
            ctx.drawImage(video, 0, 0, w, h);

            const score = laplacianVarianceFromCanvas(canvas);
            setKkWarning(null);
            if (score < BLUR_THRESHOLD) {
                setKkWarning('Peringatan: foto dari kamera tampak kurang jelas / blur (skor ' + Math.round(score) + '). Disarankan ambil ulang dengan pencahayaan cukup dan tanpa gerakan.');
            }

            await new Promise(function (resolve) {
                canvas.toBlob(function (blob) {
                    if (blob) {
                        const file = new File([blob], 'kamera-' + Date.now() + '.jpg', { type: 'image/jpeg' });
                        setScanFile(file, canvas.toDataURL('image/jpeg', 0.92));
                    }
                    resolve();
                }, 'image/jpeg', 0.92);
            });
        }

        document.getElementById('kk-cam-open').addEventListener('click', openCamera);
        document.getElementById('kk-cam-close').addEventListener('click', closeCamera);
        document.getElementById('kk-cam-capture').addEventListener('click', captureFromCamera);

        // ---- Blur detection (Laplacian variance on grayscale) ----
        function laplacianVarianceFromCanvas(srcCanvas) {
            const MAX = 512;
            let w = srcCanvas.width, h = srcCanvas.height;
            const scale = Math.min(1, MAX / Math.max(w, h));
            const cw = Math.max(3, Math.round(w * scale));
            const ch = Math.max(3, Math.round(h * scale));
            const c = document.createElement('canvas');
            c.width = cw; c.height = ch;
            const ctx = c.getContext('2d');
            ctx.drawImage(srcCanvas, 0, 0, cw, ch);
            const data = ctx.getImageData(0, 0, cw, ch).data;
            const g = new Float32Array(cw * ch);
            for (let i = 0; i < cw * ch; i++) {
                g[i] = data[i * 4] * 0.299 + data[i * 4 + 1] * 0.587 + data[i * 4 + 2] * 0.114;
            }
            let sum = 0, sumSq = 0, n = 0;
            for (let y = 1; y < ch - 1; y++) {
                for (let x = 1; x < cw - 1; x++) {
                    const idx = y * cw + x;
                    const lap = g[idx - cw] + g[idx + cw] + g[idx - 1] + g[idx + 1] - 4 * g[idx];
                    sum += lap; sumSq += lap * lap; n++;
                }
            }
            if (n === 0) return 0;
            const mean = sum / n;
            return sumSq / n - mean * mean;
        }

        function blurScoreFromFile(file) {
            return new Promise(function (resolve) {
                const img = new Image();
                const url = URL.createObjectURL(file);
                img.onload = function () {
                    try {
                        const c = document.createElement('canvas');
                        c.width = img.naturalWidth; c.height = img.naturalHeight;
                        c.getContext('2d').drawImage(img, 0, 0);
                        const score = laplacianVarianceFromCanvas(c);
                        URL.revokeObjectURL(url);
                        resolve(score);
                    } catch (e) { URL.revokeObjectURL(url); resolve(null); }
                };
                img.onerror = function () { URL.revokeObjectURL(url); resolve(null); };
                img.src = url;
            });
        }

        // ---- Scan ----
        document.getElementById('kk-scan-btn').addEventListener('click', async function () {
            const btn = document.getElementById('kk-scan-btn');
            const file = currentScanFile;

            if (!file) {
                setKkStatus('Pilih foto dari folder atau ambil foto dengan kamera terlebih dahulu.', 'error');
                return;
            }

            btn.disabled = true;
            setKkStatus('Memproses foto dengan AI...', 'success');

            try {
                const formData = new FormData();
                formData.append('photo', file);
                formData.append('_token', document.querySelector('#kk-form input[name="_token"]').value);

                const response = await fetch(@json(route('kartu-keluarga.scan-foto')), {
                    method: 'POST',
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    body: formData,
                });

                const payload = await response.json().catch(function () { return {}; });

                if (!response.ok) {
                    throw new Error(payload.message || 'Gagal memproses foto.');
                }

                const data = payload.data || {};

                if (data.nomor_kk) document.getElementById('nomor_kk').value = data.nomor_kk;
                if (data.kepala_keluarga) document.getElementById('kepala_keluarga').value = data.kepala_keluarga;
                if (data.alamat) document.getElementById('alamat').value = data.alamat;

                const container = document.getElementById('anggota-container');
                const anggota = Array.isArray(data.anggota) ? data.anggota : [];

                if (anggota.length > 0) {
                    container.innerHTML = '';
                    anggota.forEach(function (a) {
                        addAnggotaRow(a.nik, a.nama, a.hubungan);
                    });
                }

                // If kepala keluarga is known but not in anggota list, keep first row prefilled check
                setKkStatus(payload.message || 'Data berhasil diekstrak. Periksa kembali sebelum menyimpan.', 'success');

                // Server-side AI quality notification for unclear / blurry photos
                const quality = data.quality || null;
                if (quality && (quality.kurang_jelas || quality.jelas === false)) {
                    const alasan = quality.alasan ? (' ' + quality.alasan) : '';
                    setKkWarning('Peringatan: foto kurang jelas / blur.' + alasan + ' Hasil ekstraksi mungkin tidak akurat; silakan ambil ulang foto yang lebih jelas dan periksa data.');
                }
            } catch (err) {
                setKkStatus(err.message || 'Gagal memproses foto.', 'error');
            } finally {
                btn.disabled = false;
            }
        });
    </script>
</x-app-layout>
