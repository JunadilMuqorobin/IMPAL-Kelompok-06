@extends('layouts.app')

@section('title', 'Kelola Buku')

@section('content')
    <div x-data="{
        returnModalOpen: false,
        selectedBookId: '',
        selectedBookTitle: '',
        selectedActionUrl: '',
        selectedLoans: [],
        selectedLoanId: '',
        openReturnModal(bookId, bookTitle, actionUrl, loans) {
            this.selectedBookId = bookId;
            this.selectedBookTitle = bookTitle;
            this.selectedActionUrl = actionUrl;
            this.selectedLoans = loans;
            this.selectedLoanId = loans.length > 0 ? loans[0].idPeminjaman : '';
            this.returnModalOpen = true;
        }
    }" class="space-y-6">

        <div class="flex flex-wrap justify-between items-center gap-4">
            <div>
                <h1 class="text-2xl font-extrabold text-slate-900">Manajemen Koleksi Buku</h1>
                <p class="text-sm text-slate-500 mt-1">Kelola data buku, stok eksemplar, status, dan pengembalian peminjaman.</p>
            </div>
            <div class="flex flex-wrap gap-3">
                <a href="{{ route('admin.books.borrow-requests') }}" class="px-4 py-2.5 bg-emerald-600 text-white text-sm font-semibold rounded-xl hover:bg-emerald-700 inline-flex items-center gap-2">
                    <span>Konfirmasi Peminjaman</span>
                    @if(($jumlahMenungguKonfirmasi ?? 0) > 0)
                        <span class="px-2 py-0.5 text-xs font-extrabold bg-white text-emerald-700 rounded-full">{{ $jumlahMenungguKonfirmasi }}</span>
                    @endif
                </a>
                <a href="{{ route('admin.books.statistics') }}" class="px-4 py-2.5 bg-white border border-slate-200 text-slate-700 text-sm font-semibold rounded-xl hover:bg-slate-50">Statistik</a>
                <a href="{{ route('admin.books.create') }}" class="px-4 py-2.5 bg-blue-600 text-white text-sm font-semibold rounded-xl hover:bg-blue-700">Tambah Buku</a>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-5">
            <form method="GET" action="{{ route('admin.books.index') }}" class="grid grid-cols-1 md:grid-cols-4 gap-3 items-end">
                <div class="md:col-span-2">
                    <label class="block text-xs font-semibold text-slate-600 mb-1.5">Cari judul atau pengarang</label>
                    <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari buku..."
                        class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-600">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1.5">Kategori</label>
                    <select name="kategori" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm">
                        <option value="">Semua kategori</option>
                        @foreach($kategoris as $kategori)
                            <option value="{{ $kategori }}" @selected(request('kategori') === $kategori)>{{ $kategori }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1.5">Status</label>
                    <select name="status" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm">
                        <option value="">Semua status</option>
                        @foreach(['Tersedia', 'Dipinjam', 'Dibooking'] as $opsi)
                            <option value="{{ $opsi }}" @selected(request('status') === $opsi)>{{ $opsi }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="md:col-span-4 flex gap-3">
                    <button type="submit" class="px-4 py-2 bg-slate-900 text-white text-sm font-semibold rounded-xl">Terapkan Filter</button>
                    <a href="{{ route('admin.books.index') }}" class="px-4 py-2 bg-slate-100 text-slate-600 text-sm font-semibold rounded-xl">Reset</a>
                </div>
            </form>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
            <div class="p-4 border-b border-slate-200 text-sm font-semibold text-slate-700">Total: {{ $buku->count() }} judul buku</div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-slate-400 uppercase text-xs font-semibold">
                        <tr>
                            <th class="p-4">Cover</th>
                            <th class="p-4">ID</th>
                            <th class="p-4">Judul</th>
                            <th class="p-4">Pengarang</th>
                            <th class="p-4">Kategori</th>
                            <th class="p-4">Stok</th>
                            <th class="p-4">Status</th>
                            <th class="p-4">Rating</th>
                            <th class="p-4">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($buku as $item)
                            @php
                                $loansPayload = $item->activeLoans->map(function ($loan) {
                                    $isTerlambat = \Carbon\Carbon::today()->greaterThan(\Carbon\Carbon::parse($loan->batasKembali)->startOfDay())
                                        || $loan->statusPengembalian === 'Terlambat';
                                    return [
                                        'idPeminjaman' => $loan->idPeminjaman,
                                        'idMember' => $loan->idMember,
                                        'namaMember' => $loan->member->nama ?? $loan->idMember,
                                        'tanggalPinjam' => $loan->tanggalPinjam,
                                        'batasKembali' => $loan->batasKembali,
                                        'isTerlambat' => $isTerlambat,
                                    ];
                                })->values();
                            @endphp
                            <tr class="hover:bg-slate-50/70">
                                <td class="p-4">@include('partials.book-cover', ['buku' => $item, 'class' => 'w-12 h-16'])</td>
                                <td class="p-4 font-mono text-xs text-slate-500">{{ $item->idBuku }}</td>
                                <td class="p-4 font-semibold text-slate-800">{{ $item->judul }}</td>
                                <td class="p-4 text-slate-600">{{ $item->pengarang }}</td>
                                <td class="p-4 text-slate-600">{{ $item->kategori }}</td>
                                <td class="p-4 whitespace-nowrap">
                                    <span class="font-bold {{ $item->stok_tersedia > 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                                        {{ $item->stok_tersedia }}
                                    </span>
                                    <span class="text-slate-400 text-xs">/ {{ $item->stok }}</span>
                                    @if($item->activeLoans->count() > 0)
                                        <p class="text-[11px] text-slate-400">{{ $item->activeLoans->count() }} dipinjam</p>
                                    @endif
                                </td>
                                <td class="p-4">
                                    <span class="px-2.5 py-1 text-xs font-semibold rounded-full
                                        {{ $item->status === 'Tersedia' ? 'bg-emerald-100 text-emerald-700' : ($item->status === 'Dipinjam' ? 'bg-blue-100 text-blue-700' : 'bg-amber-100 text-amber-700') }}">
                                        {{ $item->status }}
                                    </span>
                                </td>
                                <td class="p-4 text-amber-500 font-semibold">★ {{ $item->rating }}</td>
                                <td class="p-4">
                                    <div class="flex flex-wrap gap-2 items-center text-xs">
                                        <a href="{{ route('admin.books.show', $item->idBuku) }}" class="text-blue-600 font-semibold hover:underline">Detail</a>
                                        <a href="{{ route('admin.books.edit', $item->idBuku) }}" class="text-slate-600 font-semibold hover:underline">Edit</a>

                                        <form method="POST" action="{{ route('admin.books.status', $item->idBuku) }}">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status" value="{{ $item->status }}">
                                            <button type="submit" class="text-indigo-600 font-semibold hover:underline">Sinkron</button>
                                        </form>

                                        @if($item->activeLoans->count() > 0)
                                            <button type="button"
                                                @click='openReturnModal(@json($item->idBuku), @json($item->judul), @json(route("admin.books.return", $item->idBuku)), @json($loansPayload))'
                                                class="text-emerald-600 font-semibold hover:underline">
                                                Kembalikan ({{ $item->activeLoans->count() }})
                                            </button>
                                        @endif

                                        <form method="POST" action="{{ route('admin.books.destroy', $item->idBuku) }}" onsubmit="return confirm('Yakin ingin menghapus buku ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-rose-600 font-semibold hover:underline">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="p-10 text-center text-slate-400">Tidak ada buku yang cocok dengan filter.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Modal Pilih Peminjam Saat Pengembalian Buku -->
        <div x-show="returnModalOpen"
             x-cloak
             class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
            <div @click.outside="returnModalOpen = false"
                 class="bg-white w-full max-w-lg rounded-3xl border border-slate-200 shadow-2xl p-6 sm:p-7 space-y-5">
                <div>
                    <span class="px-2.5 py-0.5 text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 rounded-full">
                        Pengembalian Buku
                    </span>
                    <h2 class="text-lg font-extrabold text-slate-900 mt-2">Pilih Peminjam yang Mengembalikan</h2>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Buku: <strong class="text-slate-800" x-text="selectedBookTitle"></strong> (<span class="font-mono" x-text="selectedBookId"></span>)
                    </p>
                </div>

                <form method="POST" :action="selectedActionUrl" class="space-y-4">
                    @csrf
                    <div class="space-y-2.5 max-h-72 overflow-y-auto pr-1">
                        <template x-for="loan in selectedLoans" :key="loan.idPeminjaman">
                            <label class="flex items-start gap-3 p-3.5 rounded-2xl border cursor-pointer transition"
                                :class="selectedLoanId === loan.idPeminjaman ? 'border-blue-600 bg-blue-50/50' : 'border-slate-200 hover:bg-slate-50'">
                                <input type="radio" name="idPeminjaman" :value="loan.idPeminjaman" x-model="selectedLoanId" class="mt-1 text-blue-600 focus:ring-blue-600" required>
                                <div class="flex-1 text-xs space-y-1">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="font-bold text-slate-900 text-sm" x-text="loan.namaMember"></span>
                                        <span x-show="loan.isTerlambat" class="px-2 py-0.5 rounded-full bg-rose-100 text-rose-700 font-bold text-[10px]">
                                            TERLAMBAT
                                        </span>
                                        <span x-show="!loan.isTerlambat" class="px-2 py-0.5 rounded-full bg-blue-100 text-blue-700 font-semibold text-[10px]">
                                            Dipinjam
                                        </span>
                                    </div>
                                    <p class="text-slate-500">
                                        ID Pinjam: <span class="font-mono font-semibold text-slate-700" x-text="loan.idPeminjaman"></span> · Member: <span class="font-mono" x-text="loan.idMember"></span>
                                    </p>
                                    <p class="text-slate-500">
                                        Pinjam: <span x-text="loan.tanggalPinjam"></span> · Jatuh tempo: <strong :class="loan.isTerlambat ? 'text-rose-600' : 'text-slate-700'" x-text="loan.batasKembali"></strong>
                                    </p>
                                </div>
                            </label>
                        </template>
                    </div>

                    <div class="flex justify-end gap-2.5 pt-2 border-t border-slate-100">
                        <button type="button" @click="returnModalOpen = false"
                            class="px-4 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-sm font-semibold rounded-xl">
                            Batal
                        </button>
                        <button type="submit"
                            class="px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold rounded-xl shadow-sm">
                            Konfirmasi Pengembalian
                        </button>
                    </div>
                </form>
            </div>
        </div>

    </div>
@endsection