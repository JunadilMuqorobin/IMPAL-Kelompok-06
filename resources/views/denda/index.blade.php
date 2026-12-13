@extends('layouts.app')

@section('title', 'Pembayaran Denda')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900">Kasir & Riwayat Pembayaran Denda</h1>
            <p class="text-sm text-slate-500 mt-1">Catat pelunasan denda keterlambatan pengembalian buku dari member dan terbitkan struk.</p>
        </div>
        <a href="{{ route('denda.create') }}"
           class="inline-flex items-center justify-center px-4 py-2.5 bg-amber-500 hover:bg-amber-600 text-white text-sm font-semibold rounded-xl shadow-sm transition">
            + Input Pembayaran Denda
        </a>
    </div>

    <div class="bg-white border border-slate-200 rounded-2xl overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200 flex justify-between items-center">
            <h2 class="text-sm font-bold text-slate-800">Daftar Transaksi Denda Lunas</h2>
            <span class="text-xs text-slate-400">Total: {{ $pembayaran->count() }} transaksi</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-slate-400 uppercase text-xs font-semibold">
                    <tr>
                        <th class="py-3.5 px-5">ID Denda</th>
                        <th class="py-3.5 px-5">Peminjam & Buku</th>
                        <th class="py-3.5 px-5">Terlambat</th>
                        <th class="py-3.5 px-5">Total Denda</th>
                        <th class="py-3.5 px-5">Metode</th>
                        <th class="py-3.5 px-5">Tanggal Bayar</th>
                        <th class="py-3.5 px-5">Admin</th>
                        <th class="py-3.5 px-5 text-center">Struk</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($pembayaran as $item)
                        <tr class="hover:bg-slate-50/80">
                            <td class="py-3.5 px-5 font-mono text-xs font-semibold text-slate-700">{{ $item->idDenda }}</td>
                            <td class="py-3.5 px-5">
                                <div class="font-semibold text-slate-800">{{ $item->namaMember }}</div>
                                <div class="text-xs text-slate-400">{{ $item->judulBuku }} ({{ $item->idPeminjaman }})</div>
                            </td>
                            <td class="py-3.5 px-5">
                                <span class="px-2.5 py-0.5 bg-rose-100 text-rose-700 text-xs font-bold rounded-full">
                                    {{ $item->jumlahHariTerlambat }} hari
                                </span>
                            </td>
                            <td class="py-3.5 px-5 font-bold text-slate-900">Rp {{ number_format($item->totalDenda, 0, ',', '.') }}</td>
                            <td class="py-3.5 px-5 text-slate-600">{{ $item->metodePembayaran }}</td>
                            <td class="py-3.5 px-5 text-xs text-slate-500">{{ \Carbon\Carbon::parse($item->tanggalBayar)->format('d M Y H:i') }}</td>
                            <td class="py-3.5 px-5 text-slate-600">{{ $item->namaAdmin }}</td>
                            <td class="py-3.5 px-5 text-center">
                                <a href="{{ route('denda.show', $item->idDenda) }}" class="text-blue-600 hover:underline font-semibold text-xs">
                                    Lihat Struk →
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-10 px-5 text-center text-slate-400">Belum ada data pembayaran denda.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection