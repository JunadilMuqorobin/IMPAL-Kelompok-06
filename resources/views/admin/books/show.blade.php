@extends('layouts.app')

@section('title', 'Detail Buku')

@section('content')
    <a href="{{ route('admin.books.index') }}" class="text-sm text-blue-600 font-semibold hover:underline">Kembali</a>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mt-4">
        <div class="lg:col-span-2 space-y-6">
            <div class="bg-white rounded-2xl border border-slate-200 p-6 sm:p-8">
                @include('partials.book-cover', ['buku' => $buku, 'class' => 'w-32 h-44 sm:w-40 sm:h-56 mb-5'])
                <div class="flex flex-wrap gap-3 justify-between items-start">
                    <div>
                        <span class="px-2.5 py-1 text-[11px] font-bold bg-blue-100 text-blue-700 rounded-full">{{ $buku->kategori }}</span>
                        <h1 class="text-2xl font-extrabold text-slate-900 mt-3">{{ $buku->judul }}</h1>
                        <p class="text-sm text-slate-500 mt-1">Oleh: {{ $buku->pengarang }}</p>
                    </div>
                    <span class="px-3 py-1.5 text-xs font-bold rounded-full
                        {{ $buku->status === 'Tersedia' ? 'bg-emerald-100 text-emerald-700' : ($buku->status === 'Dipinjam' ? 'bg-blue-100 text-blue-700' : 'bg-amber-100 text-amber-700') }}">
                        {{ $buku->status }}
                    </span>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-5 gap-4 mt-6 pt-6 border-t border-slate-100">
                    <div>
                        <p class="text-[11px] font-semibold text-slate-400 uppercase">ID Buku</p>
                        <p class="text-sm font-bold text-slate-800 font-mono">{{ $buku->idBuku }}</p>
                    </div>
                    <div>
                        <p class="text-[11px] font-semibold text-slate-400 uppercase">Stok Tersedia</p>
                        <p class="text-sm font-bold {{ $buku->stok_tersedia > 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                            {{ $buku->stok_tersedia }} / {{ $buku->stok }} eks
                        </p>
                    </div>
                    <div>
                        <p class="text-[11px] font-semibold text-slate-400 uppercase">Rating</p>
                        <p class="text-sm font-bold text-amber-500">★ {{ $buku->rating }}</p>
                    </div>
                    <div>
                        <p class="text-[11px] font-semibold text-slate-400 uppercase">Rata-rata Ulasan</p>
                        <p class="text-sm font-bold text-slate-800">★ {{ $average }} ({{ $ulasans->count() }})</p>
                    </div>
                    <div>
                        <p class="text-[11px] font-semibold text-slate-400 uppercase">Total Transaksi</p>
                        <p class="text-sm font-bold text-slate-800">{{ $buku->peminjamans->count() }} pinjaman</p>
                    </div>
                </div>

                <div class="flex flex-wrap gap-2 mt-6 pt-6 border-t border-slate-100 text-xs font-semibold">
                    <a href="{{ route('admin.books.edit', $buku->idBuku) }}" class="px-3.5 py-2 bg-blue-600 text-white rounded-xl hover:bg-blue-700">Edit Data &amp; Stok</a>

                    <form method="POST" action="{{ route('admin.books.status', $buku->idBuku) }}">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="status" value="{{ $buku->status }}">
                        <button type="submit" class="px-3.5 py-2 bg-indigo-50 text-indigo-700 rounded-xl hover:bg-indigo-100">Sinkronkan Status</button>
                    </form>

                    <form method="POST" action="{{ route('admin.books.destroy', $buku->idBuku) }}" onsubmit="return confirm('Yakin ingin menghapus buku ini?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="px-3.5 py-2 bg-rose-50 text-rose-700 rounded-xl hover:bg-rose-100">Hapus Buku</button>
                    </form>
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
                <div class="p-5 border-b border-slate-200 font-bold text-slate-800">Ulasan Member ({{ $ulasans->count() }})</div>
                @forelse($ulasans as $ulasan)
                    <div class="p-5 border-b border-slate-100 last:border-0">
                        <div class="flex justify-between items-center">
                            <p class="text-sm font-semibold text-slate-800">{{ $ulasan->member->nama }}</p>
                            <span class="text-sm text-amber-500 font-bold">★ {{ $ulasan->nilaiRating }}</span>
                        </div>
                        <p class="text-sm text-slate-600 mt-1">{{ $ulasan->komentar ?: '(tanpa komentar)' }}</p>
                        <p class="text-[11px] text-slate-400 mt-1">{{ $ulasan->tanggalUlasan }}</p>
                    </div>
                @empty
                    <div class="p-8 text-center text-sm text-slate-400">Belum ada ulasan untuk buku ini.</div>
                @endforelse
            </div>
        </div>

        <div class="space-y-6">
            <div class="bg-white rounded-2xl border border-slate-200 p-5">
                <h2 class="font-bold text-slate-800 mb-4">Riwayat &amp; Peminjaman Aktif</h2>
                <div class="space-y-3 text-xs">
                    @forelse($buku->peminjamans->sortByDesc('idPeminjaman') as $pinjam)
                        @php
                            $sedangAktif = in_array($pinjam->statusPengembalian, ['Dipinjam', 'Terlambat']);
                            $menungguKonfirmasi = $pinjam->statusPengembalian === 'Menunggu Konfirmasi';
                            $badgeClass = match ($pinjam->statusPengembalian) {
                                'Menunggu Konfirmasi' => 'bg-amber-100 text-amber-700',
                                'Dipinjam' => 'bg-blue-100 text-blue-700',
                                'Terlambat' => 'bg-rose-100 text-rose-700',
                                'Dikembalikan' => 'bg-emerald-100 text-emerald-700',
                                default => 'bg-slate-200 text-slate-600',
                            };
                        @endphp
                        <div class="p-3.5 rounded-xl border {{ $menungguKonfirmasi ? 'bg-amber-50/50 border-amber-200' : ($sedangAktif ? 'bg-blue-50/40 border-blue-200' : 'bg-slate-50 border-slate-100') }} space-y-2">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <p class="font-semibold text-slate-800">{{ $pinjam->member->nama }}</p>
                                    <p class="text-[11px] font-mono text-slate-400">{{ $pinjam->idPeminjaman }} · {{ $pinjam->idMember }}</p>
                                </div>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $badgeClass }}">
                                    {{ $pinjam->statusPengembalian }}
                                </span>
                            </div>
                            <p class="text-slate-500">
                                {{ $menungguKonfirmasi ? 'Diajukan: ' . $pinjam->tanggalPinjam : $pinjam->tanggalPinjam . ' → ' . $pinjam->batasKembali }}
                            </p>
                            @if($menungguKonfirmasi)
                                <div class="flex gap-2">
                                    <form method="POST" action="{{ route('admin.borrows.confirm', $pinjam->idPeminjaman) }}" class="flex-1">
                                        @csrf
                                        <button type="submit" class="w-full py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white font-semibold rounded-lg transition">
                                            ✓ Konfirmasi
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.borrows.reject', $pinjam->idPeminjaman) }}">
                                        @csrf
                                        <button type="submit" class="px-3 py-1.5 bg-rose-100 hover:bg-rose-200 text-rose-700 font-semibold rounded-lg transition">
                                            Tolak
                                        </button>
                                    </form>
                                </div>
                            @elseif($sedangAktif)
                                <form method="POST" action="{{ route('admin.books.return', $buku->idBuku) }}">
                                    @csrf
                                    <input type="hidden" name="idPeminjaman" value="{{ $pinjam->idPeminjaman }}">
                                    <button type="submit" class="w-full py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white font-semibold rounded-lg transition">
                                        Kembalikan ({{ $pinjam->member->nama }})
                                    </button>
                                </form>
                            @endif
                        </div>
                    @empty
                        <p class="text-slate-400">Belum pernah dipinjam.</p>
                    @endforelse
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 p-5">
                <h2 class="font-bold text-slate-800 mb-4">Antrean Reservasi Aktif</h2>
                <div class="space-y-3 text-xs">
                    @forelse($buku->bookings->where('statusBooking', 'Aktif')->sortBy('posisiAntrian') as $booking)
                        <div class="p-3 bg-amber-50 border border-amber-200/70 rounded-xl flex justify-between items-start gap-2">
                            <div class="space-y-0.5">
                                <p class="font-semibold text-slate-800">{{ $booking->member->nama }}</p>
                                <p class="text-slate-500">Antre: {{ $booking->waktuBooking }}</p>
                                @if($booking->batasAmbil)
                                    <p class="text-emerald-700 font-semibold">
                                        Siap diambil s/d {{ $booking->batasAmbil->format('d M Y H:i') }}
                                    </p>
                                @endif
                            </div>
                            <span class="font-bold text-amber-700 bg-amber-100 px-2 py-0.5 rounded-full">#{{ $booking->posisiAntrian }}</span>
                        </div>
                    @empty
                        <p class="text-slate-400">Tidak ada antrean aktif.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@endsection