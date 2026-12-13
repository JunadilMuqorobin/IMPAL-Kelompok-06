@extends('layouts.app')

@section('title', 'Monitoring Langganan Premium')

@section('content')
    <div class="flex flex-wrap justify-between items-center gap-4">
        <div>
            <div class="flex items-center gap-2.5">
                <h1 class="text-2xl font-extrabold text-slate-900">Monitoring Transaksi Langganan Premium</h1>
                <span class="px-2.5 py-1 bg-slate-200 text-slate-700 text-xs font-semibold rounded-full">Read-Only</span>
            </div>
            <p class="text-sm text-slate-500 mt-1">
                Pemantauan otomatis upgrade Member Premium melalui Payment Gateway Midtrans tanpa konfirmasi manual.
            </p>
        </div>
        <a href="{{ route('admin.dashboard') }}" class="px-4 py-2.5 bg-white border border-slate-200 text-slate-700 text-sm font-semibold rounded-xl hover:bg-slate-50">
            ← Kembali ke Dashboard
        </a>
    </div>

    <!-- Ringkasan Statistik -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <div class="bg-white p-5 rounded-2xl border border-slate-200">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Total Transaksi Masuk</p>
            <p class="text-2xl font-extrabold text-slate-900 mt-1">{{ $semuaTransaksi->count() }} Transaksi</p>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-slate-200">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Total Member Premium Aktif</p>
            <p class="text-2xl font-extrabold text-blue-600 mt-1">{{ $totalMemberPremium }} Member</p>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-slate-200">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Total Pendapatan Langganan</p>
            <p class="text-2xl font-extrabold text-emerald-600 mt-1">Rp {{ number_format($totalPendapatan, 0, ',', '.') }}</p>
        </div>
    </div>

    <!-- Tabel Log Transaksi -->
    <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200 flex flex-wrap justify-between items-center gap-2">
            <h2 class="font-bold text-slate-800 text-sm">Log Aktivasi Member Premium Real-Time</h2>
            <span class="text-xs bg-emerald-100 text-emerald-800 font-semibold px-2.5 py-1 rounded-full">● Terintegrasi Midtrans Payment Gateway</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-slate-400 text-xs uppercase font-semibold">
                    <tr>
                        <th class="px-6 py-3">ID Transaksi</th>
                        <th class="px-6 py-3">Member</th>
                        <th class="px-6 py-3">Metode Cashless</th>
                        <th class="px-6 py-3">Total Bayar</th>
                        <th class="px-6 py-3">Masa Berlaku</th>
                        <th class="px-6 py-3">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($semuaTransaksi as $trx)
                        <tr class="hover:bg-slate-50">
                            <td class="px-6 py-3.5 font-mono text-xs font-semibold text-slate-700">{{ $trx->idTransaksiPremium }}</td>
                            <td class="px-6 py-3.5">
                                <p class="font-semibold text-slate-800">{{ $trx->member->nama ?? $trx->idMember }}</p>
                                <p class="text-xs text-slate-400">{{ $trx->idMember }}</p>
                            </td>
                            <td class="px-6 py-3.5 text-xs text-slate-600">{{ $trx->metodePembayaran }}</td>
                            <td class="px-6 py-3.5 font-semibold text-slate-900">Rp {{ number_format($trx->totalBayar, 0, ',', '.') }}</td>
                            <td class="px-6 py-3.5 text-xs text-slate-600">{{ $trx->masaBerlakuHingga }}</td>
                            <td class="px-6 py-3.5">
                                <span class="bg-emerald-100 text-emerald-700 text-xs font-bold px-2.5 py-1 rounded-full">Lunas & Aktif</span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-8 text-center text-slate-400 text-sm">Belum ada transaksi langganan masuk.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection