<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Menu Beras - Pembelian & Cek Kuota Mingguan</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if(session('success'))
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded">{{ session('success') }}</div>
            @endif
            @if($errors->any())
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded">
                    <ul class="list-disc list-inside text-sm">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- Form Input Pembelian -->
                <div class="bg-white shadow-sm sm:rounded-lg p-6">
                    <h3 class="font-semibold text-lg mb-4">Input Pembelian Beras</h3>

                    <form method="GET" action="{{ route('beras.index') }}" class="mb-4">
                        <label class="block text-sm font-medium text-gray-700">1. Pilih Kartu Keluarga (KK)</label>
                        <select name="kartu_keluarga_id" onchange="this.form.submit()" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                            <option value="">-- Pilih Nomor KK --</option>
                            @foreach($kartuKeluargas as $kk)
                                <option value="{{ $kk->id }}" {{ request('kartu_keluarga_id') == $kk->id ? 'selected' : '' }}>
                                    {{ $kk->nomor_kk }} - {{ $kk->kepala_keluarga }}
                                </option>
                            @endforeach
                        </select>
                    </form>

                    @if($selectedKk && $quotaStatus)
                        <form method="POST" action="{{ route('beras.store') }}" class="space-y-4 border-t pt-4">
                            @csrf
                            <input type="hidden" name="kartu_keluarga_id" value="{{ $selectedKk->id }}">

                            <div>
                                <label class="block text-sm font-medium text-gray-700">2. Nama Anggota Keluarga (Wajib sesuai data master KK)</label>
                                <input type="text" name="nama_anggota" list="anggota-list" value="{{ old('nama_anggota') }}" required placeholder="Ketik nama anggota keluarga..." class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                                <datalist id="anggota-list">
                                    @foreach($selectedKk->anggotaKeluargas as $a)
                                        <option value="{{ $a->nama }}">{{ $a->hubungan }} ({{ $a->nik }})</option>
                                    @endforeach
                                </datalist>
                                <p class="text-xs text-gray-500 mt-1">Sistem akan memvalidasi nama anggota terhadap data master KK {{ $selectedKk->nomor_kk }}.</p>
                            </div>

                            @if($quotaStatus['eligible_target_week'])
                                <button type="submit" class="w-full bg-blue-600 text-white px-4 py-2 rounded-md text-sm font-medium hover:bg-blue-700">
                                    Catat Pembelian Beras
                                    @if($quotaStatus['eligible_target_week'] === $quotaStatus['next_week'])
                                        (Gunakan Jatah Minggu Depan: {{ $quotaStatus['next_week'] }})
                                    @else
                                        (Jatah Minggu Ini: {{ $quotaStatus['current_week'] }})
                                    @endif
                                </button>
                            @else
                                <div class="p-3 bg-red-50 border border-red-200 text-red-700 text-sm rounded">
                                    Kuota minggu ini dan minggu depan untuk KK ini sudah habis (Maksimal 2x per minggu).
                                </div>
                            @endif
                        </form>
                    @endif
                </div>

                <!-- Status Kuota KK -->
                <div class="bg-white shadow-sm sm:rounded-lg p-6">
                    <h3 class="font-semibold text-lg mb-4">Informasi Kuota Kartu Keluarga</h3>
                    @if($selectedKk && $quotaStatus)
                        <div class="space-y-4">
                            <div class="grid grid-cols-2 gap-4">
                                <div class="p-4 rounded-lg bg-blue-50 border border-blue-100">
                                    <div class="text-xs text-blue-600 font-medium uppercase">Sisa Jatah Minggu Ini ({{ $quotaStatus['current_week'] }})</div>
                                    <div class="text-2xl font-bold text-blue-900 mt-1">{{ $quotaStatus['current_remaining'] }} / 2</div>
                                    <div class="text-xs text-gray-600 mt-1">Sudah klaim: {{ $quotaStatus['current_used'] }}x</div>
                                </div>
                                <div class="p-4 rounded-lg {{ $quotaStatus['already_claimed_next_week'] ? 'bg-amber-50 border-amber-200' : 'bg-green-50 border-green-100' }} border">
                                    <div class="text-xs font-medium uppercase {{ $quotaStatus['already_claimed_next_week'] ? 'text-amber-700' : 'text-green-700' }}">
                                        Klaim Jatah Minggu Depan ({{ $quotaStatus['next_week'] }})
                                    </div>
                                    <div class="text-lg font-bold mt-1 {{ $quotaStatus['already_claimed_next_week'] ? 'text-amber-900' : 'text-green-900' }}">
                                        {{ $quotaStatus['already_claimed_next_week'] ? 'Sudah Klaim (' . $quotaStatus['next_used'] . '/2)' : 'Belum Klaim (0/2)' }}
                                    </div>
                                    <div class="text-xs text-gray-600 mt-1">Sisa minggu depan: {{ $quotaStatus['next_remaining'] }} / 2</div>
                                </div>
                            </div>

                            <div>
                                <h4 class="font-medium text-sm text-gray-700 mb-2">Riwayat Klaim Minggu Sebelumnya</h4>
                                @if($quotaStatus['previous_weeks']->isEmpty())
                                    <p class="text-sm text-gray-500">Belum ada riwayat klaim di minggu sebelumnya.</p>
                                @else
                                    <ul class="divide-y divide-gray-200 text-sm border rounded-md">
                                        @foreach($quotaStatus['previous_weeks'] as $pw)
                                            <li class="px-3 py-2 flex justify-between">
                                                <span class="font-mono">{{ $pw->minggu_kuota }}</span>
                                                <span class="font-medium">{{ $pw->total }}x klaim</span>
                                            </li>
                                        @endforeach
                                    </ul>
                                @endif
                            </div>
                        </div>
                    @else
                        <p class="text-sm text-gray-500">Pilih Kartu Keluarga di sebelah kiri untuk melihat sisa jatah minggu ini, status jatah minggu depan, dan riwayat klaim minggu sebelumnya.</p>
                    @endif
                </div>
            </div>

            <!-- Tabel Riwayat Pembelian -->
            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <h3 class="font-semibold text-lg mb-4">Riwayat Pembelian Beras Terbaru</h3>
                <table class="min-w-full divide-y divide-gray-200">
                    <thead>
                        <tr>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Tanggal</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Nomor KK</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Anggota Keluarga</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Minggu Kuota</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Admin Input</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @forelse($pembelianList as $p)
                            <tr>
                                <td class="px-4 py-3 text-sm">{{ $p->tanggal_pembelian->format('d/m/Y') }}</td>
                                <td class="px-4 py-3 font-mono text-sm">{{ $p->kartuKeluarga->nomor_kk ?? '-' }}</td>
                                <td class="px-4 py-3 text-sm font-medium">{{ $p->anggotaKeluarga->nama ?? '-' }}</td>
                                <td class="px-4 py-3 font-mono text-sm">{{ $p->minggu_kuota }}</td>
                                <td class="px-4 py-3 text-sm text-gray-600">{{ $p->user->name ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-4 py-4 text-center text-gray-500">Belum ada transaksi pembelian beras.</td></tr>
                        @endforelse
                    </tbody>
                </table>
                <div class="mt-4">{{ $pembelianList->links() }}</div>
            </div>
        </div>
    </div>
</x-app-layout>
