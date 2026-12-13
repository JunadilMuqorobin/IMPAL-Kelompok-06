@extends('layouts.app')

@section('title', 'Input Pembayaran Denda')

@section('content')
    <div class="max-w-2xl mx-auto bg-white p-6 sm:p-8 rounded-2xl border border-slate-200 space-y-6">
        <div class="flex items-center justify-between border-b border-slate-100 pb-4">
            <div>
                <h1 class="text-xl font-extrabold text-slate-900">Input Pembayaran Denda Member</h1>
                <p class="text-xs text-slate-500 mt-0.5">Pelunasan denda otomatis mengembalikan status peminjaman & buku.</p>
            </div>
            <a href="{{ route('denda.index') }}" class="text-xs font-semibold text-slate-500 hover:text-slate-800">
                ← Kembali
            </a>
        </div>

        <form action="{{ route('denda.store') }}" method="POST" class="space-y-5 text-sm">
            @csrf

            <div>
                <label for="idPeminjaman" class="block text-xs font-semibold text-slate-600 mb-1.5">Pilih Peminjaman Terlambat</label>
                <select id="idPeminjaman" name="idPeminjaman" required
                        class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 focus:outline-none focus:ring-2 focus:ring-blue-600">
                    <option value="" data-hari="0" data-denda="0">-- Pilih Data Peminjaman Terlambat --</option>
                    @php
                        $selectedPinjam = old('idPeminjaman', request('idPeminjaman'));
                    @endphp
                    @foreach ($peminjamanTerlambat as $pinjam)
                        @php
                            $batas = \Carbon\Carbon::parse($pinjam->batasKembali)->startOfDay();
                            $kembali = $pinjam->tanggalKembali ? \Carbon\Carbon::parse($pinjam->tanggalKembali)->startOfDay() : \Carbon\Carbon::today();
                            $hari = $kembali->greaterThan($batas) ? max(1, (int) $batas->diffInDays($kembali)) : 1;
                            $denda = $hari * 5000;
                        @endphp
                        <option value="{{ $pinjam->idPeminjaman }}"
                                data-hari="{{ $hari }}"
                                data-denda="{{ $denda }}"
                                @selected($selectedPinjam == $pinjam->idPeminjaman)>
                            {{ $pinjam->idPeminjaman }} - {{ $pinjam->namaMember }} ({{ $pinjam->judulBuku }} • Jatuh tempo {{ $pinjam->batasKembali }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="grid grid-cols-2 gap-4 p-4 bg-slate-50 rounded-2xl border border-slate-200">
                <div>
                    <span class="block text-xs text-slate-500">Durasi Keterlambatan</span>
                    <span id="infoHari" class="text-lg font-extrabold text-slate-900">0 Hari</span>
                </div>
                <div>
                    <span class="block text-xs text-slate-500">Total Denda (Rp 5.000/hari)</span>
                    <span id="infoDenda" class="text-lg font-extrabold text-rose-600">Rp 0</span>
                </div>
            </div>

            <div>
                <label for="metodePembayaran" class="block text-xs font-semibold text-slate-600 mb-1.5">Metode Pembayaran</label>
                <select id="metodePembayaran" name="metodePembayaran" required
                        class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 focus:outline-none focus:ring-2 focus:ring-blue-600">
                    <option value="Tunai" @selected(old('metodePembayaran') == 'Tunai')>Tunai</option>
                    <option value="QRIS" @selected(old('metodePembayaran') == 'QRIS')>QRIS</option>
                    <option value="Transfer E-Wallet" @selected(old('metodePembayaran') == 'Transfer E-Wallet')>Transfer E-Wallet</option>
                </select>
            </div>

            <div>
                <label for="jumlahBayar" class="block text-xs font-semibold text-slate-600 mb-1.5">Nominal Bayar (Rp)</label>
                <input type="number" id="jumlahBayar" name="jumlahBayar" value="{{ old('jumlahBayar') }}" min="0" required
                       placeholder="Contoh: 10000"
                       class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 focus:outline-none focus:ring-2 focus:ring-blue-600">
                <p class="mt-1.5 text-xs text-slate-500">Estimasi Kembalian: <strong id="infoKembalian" class="text-emerald-600">Rp 0</strong></p>
            </div>

            <button type="submit"
                    class="w-full py-3 px-4 bg-blue-600 hover:bg-blue-700 text-white font-semibold rounded-xl shadow-sm transition">
                Proses Pembayaran & Terbitkan Struk
            </button>
        </form>
    </div>

    <script>
        const selectPinjam = document.getElementById('idPeminjaman');
        const inputBayar = document.getElementById('jumlahBayar');
        const infoHari = document.getElementById('infoHari');
        const infoDenda = document.getElementById('infoDenda');
        const infoKembalian = document.getElementById('infoKembalian');

        function formatRupiah(angka) {
            return 'Rp ' + Number(angka).toLocaleString('id-ID');
        }

        function hitungEstimasi() {
            const selectedOption = selectPinjam.options[selectPinjam.selectedIndex];
            const hari = parseInt(selectedOption.getAttribute('data-hari')) || 0;
            const denda = parseInt(selectedOption.getAttribute('data-denda')) || 0;
            const bayar = parseInt(inputBayar.value) || 0;
            const kembalian = Math.max(0, bayar - denda);

            infoHari.textContent = hari + ' Hari';
            infoDenda.textContent = formatRupiah(denda);
            infoKembalian.textContent = formatRupiah(kembalian);
        }

        selectPinjam.addEventListener('change', hitungEstimasi);
        inputBayar.addEventListener('input', hitungEstimasi);
        hitungEstimasi();
    </script>
@endsection