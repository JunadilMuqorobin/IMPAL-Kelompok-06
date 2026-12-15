@extends('layouts.app')

@section('title', 'Konfirmasi Peminjaman Buku')

@section('content')
    <div class="flex flex-wrap justify-between items-center gap-4">
        <div>
            {{-- <a href="{{ route('admin.books.index') }}" class="text-sm text-blue-600 font-semibold hover:underline">Kembali</a> --}}
            <h1 class="text-2xl font-extrabold text-slate-900 mt-1">Konfirmasi Peminjaman Buku</h1>
            {{-- <p class="text-sm text-slate-500 mt-1">
                Verifikasi member yang datang langsung ke perpustakaan. Stok buku baru akan berkurang setelah pengajuan dikonfirmasi.
            </p> --}}
        </div>
        <div class="px-4 py-2.5 bg-amber-50 border border-amber-200 rounded-2xl text-xs font-semibold text-amber-800">
            Menunggu Konfirmasi: <strong class="text-sm font-extrabold text-amber-900">{{ $pengajuanList->count() }}</strong> Pengajuan
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-5">
        <form method="GET" action="{{ route('admin.books.borrow-requests') }}" class="flex flex-col sm:flex-row gap-3">
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari ID pinjam, nama / ID member, atau judul buku..."
                class="flex-1 px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-600">
            <div class="flex gap-2">
                <button type="submit" class="px-5 py-2.5 bg-slate-900 text-white text-sm font-semibold rounded-xl hover:bg-slate-800">Cari</button>
                @if(request()->filled('q'))
                    <a href="{{ route('admin.books.borrow-requests') }}" class="px-4 py-2.5 bg-slate-100 text-slate-600 text-sm font-semibold rounded-xl">Reset</a>
                @endif
            </div>
        </form>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
        <div class="p-5 border-b border-slate-200 flex justify-between items-center">
            <span class="font-bold text-slate-800 text-sm">Daftar Pengajuan Masuk</span>
            <span class="text-xs text-slate-400">Durasi peminjaman dihitung sejak tanggal konfirmasi</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-slate-400 uppercase text-xs font-semibold">
                    <tr>
                        <th class="p-4">ID Pinjam</th>
                        <th class="p-4">Member Pemohon</th>
                        <th class="p-4">Buku yang Diajukan</th>
                        <th class="p-4">Stok Tersedia</th>
                        <th class="p-4">Tanggal Pengajuan</th>
                        <th class="p-4 text-right">Aksi Admin</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($pengajuanList as $item)
                        @php
                            $stokTersedia = $item->buku->stok_tersedia;
                            $isPremium = $item->member->isPremium || $item->member->tipeMember === 'Premium';
                        @endphp
                        <tr class="hover:bg-slate-50/70">
                            <td class="p-4 font-mono text-xs font-bold text-slate-700">{{ $item->idPeminjaman }}</td>
                            <td class="p-4">
                                <div class="flex items-center gap-2">
                                    <span class="font-bold text-slate-900">{{ $item->member->nama }}</span>
                                    @if($isPremium)
                                        <span class="px-2 py-0.5 text-[10px] font-bold bg-amber-100 text-amber-700 rounded-full">★ Premium</span>
                                    @else
                                        <span class="px-2 py-0.5 text-[10px] font-semibold bg-slate-100 text-slate-600 rounded-full">Basic</span>
                                    @endif
                                </div>
                                <p class="text-xs text-slate-500 mt-0.5">
                                    ID: <span class="font-mono">{{ $item->idMember }}</span> · Durasi: {{ $item->member->durasiPinjamHari }} hari
                                </p>
                            </td>
                            <td class="p-4">
                                <a href="{{ route('admin.books.show', $item->idBuku) }}" class="font-semibold text-blue-600 hover:underline">
                                    {{ $item->buku->judul }}
                                </a>
                                <p class="text-xs text-slate-400">{{ $item->idBuku }} · {{ $item->buku->pengarang }}</p>
                            </td>
                            <td class="p-4 whitespace-nowrap">
                                <span class="font-bold {{ $stokTersedia > 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                                    {{ $stokTersedia }}
                                </span>
                                <span class="text-xs text-slate-400">/ {{ $item->buku->stok }} eks</span>
                            </td>
                            <td class="p-4 text-slate-600 text-xs">{{ $item->tanggalPinjam }}</td>
                            <td class="p-4 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-2">
                                    <form method="POST" action="{{ route('admin.borrows.confirm', $item->idPeminjaman) }}">
                                        @csrf
                                        <button type="submit"
                                            @disabled($stokTersedia <= 0)
                                            class="px-3.5 py-2 text-xs font-bold rounded-xl transition {{ $stokTersedia > 0 ? 'bg-emerald-600 hover:bg-emerald-700 text-white shadow-sm' : 'bg-slate-200 text-slate-400 cursor-not-allowed' }}">
                                            Konfirmasi
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.borrows.reject', $item->idPeminjaman) }}" onsubmit="return confirm('Yakin ingin menolak / membatalkan pengajuan peminjaman ini?')">
                                        @csrf
                                        <button type="submit" class="px-3.5 py-2 bg-rose-50 hover:bg-rose-100 text-rose-600 text-xs font-bold rounded-xl transition">
                                            Tolak
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="p-12 text-center text-slate-400">
                                Tidak ada pengajuan peminjaman yang menunggu konfirmasi saat ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection