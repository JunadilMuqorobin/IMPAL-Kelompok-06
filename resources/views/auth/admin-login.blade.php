<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Portal Admin - BukuBook</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
    </style>
</head>
<body class="bg-slate-50 min-h-screen flex items-center justify-center p-4 md:p-6">

    <div class="w-full max-w-4xl bg-white rounded-3xl border border-slate-200 shadow-xl overflow-hidden flex flex-col md:flex-row min-h-[580px]">

        <!-- Sisi Kiri: Branding & Identitas Portal Admin -->
        <div class="md:w-1/2 bg-gradient-to-br from-slate-900 via-slate-800 to-blue-950 p-8 md:p-12 text-white flex flex-col justify-between relative overflow-hidden">
            <div>
                <!-- Logo & Brand Link -->
                <div class="flex items-center justify-between gap-2">
                    <a href="{{ route('landing') }}" class="inline-flex items-center gap-2.5">
                        <div class="bg-white p-1.5 rounded-xl shadow-sm">
                            <img src="{{ asset('images/logobbnew.jpeg') }}" alt="Logo BukuBook" class="h-8 w-8 object-contain">
                        </div>
                        <span class="text-2xl font-bold tracking-tight text-white">BukuBook</span>
                    </a>
                    <span class="px-2.5 py-1 rounded-full bg-amber-400/15 border border-amber-400/30 text-amber-300 text-[10px] font-bold tracking-wider uppercase">
                        Admin & POS
                    </span>
                </div>

                <div class="mt-12 space-y-4">
                    <h2 class="text-3xl font-extrabold leading-tight">Portal Kendali Perpustakaan</h2>
                    <p class="text-slate-300 text-sm leading-relaxed">
                        Akses khusus petugas perpustakaan untuk mengelola katalog buku, mencatat pelunasan denda, dan memantau keanggotaan.
                    </p>
                </div>
            </div>

            <!-- Info Card Kiri: Ringkasan Modul Admin -->
            {{-- <div class="mt-8 p-4 bg-white/5 rounded-2xl backdrop-blur-md border border-white/10 text-xs space-y-2">
                <p class="font-semibold text-amber-300">Otoritas Modul Petugas:</p>
                <p class="text-slate-200">• Manajemen Koleksi & Pengembalian Buku</p>
                <p class="text-slate-200">• Kasir POS Pembayaran Denda Keterlambatan</p>
                <p class="text-slate-200">• Monitoring Transaksi Langganan Premium</p>
            </div> --}}
        </div>

        <!-- Sisi Kanan: Form Login Admin -->
        <div class="md:w-1/2 p-8 md:p-12 flex flex-col justify-between bg-white">
            <div>
                <div class="flex justify-between items-start gap-2 mb-8">
                    <div>
                        {{-- <span class="inline-block px-2.5 py-0.5 rounded-md bg-slate-100 text-slate-700 text-[11px] font-bold uppercase tracking-wider mb-1.5">
                            Akses Terbatas Petugas
                        </span> --}}
                        <h3 class="text-2xl font-bold text-slate-900">Masuk Portal Admin</h3>
                    </div>
                    <a href="{{ route('landing') }}" class="text-xs font-medium text-slate-500 hover:text-slate-900 transition shrink-0">Beranda</a>
                </div>

                @if(session('success'))
                    <div class="mb-4 p-3.5 bg-emerald-50 text-emerald-700 text-sm rounded-xl border border-emerald-200 flex items-center gap-2">
                        <span>✓</span> {{ session('success') }}
                    </div>
                @endif

                @if($errors->any())
                    <div class="mb-4 p-3.5 bg-rose-50 text-rose-600 text-sm rounded-xl border border-rose-200">
                        {{ $errors->first() }}
                    </div>
                @endif

                <form action="{{ route('admin.login') }}" method="POST" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Email Admin</label>
                        <input type="email" name="email" value="{{ old('email') }}" placeholder="admin@email.com" required
                            class="w-full px-4 py-3 bg-slate-50 border border-slate-200 text-slate-800 placeholder-slate-400 rounded-xl focus:outline-none focus:ring-2 focus:ring-slate-900 focus:bg-white transition text-sm">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Kata Sandi</label>
                        <input type="password" name="kataSandi" placeholder="••••••••" required
                            class="w-full px-4 py-3 bg-slate-50 border border-slate-200 text-slate-800 placeholder-slate-400 rounded-xl focus:outline-none focus:ring-2 focus:ring-slate-900 focus:bg-white transition text-sm">
                    </div>

                    <div class="pt-2">
                        <button type="submit"
                            class="w-full py-3.5 bg-slate-900 hover:bg-slate-800 text-white font-semibold rounded-xl shadow-md shadow-slate-200 transition duration-200 text-sm">
                            Masuk sebagai Admin
                        </button>
                    </div>
                </form>
            </div>

            <div class="mt-8 text-center pt-4 border-t border-slate-100 space-y-2">
                <p class="text-xs text-slate-400">
                    Akun admin dikelola secara internal oleh sistem perpustakaan.
                </p>
                <p class="text-xs text-slate-600">
                    Bukan petugas?
                    <a href="{{ route('login') }}" class="text-blue-600 font-semibold hover:underline">Kembali ke Portal Member</a>
                </p>
            </div>
        </div>

    </div>

</body>
</html>