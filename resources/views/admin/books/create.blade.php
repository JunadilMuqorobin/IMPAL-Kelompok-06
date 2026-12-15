@extends('layouts.app')

@section('title', 'Tambah Buku')

@section('content')
    @php
        $duplicateBook = session('duplicate_book');
    @endphp

    <div class="max-w-2xl mx-auto" x-data="{ showDuplicateModal: {{ $duplicateBook ? 'true' : 'false' }} }">
        <a href="{{ route('admin.books.index') }}" class="text-sm text-blue-600 font-semibold hover:underline">← Kembali ke daftar buku</a>

        <div class="bg-white rounded-2xl border border-slate-200 p-6 sm:p-8 mt-4">
            <h1 class="text-xl font-extrabold text-slate-900 mb-1">Tambah Buku Baru</h1>
            <p class="text-sm text-slate-500 mb-6">ID buku dibuat otomatis oleh sistem.</p>

            <form method="POST" action="{{ route('admin.books.store') }}" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Judul Buku</label>
                    <input type="text" name="judul" value="{{ old('judul') }}" maxlength="150" required
                        class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-600">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Pengarang</label>
                    <input type="text" name="pengarang" value="{{ old('pengarang') }}" maxlength="100" required
                        class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-600">
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Kategori</label>
                        <input type="text" name="kategori" value="{{ old('kategori') }}" maxlength="50" required placeholder="Contoh: Fiksi, Teknologi, Sejarah"
                            class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-600">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Jumlah Stok (Eksemplar)</label>
                        <input type="number" name="stok" value="{{ old('stok', 2) }}" min="1" max="1000" required
                            class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-600">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Cover Buku <span class="font-normal text-slate-400">(opsional, JPG/PNG/WebP maks. 2 MB)</span></label>
                    <input type="file" name="cover" accept="image/jpeg,image/png,image/webp"
                        class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-600">
                    @error('cover')
                        <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>
                <div class="pt-2 flex gap-3">
                    <button type="submit" class="px-5 py-3 bg-blue-600 text-white text-sm font-semibold rounded-xl hover:bg-blue-700">Simpan Buku</button>
                    <a href="{{ route('admin.books.index') }}" class="px-5 py-3 bg-slate-100 text-slate-600 text-sm font-semibold rounded-xl">Batal</a>
                </div>
            </form>
        </div>

        <!-- Popup Konfirmasi Judul Buku Sudah Ada di Katalog -->
        @if($duplicateBook)
            <div x-show="showDuplicateModal"
                 x-cloak
                 class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
                <div @click.outside="showDuplicateModal = false"
                     class="bg-white w-full max-w-md rounded-3xl border border-slate-200 shadow-2xl p-6 sm:p-7 space-y-5">
                    <div class="flex items-start gap-3.5">
                        <div class="w-11 h-11 rounded-2xl bg-amber-100 text-amber-600 flex items-center justify-center text-xl font-bold shrink-0">
                            !
                        </div>
                        <div class="space-y-1">
                            <span class="px-2.5 py-0.5 text-[11px] font-bold bg-amber-50 text-amber-700 border border-amber-200 rounded-full">
                                Judul Sudah Terdaftar
                            </span>
                            <h2 class="text-lg font-extrabold text-slate-900">Buku Sudah Tersedia di Katalog</h2>
                        </div>
                    </div>

                    <div class="p-4 bg-slate-50 rounded-2xl border border-slate-200/80 text-sm text-slate-600 space-y-2">
                        <p>
                            Buku dengan judul <strong class="text-slate-900">"{{ $duplicateBook['judul'] }}"</strong> telah tersedia di katalog (ID: <span class="font-mono font-semibold text-slate-800">{{ $duplicateBook['idBuku'] }}</span> · Stok saat ini: <strong>{{ $duplicateBook['stok'] }} eksemplar</strong>), sehingga tidak dapat ditambahkan sebagai buku baru.
                        </p>
                        <p class="font-medium text-slate-800 pt-1">
                            Apakah Anda ingin mengedit katalog buku dengan judul <strong class="text-blue-600">"{{ $duplicateBook['judul'] }}"</strong>?
                        </p>
                    </div>

                    <div class="flex flex-col-reverse sm:flex-row justify-end gap-2.5 pt-1">
                        <button type="button" @click="showDuplicateModal = false"
                            class="px-4 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-sm font-semibold rounded-xl transition">
                            Tidak, Ubah Judul
                        </button>
                        <a href="{{ route('admin.books.edit', $duplicateBook['idBuku']) }}"
                            class="px-5 py-2.5 bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold rounded-xl text-center shadow-sm transition">
                            Ya, Edit Buku Ini
                        </a>
                    </div>
                </div>
            </div>
        @endif
    </div>
@endsection