@extends('layouts.app')

@section('title', 'Detail Buku')

@section('content')
    @php
        $member = Auth::guard('member')->user();
        $isPremium = $member->isPremium || $member->tipeMember === 'Premium';
    @endphp

    <a href="{{ route('member.books.index') }}" class="text-sm text-blue-600 font-semibold hover:underline">Kembali</a>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mt-4">
        <div class="lg:col-span-2 space-y-6">
            <div class="bg-white rounded-2xl border border-slate-200 p-6 sm:p-8">
                @include('partials.book-cover', ['buku' => $buku, 'class' => 'w-32 h-44 sm:w-40 sm:h-56 mb-5'])
                <div class="flex flex-wrap justify-between items-start gap-3">
                    <div>
                        <span class="px-2.5 py-1 text-[11px] font-bold bg-blue-100 text-blue-700 rounded-full">{{ $buku->kategori }}</span>
                        <h1 class="text-2xl font-extrabold text-slate-900 mt-3">{{ $buku->judul }}</h1>
                        <p class="text-sm text-slate-500 mt-1">Oleh: {{ $buku->pengarang }}</p>
                    </div>
                    <span class="px-3 py-1.5 text-xs font-bold rounded-full
                        {{ $buku->stok_tersedia > 0 ? 'bg-emerald-100 text-emerald-700' : ($buku->status === 'Dibooking' ? 'bg-amber-100 text-amber-700' : 'bg-blue-100 text-blue-700') }}">
                        {{ $buku->stok_tersedia > 0 ? 'Tersedia (' . $buku->stok_tersedia . ' eksemplar)' : $buku->status }}
                    </span>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 mt-6 pt-6 border-t border-slate-100">
                    <div>
                        <p class="text-[11px] font-semibold text-slate-400 uppercase">ID Buku</p>
                        <p class="text-sm font-bold text-slate-800 font-mono">{{ $buku->idBuku }}</p>
                    </div>
                    <div>
                        <p class="text-[11px] font-semibold text-slate-400 uppercase">Stok Tersedia</p>
                        <p class="text-sm font-bold {{ $buku->stok_tersedia > 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                            {{ $buku->stok_tersedia }} / {{ $buku->stok }} eksemplar
                        </p>
                    </div>
                    <div>
                        <p class="text-[11px] font-semibold text-slate-400 uppercase">Rating Buku</p>
                        <p class="text-sm font-bold text-amber-500">★ {{ $buku->rating }}</p>
                    </div>
                    <div>
                        <p class="text-[11px] font-semibold text-slate-400 uppercase">Rata-rata Ulasan</p>
                        <p class="text-sm font-bold text-slate-800">★ {{ $average }} ({{ $ulasans->count() }})</p>
                    </div>
                </div>

                <div class="mt-6 pt-6 border-t border-slate-100">
                    @if($pinjamanAktifSaya)
                        <div class="p-4 rounded-2xl bg-blue-50 border border-blue-200 space-y-1">
                            <p class="text-sm font-bold text-blue-800">Buku ini sedang Anda pinjam</p>
                            <p class="text-xs text-blue-700">
                                Batas pengembalian: <strong>{{ $pinjamanAktifSaya->batasKembali }}</strong>
                                @if($pinjamanAktifSaya->statusPengembalian === 'Terlambat')
                                    <span class="ml-1.5 px-2 py-0.5 bg-rose-100 text-rose-700 font-bold rounded-full">Terlambat</span>
                                @endif
                            </p>
                        </div>
                    @elseif($pengajuanPendingSaya)
                        <div class="p-4 rounded-2xl bg-amber-50 border border-amber-200 space-y-3">
                            <div class="space-y-1">
                                <span class="px-2.5 py-0.5 bg-amber-500 text-white text-[10px] font-bold rounded-full uppercase">Menunggu Konfirmasi Admin</span>
                                <p class="text-sm font-bold text-amber-900">Pengajuan Peminjaman Anda Sedang Diproses</p>
                                <p class="text-xs text-amber-800">
                                    ID Pengajuan: <strong class="font-mono">{{ $pengajuanPendingSaya->idPeminjaman }}</strong>. Silakan datang ke meja layanan perpustakaan agar Admin mengonfirmasi peminjaman dan menyerahkan buku fisik.
                                </p>
                            </div>
                            <form method="POST" action="{{ route('member.borrows.cancel', $pengajuanPendingSaya->idPeminjaman) }}" onsubmit="return confirm('Batalkan pengajuan peminjaman ini?')">
                                @csrf
                                <button type="submit" class="text-xs font-semibold text-rose-600 hover:underline">Batalkan Pengajuan</button>
                            </form>
                        </div>
                    @elseif($myBooking && $myBooking->isReadyToClaim())
                        <div class="p-4 bg-amber-50 border border-amber-200 rounded-2xl space-y-3">
                            <div class="space-y-1">
                                <span class="px-2.5 py-0.5 bg-amber-500 text-white text-[10px] font-bold rounded-full uppercase">Prioritas Giliran Anda</span>
                                <p class="text-sm font-bold text-amber-900">Eksemplar buku sudah tersedia untuk Anda ambil!</p>
                                <p class="text-xs text-amber-800">
                                    Konfirmasi pengambilan dalam 24 jam paling lambat <strong>{{ $myBooking->batasAmbil->format('d M Y, H:i') }}</strong>, atau hak prioritas otomatis dialihkan ke antrean berikutnya.
                                </p>
                            </div>
                            <form method="POST" action="{{ route('member.bookings.claim', $myBooking->idBooking) }}">
                                @csrf
                                <button type="submit" class="px-5 py-2.5 bg-amber-600 text-white text-sm font-semibold rounded-xl hover:bg-amber-700">Ambil Buku Sekarang</button>
                            </form>
                        </div>
                    @elseif($myBooking)
                        <div class="p-4 bg-blue-50 border border-blue-200 rounded-2xl space-y-1">
                            <p class="text-sm font-bold text-blue-800">Anda berada di antrean reservasi #{{ $myBooking->posisiAntrian }}</p>
                            <p class="text-xs text-blue-700">
                                Saat salah satu peminjam mengembalikan buku dan giliran Anda tiba, Anda memiliki waktu <strong>24 jam</strong> untuk mengonfirmasi pengambilan.
                            </p>
                        </div>
                    @elseif($buku->stok_tersedia > 0)
                        <p class="text-sm text-emerald-700 font-semibold mb-1">
                            ✓ Tersedia {{ $buku->stok_tersedia }} dari {{ $buku->stok }} eksemplar di rak perpustakaan.
                        </p>
                        <p class="text-xs text-slate-500 mb-3">
                            Setelah menekan tombol pinjam, silakan datang ke perpustakaan untuk konfirmasi pengambilan buku kepada Admin.
                        </p>
                        <form method="POST" action="{{ route('member.books.borrow', $buku->idBuku) }}">
                            @csrf
                            <button type="submit" class="px-5 py-3 bg-blue-600 text-white text-sm font-semibold rounded-xl hover:bg-blue-700">Pinjam Buku Ini</button>
                        </form>
                    @else
                        <p class="text-sm text-blue-700 font-semibold mb-1">
                            Semua eksemplar ({{ $buku->stok }} buku) sedang dipinjam atau dialokasikan untuk antrean.
                        </p>
                        <p class="text-xs text-slate-500 mb-3">
                            Antrean reservasi aktif saat ini: <strong>{{ $jumlahAntrean }} orang</strong>.
                        </p>
                        <div class="flex flex-wrap gap-2">
                            @if($isPremium)
                                <form method="POST" action="{{ route('member.books.reserve', $buku->idBuku) }}">
                                    @csrf
                                    <button type="submit" class="px-5 py-3 bg-amber-500 text-white text-sm font-semibold rounded-xl hover:bg-amber-600">Reservasi Buku</button>
                                </form>
                            @else
                                <span class="px-4 py-3 bg-slate-100 text-slate-500 text-xs font-semibold rounded-xl">🔒 Reservasi khusus member Premium</span>
                            @endif
                        </div>
                    @endif

                    @if($myBooking)
                        <form method="POST" action="{{ route('member.bookings.cancel', $myBooking->idBooking) }}" class="mt-3">
                            @csrf
                            <button type="submit" class="text-xs font-semibold text-rose-600 hover:underline">Batalkan reservasi saya</button>
                        </form>
                    @endif
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 p-6 sm:p-8">
                <h2 class="text-lg font-extrabold text-slate-900 mb-1">Ulasan Member</h2>
                <p class="text-xs text-slate-500 mb-5">{{ $ulasans->count() }} ulasan · rata-rata ★ {{ $average }}</p>

                <div class="space-y-4">
                    @forelse($ulasans as $ulasan)
                        <div class="p-4 bg-slate-50 rounded-2xl">
                            <div class="flex justify-between items-center">
                                <p class="text-sm font-semibold text-slate-800">{{ $ulasan->member->nama }}</p>
                                <span class="text-sm font-bold text-amber-500">★ {{ $ulasan->nilaiRating }}</span>
                            </div>
                            <p class="text-sm text-slate-600 mt-1">{{ $ulasan->komentar ?: '(tanpa komentar)' }}</p>
                            <p class="text-[11px] text-slate-400 mt-1">{{ $ulasan->tanggalUlasan }}</p>
                        </div>
                    @empty
                        <p class="text-sm text-slate-400">Belum ada ulasan. Jadilah yang pertama!</p>
                    @endforelse
                </div>
            </div>
        </div>

        <div>
            <div class="bg-white rounded-2xl border border-slate-200 p-6">
                <h2 class="text-lg font-extrabold text-slate-900 mb-2">Tulis Ulasan</h2>
                @if($sudahPinjam)
                    <p class="text-xs text-slate-500 mb-4">
                        {{ $sudahUlas ? 'Anda sudah memiliki ulasan. Mengirim ulasan baru akan memperbaruinya.' : 'Bagikan pengalaman Anda membaca buku ini.' }}
                    </p>
                    <form method="POST" action="{{ route('member.books.review', $buku->idBuku) }}" class="space-y-4">
                        @csrf
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Rating (1–5)</label>
                            <select name="nilaiRating" required class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm">
                                <option value="">Pilih rating</option>
                                @for($i = 1; $i <= 5; $i++)
                                    <option value="{{ $i }}">{{ $i }} bintang</option>
                                @endfor
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Komentar</label>
                            <textarea name="komentar" rows="4" maxlength="1000" placeholder="Tulis komentar Anda..."
                                class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-600">{{ old('komentar') }}</textarea>
                        </div>
                        <button type="submit" class="w-full py-3 bg-slate-900 text-white text-sm font-semibold rounded-xl hover:bg-slate-800">
                            {{ $sudahUlas ? 'Perbarui Ulasan' : 'Kirim Ulasan' }}
                        </button>
                    </form>
                @else
                    <div class="p-4 bg-amber-50 border border-amber-200 rounded-xl text-xs text-amber-800">
                        Anda hanya dapat mengulas buku yang pernah Anda pinjam.
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection