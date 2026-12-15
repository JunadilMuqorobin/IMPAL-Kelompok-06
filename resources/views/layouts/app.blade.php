<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'BukuBook') - Perpustakaan BukuBook</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
        .font-display { font-family: 'Plus Jakarta Sans', sans-serif; }
    </style>
</head>
<body class="bg-slate-50 text-slate-800 min-h-screen flex flex-col">

    @php
        $isAdmin = Auth::guard('admin')->check();
        $isMember = Auth::guard('member')->check();
        $navUser = $isAdmin ? Auth::guard('admin')->user() : ($isMember ? Auth::guard('member')->user() : null);
        $navIsPremium = $isMember && ($navUser->isPremium || $navUser->tipeMember === 'Premium');
        $navPendingBorrows = $isAdmin ? \App\Models\Peminjaman::where('statusPengembalian', 'Menunggu Konfirmasi')->count() : 0;
    @endphp

    <nav class="bg-white border-b border-slate-200 sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-3.5 flex flex-wrap gap-4 justify-between items-center">
            <div class="flex items-center gap-6">
                <a href="{{ $isAdmin ? route('admin.dashboard') : route('member.dashboard') }}" class="flex items-center gap-2.5 group">
                    <div class="p-1 rounded-xl bg-blue-50/70 border border-blue-100 group-hover:border-blue-200 transition">
                        <img src="{{ asset('images/logobbnew.jpeg') }}" alt="Logo BukuBook" class="h-8 w-8 object-contain rounded-lg">
                    </div>
                    <span class="font-display text-xl sm:text-2xl font-extrabold tracking-tight text-blue-600">BukuBook</span>
                </a>

                @if($isAdmin)
                    <div class="hidden md:flex items-center gap-1.5 text-sm font-medium">
                        <a href="{{ route('admin.dashboard') }}"
                           class="px-3 py-1.5 rounded-xl transition {{ request()->routeIs('admin.dashboard') ? 'bg-blue-50 text-blue-600 font-semibold' : 'text-slate-600 hover:text-blue-600 hover:bg-slate-50' }}">
                            Dashboard
                        </a>
                        <a href="{{ route('admin.books.index') }}"
                           class="px-3 py-1.5 rounded-xl transition {{ request()->routeIs('admin.books.index', 'admin.books.create', 'admin.books.edit', 'admin.books.show', 'admin.books.statistics') ? 'bg-blue-50 text-blue-600 font-semibold' : 'text-slate-600 hover:text-blue-600 hover:bg-slate-50' }}">
                            Kelola Buku
                        </a>
                        <a href="{{ route('admin.books.borrow-requests') }}"
                           class="px-3 py-1.5 rounded-xl transition inline-flex items-center gap-1.5 {{ request()->routeIs('admin.books.borrow-requests') ? 'bg-blue-50 text-blue-600 font-semibold' : 'text-slate-600 hover:text-blue-600 hover:bg-slate-50' }}">
                            <span>Konfirmasi Pinjam</span>
                            @if($navPendingBorrows > 0)
                                <span class="px-1.5 py-0.5 text-[10px] font-bold bg-amber-100 text-amber-700 rounded-full">{{ $navPendingBorrows }}</span>
                            @endif
                        </a>
                        <a href="{{ route('admin.premium.monitoring') }}"
                           class="px-3 py-1.5 rounded-xl transition {{ request()->routeIs('admin.premium.*') ? 'bg-blue-50 text-blue-600 font-semibold' : 'text-slate-600 hover:text-blue-600 hover:bg-slate-50' }}">
                            Monitoring Premium
                        </a>
                        <a href="{{ route('denda.index') }}"
                           class="px-3 py-1.5 rounded-xl transition {{ request()->routeIs('denda.*') ? 'bg-blue-50 text-blue-600 font-semibold' : 'text-slate-600 hover:text-blue-600 hover:bg-slate-50' }}">
                            Pembayaran Denda
                        </a>
                    </div>
                @else
                    <div class="hidden md:flex items-center gap-1.5 text-sm font-medium">
                        <a href="{{ route('member.dashboard') }}"
                           class="px-3 py-1.5 rounded-xl transition {{ request()->routeIs('member.dashboard') ? 'bg-blue-50 text-blue-600 font-semibold' : 'text-slate-600 hover:text-blue-600 hover:bg-slate-50' }}">
                            Dashboard
                        </a>
                        <a href="{{ route('member.books.index') }}"
                           class="px-3 py-1.5 rounded-xl transition {{ request()->routeIs('member.books.index', 'member.books.show') ? 'bg-blue-50 text-blue-600 font-semibold' : 'text-slate-600 hover:text-blue-600 hover:bg-slate-50' }}">
                            Katalog
                        </a>
                        <a href="{{ route('member.books.borrowed') }}"
                           class="px-3 py-1.5 rounded-xl transition {{ request()->routeIs('member.books.borrowed') ? 'bg-blue-50 text-blue-600 font-semibold' : 'text-slate-600 hover:text-blue-600 hover:bg-slate-50' }}">
                            Buku Saya
                        </a>
                        <a href="{{ route('member.books.reservations') }}"
                           class="px-3 py-1.5 rounded-xl transition {{ request()->routeIs('member.books.reservations') ? 'bg-blue-50 text-blue-600 font-semibold' : 'text-slate-600 hover:text-blue-600 hover:bg-slate-50' }}">
                            Reservasi
                        </a>
                        <a href="{{ route('member.books.reviews') }}"
                           class="px-3 py-1.5 rounded-xl transition {{ request()->routeIs('member.books.reviews') ? 'bg-blue-50 text-blue-600 font-semibold' : 'text-slate-600 hover:text-blue-600 hover:bg-slate-50' }}">
                            Ulasan Saya
                        </a>
                    </div>
                @endif
            </div>

            <div class="flex items-center gap-3">
                @if($navUser)
                    <div class="text-right hidden sm:block">
                        <p class="text-xs text-slate-400">
                            {{ $isAdmin ? 'Admin Perpustakaan' : 'Masuk sebagai' }}
                        </p>
                        <p class="text-sm font-semibold text-slate-800">
                            {{ $navUser->nama }}
                        </p>
                    </div>

                    @if($isMember)
                        @if($navIsPremium)
                            <span class="px-3 py-1 bg-gradient-to-r from-amber-500 to-amber-600 text-white text-xs font-bold rounded-full shadow-sm">★ PREMIUM</span>
                        @else
                            <span class="px-3 py-1 bg-slate-200 text-slate-700 text-xs font-semibold rounded-full">BASIC</span>
                        @endif
                    @endif
                @endif

                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="px-3.5 py-2 text-xs font-semibold text-rose-600 hover:bg-rose-50 rounded-xl transition border border-rose-200">Keluar</button>
                </form>
            </div>
        </div>

        @if($isAdmin)
            <div class="md:hidden border-t border-slate-100 px-4 py-2 flex items-center gap-2 overflow-x-auto text-xs font-semibold">
                <a href="{{ route('admin.dashboard') }}" class="px-3 py-1.5 rounded-lg shrink-0 {{ request()->routeIs('admin.dashboard') ? 'bg-blue-50 text-blue-600' : 'text-slate-600' }}">Dashboard</a>
                <a href="{{ route('admin.books.index') }}" class="px-3 py-1.5 rounded-lg shrink-0 {{ request()->routeIs('admin.books.index', 'admin.books.create', 'admin.books.edit', 'admin.books.show', 'admin.books.statistics') ? 'bg-blue-50 text-blue-600' : 'text-slate-600' }}">Kelola Buku</a>
                <a href="{{ route('admin.books.borrow-requests') }}" class="px-3 py-1.5 rounded-lg shrink-0 inline-flex items-center gap-1 {{ request()->routeIs('admin.books.borrow-requests') ? 'bg-blue-50 text-blue-600' : 'text-slate-600' }}">
                    <span>Konfirmasi Pinjam</span>
                    @if($navPendingBorrows > 0)
                        <span class="px-1.5 py-0.5 text-[10px] font-bold bg-amber-100 text-amber-700 rounded-full">{{ $navPendingBorrows }}</span>
                    @endif
                </a>
                <a href="{{ route('admin.premium.monitoring') }}" class="px-3 py-1.5 rounded-lg shrink-0 {{ request()->routeIs('admin.premium.*') ? 'bg-blue-50 text-blue-600' : 'text-slate-600' }}">Monitoring Premium</a>
                <a href="{{ route('denda.index') }}" class="px-3 py-1.5 rounded-lg shrink-0 {{ request()->routeIs('denda.*') ? 'bg-blue-50 text-blue-600' : 'text-slate-600' }}">Pembayaran Denda</a>
            </div>
        @else
            <div class="md:hidden border-t border-slate-100 px-4 py-2 flex items-center gap-2 overflow-x-auto text-xs font-semibold">
                <a href="{{ route('member.dashboard') }}" class="px-3 py-1.5 rounded-lg shrink-0 {{ request()->routeIs('member.dashboard') ? 'bg-blue-50 text-blue-600' : 'text-slate-600' }}">Dashboard</a>
                <a href="{{ route('member.books.index') }}" class="px-3 py-1.5 rounded-lg shrink-0 {{ request()->routeIs('member.books.index', 'member.books.show') ? 'bg-blue-50 text-blue-600' : 'text-slate-600' }}">Katalog</a>
                <a href="{{ route('member.books.borrowed') }}" class="px-3 py-1.5 rounded-lg shrink-0 {{ request()->routeIs('member.books.borrowed') ? 'bg-blue-50 text-blue-600' : 'text-slate-600' }}">Buku Saya</a>
                <a href="{{ route('member.books.reservations') }}" class="px-3 py-1.5 rounded-lg shrink-0 {{ request()->routeIs('member.books.reservations') ? 'bg-blue-50 text-blue-600' : 'text-slate-600' }}">Reservasi</a>
                <a href="{{ route('member.books.reviews') }}" class="px-3 py-1.5 rounded-lg shrink-0 {{ request()->routeIs('member.books.reviews') ? 'bg-blue-50 text-blue-600' : 'text-slate-600' }}">Ulasan Saya</a>
            </div>
        @endif
    </nav>

    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 flex-grow w-full space-y-6">
        @if(session('success'))
            <div class="p-4 bg-emerald-50 text-emerald-700 text-sm rounded-2xl border border-emerald-200">✓ {{ session('success') }}</div>
        @endif

        @if(session('error'))
            <div class="p-4 bg-rose-50 text-rose-700 text-sm rounded-2xl border border-rose-200">{{ session('error') }}</div>
        @endif

        @if($errors->any())
            <div class="p-4 bg-rose-50 text-rose-700 text-sm rounded-2xl border border-rose-200">
                <p class="font-semibold mb-1">Periksa kembali:</p>
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>

    <footer class="bg-white border-t border-slate-200 py-4 text-center text-xs text-slate-400">
        &copy; {{ date('Y') }} BukuBook Perpustakaan & POS System. All rights reserved.
    </footer>

</body>
</html>