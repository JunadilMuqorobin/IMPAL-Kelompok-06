<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BukuBook — Sistem Perpustakaan Modern & Keanggotaan Digital</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
        h1, h2, h3, .font-display { font-family: 'Plus Jakarta Sans', sans-serif; }

        .parallax-library {
            background-image: url("{{ asset('images/Telkom-University-Purwokerto-Perpustakaan.webp') }}");
            background-position: center;
            background-repeat: no-repeat;
            background-size: cover;
            background-attachment: scroll;
        }
        @media (min-width: 768px) {
            .parallax-library {
                background-attachment: fixed;
            }
        }
    </style>
</head>
<body class="bg-slate-50 text-slate-800 antialiased selection:bg-blue-600 selection:text-white">

    <!-- Navbar -->
    <nav class="bg-white/90 backdrop-blur-md border-b border-slate-200/80 sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 py-3.5 flex justify-between items-center gap-4">
            <a href="#" class="flex items-center gap-2.5 group">
                <div class="p-1 rounded-xl bg-blue-50/70 border border-blue-100 group-hover:border-blue-200 transition">
                    <img src="{{ asset('images/logobbnew.jpeg') }}" alt="Logo BukuBook" class="h-8 w-8 object-contain rounded-lg">
                </div>
                <span class="font-display text-xl sm:text-2xl font-extrabold tracking-tight text-blue-600">BukuBook</span>
            </a>

            <div class="flex items-center gap-2 sm:gap-3">
                <a href="{{ route('login') }}"
                   class="px-3.5 sm:px-5 py-2 text-xs sm:text-sm font-semibold text-slate-700 hover:text-blue-600 hover:bg-blue-50/80 rounded-xl transition">
                    Masuk
                </a>
                <a href="{{ route('signup') }}"
                   class="px-4 sm:px-5 py-2 text-xs sm:text-sm font-semibold text-white bg-blue-600 hover:bg-blue-700 rounded-xl shadow-sm shadow-blue-200 transition">
                    Daftar Member
                </a>
                <a href="{{ route('admin.login') }}"
                   class="hidden sm:inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-semibold text-slate-600 hover:text-slate-900 bg-slate-100 hover:bg-slate-200/80 rounded-xl transition border border-slate-200">
                    <span class="w-1.5 h-1.5 rounded-full bg-slate-500"></span>
                    Portal Admin
                </a>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="relative overflow-hidden">
        <!-- Dekorasi Ambient Lembut -->
        <div aria-hidden="true" class="pointer-events-none absolute -top-24 -left-24 w-96 h-96 rounded-full bg-blue-100/60 blur-3xl"></div>
        <div aria-hidden="true" class="pointer-events-none absolute top-32 right-0 w-80 h-80 rounded-full bg-indigo-100/50 blur-3xl"></div>

        <div class="relative max-w-7xl mx-auto px-6 py-16 md:py-24 flex flex-col md:flex-row items-center justify-between gap-12">
            <!-- Sisi Kiri: Headline & CTA Utama -->
            <div class="md:w-1/2 text-center md:text-left space-y-6">
                {{-- <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-blue-50 border border-blue-100 text-blue-700 text-xs font-semibold">
                    <span class="w-2 h-2 rounded-full bg-blue-600"></span>
                    Perpustakaan Terintegrasi &amp; POS System
                </div> --}}

                <h1 class="text-4xl sm:text-5xl font-extrabold text-slate-900 leading-[1.15] tracking-tight">
                    Akses Ribuan Buku &amp; Nikmati Layanan <span class="text-blue-600">Premium</span>
                </h1>

                <p class="text-slate-600 text-base sm:text-lg leading-relaxed max-w-xl mx-auto md:mx-0">
                    Pinjam buku favoritmu secara mandiri, atur pemesanan buku prioritas, dan nikmati benefit keanggotaan Premium hingga 5 buku sekaligus!
                </p>

                <div class="flex flex-wrap gap-3.5 pt-2 justify-center md:justify-start">
                    <a href="{{ route('login') }}"
                       class="inline-flex items-center gap-2 px-7 py-3.5 bg-blue-600 text-white text-sm font-semibold rounded-xl hover:bg-blue-700 shadow-lg shadow-blue-600/20 transition">
                        Mulai Pinjam Buku
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3"/>
                        </svg>
                    </a>
                    <a href="#fitur"
                       class="px-7 py-3.5 bg-white text-slate-700 text-sm font-semibold rounded-xl border border-slate-200 hover:border-slate-300 hover:bg-slate-100/70 transition">
                        Lihat Fitur Keanggotaan
                    </a>
                </div>

                <!-- Mini Trust Indicators -->
                <div class="pt-4 flex flex-wrap items-center justify-center md:justify-start gap-6 text-xs text-slate-500">
                    <div class="flex items-center gap-1.5">
                        <span class="text-emerald-600 font-bold">✓</span> Pendaftaran Gratis
                    </div>
                    <div class="flex items-center gap-1.5">
                        <span class="text-emerald-600 font-bold">✓</span> Cek Stok Real-Time
                    </div>
                    <div class="flex items-center gap-1.5">
                        <span class="text-emerald-600 font-bold">✓</span> Aktivasi Cashless Instan
                    </div>
                </div>
            </div>

            <!-- Sisi Kanan: Kartu Sorotan Keanggotaan Premium -->
            <div class="w-full md:w-5/12">
                <div class="bg-white rounded-3xl p-7 sm:p-8 border border-slate-200/90 shadow-xl shadow-slate-200/60 relative overflow-hidden">
                    <div class="absolute top-0 inset-x-0 h-1.5 bg-gradient-to-r from-blue-600 via-indigo-600 to-amber-400"></div>

                    {{-- <div class="flex items-center justify-between gap-2 mb-5"> --}}
                        {{-- <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-amber-50 border border-amber-200/80 text-amber-700 text-xs font-bold">
                            ★ Keuntungan Akun Premium
                        </span> --}}
                        {{-- <span class="text-xs font-semibold text-blue-600 bg-blue-50 px-2.5 py-1 rounded-lg">
                            Akses Penuh
                        </span> --}}
                    {{-- </div> --}}

                    <h3 class="text-2xl font-extrabold text-slate-900">Upgrade Ke Premium!</h3>
                    <p class="text-xs sm:text-sm text-slate-500 mt-1">
                        Dirancang untuk pembaca aktif yang membutuhkan kuota dan fleksibilitas lebih.
                    </p>

                    <ul class="mt-6 space-y-3.5 text-sm text-slate-700">
                        <li class="flex items-start gap-3">
                            <span class="mt-0.5 w-5 h-5 rounded-full bg-blue-50 text-blue-600 flex items-center justify-center text-xs font-bold shrink-0">✓</span>
                            <span>Pinjam hingga <strong>5 buku sekaligus</strong> dalam satu waktu</span>
                        </li>
                        <li class="flex items-start gap-3">
                            <span class="mt-0.5 w-5 h-5 rounded-full bg-blue-50 text-blue-600 flex items-center justify-center text-xs font-bold shrink-0">✓</span>
                            <span>Masa pinjam lebih lama hingga <strong>30 Hari</strong></span>
                        </li>
                        <li class="flex items-start gap-3">
                            <span class="mt-0.5 w-5 h-5 rounded-full bg-blue-50 text-blue-600 flex items-center justify-center text-xs font-bold shrink-0">✓</span>
                            <span>Akses penuh fitur <strong>Booking &amp; Antrean Buku</strong></span>
                        </li>
                        <li class="flex items-start gap-3">
                            <span class="mt-0.5 w-5 h-5 rounded-full bg-blue-50 text-blue-600 flex items-center justify-center text-xs font-bold shrink-0">✓</span>
                            <span>Diskon promo khusus &amp; aktivasi instan via pembayaran cashless</span>
                        </li>
                    </ul>

                    <div class="mt-7 pt-5 border-t border-slate-100 flex items-center justify-between gap-4">
                        <div>
                            <p class="text-[11px] uppercase tracking-wider font-semibold text-slate-400">Mulai Dari</p>
                            <p class="text-lg font-extrabold text-slate-900">Rp 20.000 <span class="text-xs font-normal text-slate-500">/ 30 hari</span></p>
                        </div>
                        <a href="{{ route('login') }}" class="px-4 py-2.5 bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold rounded-xl transition">
                            Gabung Sekarang
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Parallax Banner Perpustakaan -->
    <section aria-label="Suasana Perpustakaan BukuBook" class="parallax-library relative overflow-hidden border-y border-slate-200">
        <div class="absolute inset-0 bg-gradient-to-r from-slate-900/90 via-slate-900/75 to-blue-950/80"></div>

        <div class="relative max-w-7xl mx-auto px-6 py-20 md:py-28 flex flex-col md:flex-row items-center justify-between gap-10 text-white">
            <div class="max-w-2xl text-center md:text-left space-y-4">
                <span class="inline-block px-3.5 py-1 rounded-full bg-white/15 backdrop-blur-md border border-white/20 text-xs font-semibold tracking-wide text-blue-200">
                    Ruang Literasi Modern &amp; Terintegrasi
                </span>
                <h2 class="text-3xl md:text-4xl font-extrabold leading-tight">
                    Jelajahi Koleksi Fisik &amp; Digital dalam Satu Ekosistem
                </h2>
                <p class="text-slate-200 text-sm md:text-base leading-relaxed">
                    Cek ketersediaan rak secara real-time, pesan antrean buku favorit sebelum kehabisan, dan nikmati kenyamanan membaca di ruang perpustakaan yang modern.
                </p>
            </div>

            <!-- Highlight Pill Kaca -->
            <div class="grid grid-cols-1 sm:grid-cols-3 md:grid-cols-1 gap-3.5 w-full md:w-72 shrink-0">
                <div class="px-5 py-4 rounded-2xl bg-white/10 backdrop-blur-md border border-white/15 hover:bg-white/15 transition">
                    <p class="text-[11px] uppercase tracking-wider text-blue-200 font-semibold">Katalog Real-Time</p>
                    <p class="text-sm font-bold text-white mt-0.5">Status Rak Terpantau</p>
                </div>
                <div class="px-5 py-4 rounded-2xl bg-white/10 backdrop-blur-md border border-white/15 hover:bg-white/15 transition">
                    <p class="text-[11px] uppercase tracking-wider text-blue-200 font-semibold">Aktivasi Instan</p>
                    <p class="text-sm font-bold text-white mt-0.5">Pembayaran Cashless</p>
                </div>
                <div class="px-5 py-4 rounded-2xl bg-white/10 backdrop-blur-md border border-white/15 hover:bg-white/15 transition">
                    <p class="text-[11px] uppercase tracking-wider text-blue-200 font-semibold">Reservasi Prioritas</p>
                    <p class="text-sm font-bold text-white mt-0.5">Antrean Otomatis</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Cards Fitur Paket (3 Kartu) -->
    <section id="fitur" class="bg-white py-20 md:py-24">
        <div class="max-w-7xl mx-auto px-6">
            <div class="text-center max-w-2xl mx-auto mb-14">
                <span class="px-3 py-1 text-xs font-semibold text-blue-700 bg-blue-50 rounded-full">
                    Pilihan Keanggotaan
                </span>
                <h2 class="text-3xl sm:text-4xl font-extrabold text-slate-900 mt-3">Pilih Tipe Keanggotaan</h2>
                <p class="text-slate-500 mt-2.5 text-sm sm:text-base">
                    Dapatkan fleksibilitas membaca dan kuota peminjaman sesuai kebutuhanmu.
                </p>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-7 max-w-6xl mx-auto items-stretch">
                <!-- Card 1: Basic -->
                <div class="border border-slate-200 rounded-3xl p-7 sm:p-8 bg-slate-50/70 hover:border-slate-300 transition flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="text-xl font-extrabold text-slate-900">Member Basic</h3>
                            <span class="px-2.5 py-1 text-[11px] font-semibold bg-slate-200/80 text-slate-700 rounded-full">Standar</span>
                        </div>
                        <p class="text-slate-500 text-sm mt-1">Layanan gratis standar perpustakaan</p>
                        <div class="my-6 pb-6 border-b border-slate-200/80">
                            <span class="text-3xl sm:text-4xl font-extrabold text-slate-900">Gratis</span>
                            <span class="text-xs text-slate-400 ml-1">selamanya</span>
                        </div>
                        <ul class="space-y-3.5 text-sm text-slate-600 mb-8">
                            <li class="flex items-center gap-2.5">
                                <span class="text-emerald-600 font-bold">✓</span> Maksimal pinjam <strong>1 buku</strong>
                            </li>
                            <li class="flex items-center gap-2.5">
                                <span class="text-emerald-600 font-bold">✓</span> Durasi pinjam <strong>7 hari</strong>
                            </li>
                            <li class="flex items-center gap-2.5">
                                <span class="text-emerald-600 font-bold">✓</span> Pencarian Katalog &amp; Ulasan Buku
                            </li>
                            <li class="flex items-center gap-2.5 text-slate-400">
                                <span>✕</span> <span class="line-through">Akses Booking &amp; Antrean Buku</span>
                            </li>
                        </ul>
                    </div>
                    <a href="{{ route('signup') }}"
                       class="block text-center w-full py-3.5 bg-white hover:bg-slate-100 text-slate-800 border border-slate-300 font-semibold text-sm rounded-xl transition">
                        PIlih Basic
                    </a>
                </div>

                <!-- Card 2: Premium 30 Hari (POPULER) -->
                <div class="border-2 border-blue-600 rounded-3xl p-7 sm:p-8 bg-white relative shadow-xl shadow-blue-100/70 flex flex-col justify-between">
                    <span class="absolute -top-3.5 right-6 bg-gradient-to-r from-blue-600 to-indigo-600 text-white text-xs font-bold px-3.5 py-1 rounded-full shadow-sm">
                        ★ POPULER
                    </span>
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="text-xl font-extrabold text-blue-600">Member Premium</h3>
                            <span class="px-2.5 py-1 text-[11px] font-semibold bg-blue-50 text-blue-700 rounded-full">30 Hari</span>
                        </div>
                        <p class="text-slate-500 text-sm mt-1">Akses penuh dan prioritas utama</p>
                        <div class="my-6 pb-6 border-b border-slate-100">
                            <span class="text-3xl sm:text-4xl font-extrabold text-slate-900">Rp 20.000</span>
                            <span class="text-xs text-slate-500 ml-1">/ 30 hari</span>
                        </div>
                        <ul class="space-y-3.5 text-sm text-slate-700 mb-8">
                            <li class="flex items-center gap-2.5">
                                <span class="text-blue-600 font-bold">✓</span> Maksimal pinjam <strong>5 buku</strong> sekaligus
                            </li>
                            <li class="flex items-center gap-2.5">
                                <span class="text-blue-600 font-bold">✓</span> Durasi pinjam <strong>30 hari</strong> per buku
                            </li>
                            <li class="flex items-center gap-2.5">
                                <span class="text-blue-600 font-bold">✓</span> Fitur <strong>Booking &amp; Prioritas Antrean</strong>
                            </li>
                            <li class="flex items-center gap-2.5">
                                <span class="text-blue-600 font-bold">✓</span> Promo Diskon khusus transaksi
                            </li>
                        </ul>
                    </div>
                    <a href="{{ route('login') }}"
                       class="block text-center w-full py-3.5 bg-blue-600 hover:bg-blue-700 text-white font-semibold text-sm rounded-xl shadow-md shadow-blue-200 transition">
                        Pilih Premium
                    </a>
                </div>

                <!-- Card 3: Premium 6 Bulan (180 Hari) -->
                <div class="border border-slate-200 rounded-3xl p-7 sm:p-8 bg-white hover:border-blue-300 transition flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="text-xl font-extrabold text-slate-900">Member Ultimate</h3>
                            <span class="px-2.5 py-1 text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200/80 rounded-full">
                                Hemat 16.6%
                            </span>
                        </div>
                        <p class="text-slate-500 text-sm mt-1">Langganan jangka panjang lebih hemat</p>
                        <div class="my-6 pb-6 border-b border-slate-100">
                            <span class="text-3xl sm:text-4xl font-extrabold text-slate-900">Rp 100.000</span>
                            <span class="text-xs text-slate-500 ml-1">/ 180 hari</span>
                        </div>
                        <ul class="space-y-3.5 text-sm text-slate-700 mb-8">
                            <li class="flex items-center gap-2.5">
                                <span class="text-blue-600 font-bold">✓</span> Semua benefit <strong>Member Premium</strong>
                            </li>
                            <li class="flex items-center gap-2.5">
                                <span class="text-blue-600 font-bold">✓</span> Masa aktif penuh <strong>180 hari</strong>
                            </li>
                            <li class="flex items-center gap-2.5">
                                <span class="text-blue-600 font-bold">✓</span> Maksimal <strong>5 buku</strong> (durasi 30 hari/buku)
                            </li>
                            <li class="flex items-center gap-2.5">
                                <span class="text-emerald-600 font-bold">✓</span> Hemat <strong>Rp20.000</strong> dari paket premium
                            </li>
                        </ul>
                    </div>
                    <a href="{{ route('login') }}"
                       class="block text-center w-full py-3.5 bg-slate-900 hover:bg-slate-800 text-white font-semibold text-sm rounded-xl transition">
                        Pilih Ultimate
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-slate-900 text-slate-400 border-t border-slate-800">
        <div class="max-w-7xl mx-auto px-6 py-10 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs sm:text-sm">
            <div class="flex items-center gap-2.5">
                <img src="{{ asset('images/logobbnew.jpeg') }}" alt="Logo BukuBook" class="h-7 w-7 object-contain rounded-md bg-white p-0.5">
                <span class="font-display font-bold text-white text-base">BukuBook</span>
                <span class="text-slate-500 hidden sm:inline">• Perpustakaan &amp; POS System</span>
            </div>

            <div class="flex items-center gap-5 text-xs">
                <a href="{{ route('login') }}" class="hover:text-white transition">Masuk Member</a>
                <a href="{{ route('signup') }}" class="hover:text-white transition">Daftar Akun</a>
                <a href="{{ route('admin.login') }}" class="hover:text-white transition">Portal Admin</a>
            </div>
        </div>
        <div class="border-t border-slate-800/80 py-4 text-center text-xs text-slate-500">
            &copy; {{ date('Y') }} BukuBook Perpustakaan &amp; POS System. All rights reserved.
        </div>
    </footer>

</body>
</html>