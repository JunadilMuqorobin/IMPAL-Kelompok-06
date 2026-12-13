@extends('layouts.app')

@section('title', 'Dashboard Admin')

@section('content')
    <!-- Header Selamat Datang & Aksi Cepat -->
    <div class="bg-white rounded-3xl border border-slate-200 p-6 sm:p-8 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-6">
        <div>
            <span class="px-3 py-1 text-xs font-semibold bg-blue-50 text-blue-600 rounded-full inline-block mb-2">
                Panel Kendali Admin & Kasir POS
            </span>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900">
                Halo, {{ Auth::guard('admin')->user()->nama ?? 'Admin' }}!
            </h1>
            <p class="text-sm text-slate-500 mt-1">
                Pantau koleksi buku, transaksi langganan Midtrans secara otomatis, serta proses pelunasan denda keterlambatan member.
            </p>
        </div>

        <div class="flex flex-wrap gap-3 shrink-0">
            <a href="{{ route('admin.books.create') }}"
               class="px-4 py-2.5 bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold rounded-xl shadow-sm transition">
                + Tambah Buku
            </a>
            <a href="{{ route('denda.create') }}"
               class="px-4 py-2.5 bg-amber-500 hover:bg-amber-600 text-white text-sm font-semibold rounded-xl shadow-sm transition">
                Input Bayar Denda
            </a>
            <a href="{{ route('admin.premium.monitoring') }}"
               class="px-4 py-2.5 bg-slate-900 hover:bg-slate-800 text-white text-sm font-semibold rounded-xl shadow-sm transition">
                Pantau Premium
            </a>
        </div>
    </div>

    <!-- 4 Kartu Metrik Utama -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
        <!-- Kartu 1: Koleksi Buku -->
        <div class="bg-white rounded-2xl border border-slate-200 p-5 flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between">
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Total Koleksi Buku</p>
                    <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-blue-50 text-blue-600">Katalog</span>
                </div>
                <p class="text-3xl font-extrabold text-slate-900 mt-2">{{ $totalBuku }} <span class="text-sm font-medium text-slate-400">Judul</span></p>
            </div>
            <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500">
                <span>Tersedia: <strong class="text-emerald-600">{{ $bukuTersedia }}</strong></span>
                <span>Dipinjam: <strong class="text-blue-600">{{ $bukuDipinjam }}</strong></span>
                <span>Booking: <strong class="text-amber-600">{{ $bukuDibooking }}</strong></span>
            </div>
        </div>

        <!-- Kartu 2: Keanggotaan Member -->
        <div class="bg-white rounded-2xl border border-slate-200 p-5 flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between">
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Total Member</p>
                    <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-indigo-50 text-indigo-600">Aktif</span>
                </div>
                <p class="text-3xl font-extrabold text-slate-900 mt-2">{{ $totalMember }} <span class="text-sm font-medium text-slate-400">Akun</span></p>
            </div>
            <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500">
                <span>Premium: <strong class="text-amber-600">★ {{ $memberPremium }}</strong></span>
                <span>Basic: <strong class="text-slate-700">{{ $memberBasic }}</strong></span>
            </div>
        </div>

        <!-- Kartu 3: Langganan Premium (Midtrans) -->
        <div class="bg-white rounded-2xl border border-slate-200 p-5 flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between">
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Pendapatan Premium</p>
                    <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-emerald-50 text-emerald-600">Read-Only</span>
                </div>
                <p class="text-2xl font-extrabold text-emerald-600 mt-2">Rp {{ number_format($totalPendapatanPremium, 0, ',', '.') }}</p>
            </div>
            <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
                <span class="text-slate-500">{{ $jumlahTransaksiPremium }} transaksi Midtrans</span>
                <a href="{{ route('admin.premium.monitoring') }}" class="text-blue-600 font-semibold hover:underline">Detail →</a>
            </div>
        </div>

        <!-- Kartu 4: Denda & Keterlambatan -->
        <div class="bg-white rounded-2xl border border-slate-200 p-5 flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between">
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Denda Terkumpul</p>
                    @if($peminjamanTerlambat->count() > 0)
                        <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-rose-100 text-rose-700">{{ $peminjamanTerlambat->count() }} Terlambat</span>
                    @else
                        <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-slate-100 text-slate-600">Aman</span>
                    @endif
                </div>
                <p class="text-2xl font-extrabold text-slate-900 mt-2">Rp {{ number_format($totalPendapatanDenda, 0, ',', '.') }}</p>
            </div>
            <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
                <span class="text-slate-500">{{ $jumlahTransaksiDenda }} struk lunas</span>
                <a href="{{ route('denda.index') }}" class="text-blue-600 font-semibold hover:underline">Kasir Denda →</a>
            </div>
        </div>
    </div>

    <!-- Menu Navigasi Modul Admin -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
        <a href="{{ route('admin.books.index') }}" class="group bg-white rounded-2xl border border-slate-200 p-5 hover:border-blue-400 hover:shadow-sm transition">
            <div class="flex items-center justify-between mb-2">
                <span class="text-xs font-bold uppercase tracking-wider text-blue-600">Modul Katalog</span>
                <span class="text-slate-400 group-hover:text-blue-600 transition">→</span>
            </div>
            <h2 class="text-base font-bold text-slate-900">Manajemen Koleksi Buku</h2>
            <p class="text-xs text-slate-500 mt-1 leading-relaxed">
                Tambah buku baru, ubah informasi buku, kelola pengembalian, hapus buku tersedia, dan lihat statistik rating.
            </p>
        </a>

        <a href="{{ route('denda.index') }}" class="group bg-white rounded-2xl border border-slate-200 p-5 hover:border-amber-400 hover:shadow-sm transition">
            <div class="flex items-center justify-between mb-2">
                <span class="text-xs font-bold uppercase tracking-wider text-amber-600">Modul Kasir POS</span>
                <span class="text-slate-400 group-hover:text-amber-600 transition">→</span>
            </div>
            <h2 class="text-base font-bold text-slate-900">Pembayaran Denda Member</h2>
            <p class="text-xs text-slate-500 mt-1 leading-relaxed">
                Proses pelunasan denda keterlambatan pengembalian buku dari member secara langsung dan terbitkan struk resmi.
            </p>
        </a>

        <a href="{{ route('admin.premium.monitoring') }}" class="group bg-white rounded-2xl border border-slate-200 p-5 hover:border-emerald-400 hover:shadow-sm transition">
            <div class="flex items-center justify-between mb-2">
                <span class="text-xs font-bold uppercase tracking-wider text-emerald-600">Modul Read-Only</span>
                <span class="text-slate-400 group-hover:text-emerald-600 transition">→</span>
            </div>
            <h2 class="text-base font-bold text-slate-900">Monitoring Langganan Premium</h2>
            <p class="text-xs text-slate-500 mt-1 leading-relaxed">
                Pantau riwayat upgrade keanggotaan Premium dan verifikasi pembayaran cashless Midtrans secara real-time.
            </p>
        </a>
    </div>

    <!-- Bagian Pemantauan Langsung: Peminjaman Terlambat & Log Premium Terbaru -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Tabel Kiri: Peminjaman Terlambat (Butuh Pembayaran Denda di Admin) -->
        <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden flex flex-col">
            <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Peminjaman Terlambat (Perlu Pelunasan Denda)</h2>
                    <p class="text-xs text-slate-400">Tarif denda keterlambatan: Rp 5.000 / hari</p>
                </div>
                <a href="{{ route('denda.create') }}" class="text-xs font-semibold text-blue-600 hover:underline">+ Input Denda</a>
            </div>
            <div class="overflow-x-auto flex-grow">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 text-slate-400 uppercase font-semibold">
                        <tr>
                            <th class="px-5 py-3">Member & Buku</th>
                            <th class="px-5 py-3">Terlambat</th>
                            <th class="px-5 py-3">Denda</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($peminjamanTerlambat as $late)
                            <tr class="hover:bg-slate-50">
                                <td class="px-5 py-3.5">
                                    <p class="font-semibold text-slate-800">{{ $late->namaMember }} <span class="text-slate-400 font-normal">({{ $late->idMember }})</span></p>
                                    <p class="text-slate-500 mt-0.5">{{ $late->judulBuku }}</p>
                                    <p class="text-[11px] text-rose-500 mt-0.5">Jatuh tempo: {{ $late->batasKembali }}</p>
                                </td>
                                <td class="px-5 py-3.5">
                                    <span class="px-2 py-0.5 rounded-full bg-rose-100 text-rose-700 font-bold">
                                        {{ $late->hariTerlambat }} Hari
                                    </span>
                                </td>
                                <td class="px-5 py-3.5 font-bold text-slate-900">
                                    Rp {{ number_format($late->estimasiDenda, 0, ',', '.') }}
                                </td>
                                <td class="px-5 py-3.5 text-right">
                                    <a href="{{ route('denda.create', ['idPeminjaman' => $late->idPeminjaman]) }}"
                                       class="inline-block px-3 py-1.5 bg-amber-500 hover:bg-amber-600 text-white font-semibold rounded-lg transition">
                                        Bayar Denda
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-5 py-10 text-center text-slate-400">
                                    Tidak ada peminjaman yang terlambat saat ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Tabel Kanan: Transaksi Premium Terbaru (Read-Only) -->
        <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden flex flex-col">
            <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Log Langganan Premium Terbaru</h2>
                    <p class="text-xs text-slate-400">Mode pantau otomatis (Read-Only)</p>
                </div>
                <a href="{{ route('admin.premium.monitoring') }}" class="text-xs font-semibold text-blue-600 hover:underline">Lihat Semua →</a>
            </div>
            <div class="overflow-x-auto flex-grow">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 text-slate-400 uppercase font-semibold">
                        <tr>
                            <th class="px-5 py-3">ID & Member</th>
                            <th class="px-5 py-3">Metode</th>
                            <th class="px-5 py-3">Nominal</th>
                            <th class="px-5 py-3 text-right">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($transaksiPremiumTerbaru as $trx)
                            <tr class="hover:bg-slate-50">
                                <td class="px-5 py-3.5">
                                    <p class="font-semibold text-slate-800">{{ $trx->member->nama ?? $trx->idMember }}</p>
                                    <p class="font-mono text-[11px] text-slate-400">{{ $trx->idTransaksiPremium }} • s/d {{ $trx->masaBerlakuHingga }}</p>
                                </td>
                                <td class="px-5 py-3.5 text-slate-600">{{ $trx->metodePembayaran }}</td>
                                <td class="px-5 py-3.5 font-bold text-slate-900">Rp {{ number_format($trx->totalBayar, 0, ',', '.') }}</td>
                                <td class="px-5 py-3.5 text-right">
                                    <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700 font-bold">Lunas</span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-5 py-10 text-center text-slate-400">
                                    Belum ada transaksi langganan masuk.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection