@extends('layouts.app')

@section('title', 'Edit Buku')

@section('content')
    @php
        $sedangDipinjam = $buku->activeLoans->count();
        $sedangDialokasikan = $buku->activeBookings->whereNotNull('batasAmbil')->count();
        $minimalStok = max(1, $sedangDipinjam + $sedangDialokasikan);
    @endphp

    <div class="max-w-2xl mx-auto">
        <a href="{{ route('admin.books.index') }}" class="text-sm text-blue-600 font-semibold hover:underline">Kembali</a>

        <div class="bg-white rounded-2xl border border-slate-200 p-6 sm:p-8 mt-4">
            <h1 class="text-xl font-extrabold text-slate-900 mb-1">Edit Data Buku</h1>
            <p class="text-sm text-slate-500 mb-6">
                ID: <span class="font-mono">{{ $buku->idBuku }}</span> · Status: <strong>{{ $buku->status }}</strong> · Tersedia: <strong>{{ $buku->stok_tersedia }} / {{ $buku->stok }}</strong>
            </p>

            <form method="POST" action="{{ route('admin.books.update', $buku->idBuku) }}" enctype="multipart/form-data" class="space-y-4">
                @csrf
                @method('PUT')
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Judul Buku</label>
                    <input type="text" name="judul" value="{{ old('judul', $buku->judul) }}" maxlength="150" required
                        class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-600">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Pengarang</label>
                    <input type="text" name="pengarang" value="{{ old('pengarang', $buku->pengarang) }}" maxlength="100" required
                        class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-600">
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Kategori</label>
                        <input type="text" name="kategori" value="{{ old('kategori', $buku->kategori) }}" maxlength="50" required
                            class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-600">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Jumlah Stok (Eksemplar)</label>
                        <input type="number" name="stok" value="{{ old('stok', $buku->stok) }}" min="{{ $minimalStok }}" max="1000" required
                            class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-600">
                        @if($sedangDipinjam + $sedangDialokasikan > 0)
                            <p class="mt-1 text-[11px] text-slate-400">Minimal {{ $minimalStok }} ({{ $sedangDipinjam }} dipinjam, {{ $sedangDialokasikan }} antrean siap ambil).</p>
                        @endif
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Cover Buku <span class="font-normal text-slate-400">(opsional, JPG/PNG/WebP maks. 2 MB)</span></label>
                    @if($buku->cover_url)
                        <img src="{{ $buku->cover_url }}" alt="Cover {{ $buku->judul }}" class="h-28 w-auto mb-2 rounded-lg border border-slate-200 object-cover">
                        <p class="mb-2 text-[11px] text-slate-400">Biarkan kosong untuk mempertahankan cover ini.</p>
                    @endif
                    <input type="file" name="cover" accept="image/jpeg,image/png,image/webp"
                        class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-600">
                    @error('cover')
                        <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>
                <div class="pt-2 flex gap-3">
                    <button type="submit" class="px-5 py-3 bg-blue-600 text-white text-sm font-semibold rounded-xl hover:bg-blue-700">Simpan Perubahan</button>
                    <a href="{{ route('admin.books.index') }}" class="px-5 py-3 bg-slate-100 text-slate-600 text-sm font-semibold rounded-xl">Batal</a>
                </div>
            </form>
        </div>
    </div>
@endsection