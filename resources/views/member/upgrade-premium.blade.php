<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Upgrade Member Premium | BukuBook</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
        @media print {
            @page {
                margin: 12mm;
            }
            html, body {
                height: auto !important;
                min-height: 0 !important;
                background: #ffffff !important;
                display: block !important;
            }
            nav,
            footer,
            .no-print,
            main .grid > div:first-child,
            main .space-y-6 > div:not(#area-struk-cetak) {
                display: none !important;
            }
            main,
            main .grid,
            main .space-y-6 {
                display: block !important;
                padding: 0 !important;
                margin: 0 !important;
                max-width: 100% !important;
            }
            #area-struk-cetak, #area-struk-cetak * {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            #area-struk-cetak {
                position: static !important;
                width: 380px;
                max-width: 100%;
                margin: 20px auto 0 auto;
                box-shadow: none !important;
                page-break-inside: avoid;
                break-inside: avoid;
            }
        }
    </style>
</head>
<body class="bg-slate-50 text-slate-800 min-h-screen flex flex-col">

    <!-- Top Navigation Bar -->
    <nav class="bg-white border-b border-slate-200 sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-3.5 flex justify-between items-center">
            <div class="flex items-center gap-5">
                <a href="{{ route('member.dashboard') }}" class="flex items-center gap-2">
                    <div class="p-1 rounded-xl bg-blue-50/70 border border-blue-100 group-hover:border-blue-200 transition">
                        <img src="{{ asset('images/logobbnew.jpeg') }}" alt="Logo BukuBook" class="h-8 w-8 object-contain rounded-lg">
                    </div>
                    <span class="font-display text-xl sm:text-2xl font-extrabold tracking-tight text-blue-600">BukuBook</span>
                </a>
            </div>

            <div class="flex items-center gap-4">
                @if ($member)
                    <div class="text-right hidden sm:block">
                        <p class="text-xs text-slate-400">ID Member: <span class="font-semibold text-slate-600">{{ $member->idMember }}</span></p>
                        <p class="text-sm font-semibold text-slate-800">{{ $member->nama }}</p>
                    </div>
                    @if ($member->isPremium)
                        <span class="px-3 py-1 bg-gradient-to-r from-amber-500 to-amber-600 text-white text-xs font-bold rounded-full shadow-sm">★ PREMIUM</span>
                    @else
                        <span class="px-3 py-1 bg-slate-200 text-slate-700 text-xs font-semibold rounded-full">BASIC</span>
                    @endif
                @endif
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="px-3.5 py-2 text-xs font-semibold text-rose-600 hover:bg-rose-50 rounded-xl transition border border-rose-200">Keluar</button>
                </form>
            </div>
        </div>
    </nav>

    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 flex-grow w-full space-y-8">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">

            <!-- Kolom Kiri: Form Checkout Langganan -->
            <div class="lg:col-span-2 bg-white rounded-3xl shadow-sm border border-slate-200 p-6 sm:p-8">
                <div class="mb-6">
                    <h1 class="text-2xl font-bold text-slate-900">Upgrade ke BukuBook Premium</h1>
                    <p class="text-sm text-slate-500 mt-1">
                        Pinjam hingga 5 buku sekaligus, durasi 30 hari, dan akses fitur Booking Antrean Prioritas. Aktivasi otomatis setelah pembayaran cashless via Midtrans.
                    </p>
                </div>

                <!-- Notifikasi Sukses -->
                @if (session('success'))
                    <div class="mb-6 bg-emerald-50 border-l-4 border-emerald-500 p-4 rounded-r-lg">
                        <p class="text-sm font-semibold text-emerald-800">{{ session('success') }}</p>
                    </div>
                @endif

                <!-- Notifikasi Pending Midtrans (Muncul jika user menutup popup sebelum bayar) -->
                <div id="alert-pending" class="hidden mb-6 bg-amber-50 border-l-4 border-amber-500 p-4 rounded-r-lg">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                        <div>
                            <p class="text-sm font-bold text-amber-800">Menunggu Penyelesaian Pembayaran</p>
                            <p id="pending-text" class="text-xs text-amber-700 mt-0.5">Selesaikan pembayaran pada Midtrans Sandbox Simulator, lalu klik tombol cek status.</p>
                        </div>
                        <button type="button" id="btn-cek-status" class="px-4 py-2 rounded-xl bg-amber-600 text-white text-xs font-bold hover:bg-amber-700 transition shrink-0">
                            Cek Status Pembayaran
                        </button>
                    </div>
                </div>

                <!-- Kotak Ringkasan Error Validasi -->
                <div id="alert-errors" class="{{ $errors->any() ? '' : 'hidden' }} mb-6 bg-red-50 border-l-4 border-red-600 p-4 rounded-r-lg">
                    <h2 class="text-sm font-bold text-red-800 mb-1">Pembayaran Tidak Dapat Diproses:</h2>
                    <ul id="list-errors" class="list-disc list-inside text-sm text-red-700 space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>

                <form id="form-upgrade-premium" action="{{ route('member.premium.store') }}" method="POST" novalidate class="space-y-6">
                    @csrf

                    <!-- 1. Pilih Paket Langganan -->
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-2">
                            1. Pilih Paket Langganan <span class="text-red-500">*</span>
                        </label>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                            @foreach ($daftarPaket as $kode => $paket)
                                <label class="cursor-pointer border rounded-xl p-4 flex flex-col justify-between transition {{ old('paketLangganan') == $kode ? 'border-blue-600 bg-blue-50 ring-2 ring-blue-200' : 'border-slate-200 hover:border-blue-300' }}">
                                    <div class="flex items-center justify-between mb-2">
                                        <span class="text-xs font-bold uppercase tracking-wider text-blue-600">{{ $paket['durasi'] }} Hari</span>
                                        <input type="radio" name="paketLangganan" value="{{ $kode }}" {{ old('paketLangganan') == $kode ? 'checked' : '' }} class="text-blue-600 focus:ring-blue-500">
                                    </div>
                                    <div>
                                        <p class="font-bold text-slate-800 text-sm">{{ $paket['nama'] }}</p>
                                        <p class="text-base font-extrabold text-slate-900 mt-1">Rp {{ number_format($paket['harga'], 0, ',', '.') }}</p>
                                    </div>
                                </label>
                            @endforeach
                        </div>
                        <p id="err-paketLangganan" class="mt-1.5 text-xs font-medium text-red-600 {{ $errors->has('paketLangganan') ? '' : 'hidden' }}">{{ $errors->first('paketLangganan') }}</p>
                    </div>

                    <!-- 2. Metode Pembayaran Cashless -->
                    <div>
                        <label for="metodePembayaran" class="block text-sm font-semibold text-slate-700 mb-1">
                            2. Metode Pembayaran Cashless (Payment Gateway) <span class="text-red-500">*</span>
                        </label>
                        <select
                            id="metodePembayaran"
                            name="metodePembayaran"
                            class="w-full rounded-xl border px-4 py-2.5 text-sm focus:outline-none focus:ring-2 {{ $errors->has('metodePembayaran') ? 'border-red-500 bg-red-50 focus:ring-red-200' : 'border-slate-300 focus:border-blue-500 focus:ring-blue-200' }}"
                        >
                            <option value="">-- Pilih Metode Pembayaran Non-Tunai --</option>
                            <option value="QRIS" {{ old('metodePembayaran') == 'QRIS' ? 'selected' : '' }}>QRIS (GoPay, OVO, DANA, ShopeePay, Mobile Banking)</option>
                            <option value="Virtual Account" {{ old('metodePembayaran') == 'Virtual Account' ? 'selected' : '' }}>Virtual Account (BCA, Mandiri, BNI, BRI)</option>
                            <option value="Transfer E-Wallet" {{ old('metodePembayaran') == 'Transfer E-Wallet' ? 'selected' : '' }}>Transfer E-Wallet Instan</option>
                        </select>
                        <p id="err-metodePembayaran" class="mt-1.5 text-xs font-medium text-red-600 {{ $errors->has('metodePembayaran') ? '' : 'hidden' }}">{{ $errors->first('metodePembayaran') }}</p>
                    </div>

                    <!-- 3. Nomor HP / Akun E-Wallet -->
                    <div>
                        <label for="nomorAkun" class="block text-sm font-semibold text-slate-700 mb-1">
                            3. Nomor HP / E-Wallet Konfirmasi Pembayaran <span class="text-red-500">*</span>
                        </label>
                        <input
                            type="text"
                            id="nomorAkun"
                            name="nomorAkun"
                            value="{{ old('nomorAkun') }}"
                            placeholder="Contoh: 081234567890"
                            class="w-full rounded-xl border px-4 py-2.5 text-sm focus:outline-none focus:ring-2 {{ $errors->has('nomorAkun') ? 'border-red-500 bg-red-50 focus:ring-red-200' : 'border-slate-300 focus:border-blue-500 focus:ring-blue-200' }}"
                        >
                        <p id="err-nomorAkun" class="mt-1.5 text-xs font-medium text-red-600 {{ $errors->has('nomorAkun') ? '' : 'hidden' }}">{{ $errors->first('nomorAkun') }}</p>
                    </div>

                    <!-- 4. Kode Voucher Promo (Opsional) -->
                    <div>
                        <label for="kodeVoucher" class="block text-sm font-semibold text-slate-700 mb-1">
                            4. Kode Voucher Promo <span class="text-slate-400 font-normal">(Opsional)</span>
                        </label>
                        <input
                            type="text"
                            id="kodeVoucher"
                            name="kodeVoucher"
                            value="{{ old('kodeVoucher') }}"
                            placeholder="Masukkan kode voucher (contoh: HEMAT20)"
                            class="w-full rounded-xl border px-4 py-2.5 text-sm focus:outline-none focus:ring-2 {{ $errors->has('kodeVoucher') ? 'border-red-500 bg-red-50 focus:ring-red-200' : 'border-slate-300 focus:border-blue-500 focus:ring-blue-200' }}"
                        >
                        <p id="err-kodeVoucher" class="mt-1.5 text-xs font-medium text-red-600 {{ $errors->has('kodeVoucher') ? '' : 'hidden' }}">{{ $errors->first('kodeVoucher') }}</p>
                    </div>

                    <!-- 5. Syarat & Ketentuan -->
                    <div class="pt-1">
                        <label class="inline-flex items-start space-x-2.5 cursor-pointer">
                            <input
                                type="checkbox"
                                name="syaratKetentuan"
                                value="1"
                                {{ old('syaratKetentuan') ? 'checked' : '' }}
                                class="mt-1 rounded border-slate-300 text-blue-600 focus:ring-blue-500"
                            >
                            <span class="text-xs text-slate-600 leading-relaxed">
                                Saya menyetujui Syarat & Ketentuan layanan BukuBook Premium dan memahami bahwa aktivasi keanggotaan dilakukan secara otomatis setelah pembayaran terverifikasi.
                            </span>
                        </label>
                        <p id="err-syaratKetentuan" class="mt-1 text-xs font-medium text-red-600 {{ $errors->has('syaratKetentuan') ? '' : 'hidden' }}">{{ $errors->first('syaratKetentuan') }}</p>
                    </div>

                    <!-- Tombol Bayar -->
                    <div class="pt-4 border-t border-slate-100 flex items-center justify-between">
                        <span class="text-xs text-slate-400">Pembayaran terenkripsi via Midtrans</span>
                        <button type="submit" id="btn-submit-bayar" class="px-6 py-3 rounded-xl bg-blue-600 text-white text-sm font-bold hover:bg-blue-700 shadow-sm transition">
                            Bayar Sekarang & Aktifkan Premium
                        </button>
                    </div>
                </form>
            </div>

            <!-- Kolom Kanan: E-Receipt / Struk Digital & Riwayat -->
            <div class="space-y-6">
                <div id="area-struk-cetak">
                    @if (session('struk_digital'))
                        @php $struk = (object) session('struk_digital'); @endphp
                        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6 sm:p-8 text-xs sm:text-sm">
                            <!-- Header Struk (Konsisten dengan Struk Denda) -->
                            <div class="text-center">
                                <h2 class="text-base sm:text-lg font-extrabold tracking-wide text-slate-900 uppercase">BUKUBOOK LIBRARY</h2>
                                <p class="text-xs text-slate-500 mt-1">Bukti Pembayaran Langganan Premium</p>
                                <p class="text-xs font-mono text-slate-500 tracking-wider mt-2">{{ $struk->noReferensi }}</p>
                            </div>

                            <hr class="border-dashed border-slate-200 my-5">

                            <!-- Detail Transaksi -->
                            <div class="space-y-2.5">
                                <div class="flex justify-between items-center gap-4">
                                    <span class="text-slate-500">ID Struk</span>
                                    <span class="font-bold text-slate-900">{{ $struk->idStruk }}</span>
                                </div>
                            <div class="flex justify-between items-center gap-4">
                                <span class="text-slate-500">Tanggal Bayar</span>
                                <span class="text-slate-800">
                                    {{ \Carbon\Carbon::parse($struk->tanggalCetak)->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB
                                </span>
                            </div>
                                @if ($member)
                                    <div class="flex justify-between items-center gap-4">
                                        <span class="text-slate-500">Nama Member</span>
                                        <span class="font-bold text-slate-900">{{ $member->nama }}</span>
                                    </div>
                                @endif
                                <div class="flex justify-between items-start gap-4">
                                    <span class="text-slate-500 shrink-0">Rincian</span>
                                    <span class="text-slate-800 text-right leading-relaxed">{{ $struk->rincianTransaksi }}</span>
                                </div>
                            </div>

                            <hr class="border-dashed border-slate-200 my-5">

                            <!-- Ringkasan Pembayaran -->
                            <div class="space-y-2.5">
                                <div class="flex justify-between items-center gap-4">
                                    <span class="font-bold text-slate-900">Total Dibayar</span>
                                    <span class="font-bold text-slate-900">Rp {{ number_format($struk->totalBiaya, 0, ',', '.') }}</span>
                                </div>
                                <div class="flex justify-between items-center gap-4">
                                    <span class="text-slate-500">Metode Bayar</span>
                                    <span class="text-slate-800">Cashless (Midtrans)</span>
                                </div>
                                <div class="flex justify-between items-center gap-4">
                                    <span class="text-slate-500">Status</span>
                                    <span class="text-slate-800 font-semibold">Lunas</span>
                                </div>
                            </div>

                            <hr class="border-dashed border-slate-200 mt-5">

                            <!-- Tombol Cetak (Tersembunyi Saat Print) -->
                            <div class="mt-5 no-print">
                                <button type="button" onclick="window.print()" class="w-full py-2.5 px-4 rounded-xl bg-emerald-600 text-white text-xs font-bold hover:bg-emerald-700 transition shadow-sm cursor-pointer">
                                    Cetak Struk / Simpan PDF
                                </button>
                            </div>
                        </div>
                    @endif
                </div>

                <div class="bg-white rounded-3xl shadow-sm border border-slate-200 p-6">
                    <h3 class="text-sm font-bold text-slate-800 border-b border-slate-100 pb-3 mb-3">
                        Riwayat Langganan Anda
                    </h3>
                    @if ($riwayatMember->isEmpty())
                        <p class="text-xs text-slate-400">Belum ada riwayat transaksi langganan.</p>
                    @else
                        <ul class="divide-y divide-slate-100 text-xs">
                            @foreach ($riwayatMember as $trx)
                                <li class="py-2.5">
                                    <div class="flex justify-between font-semibold text-slate-800">
                                        <span>{{ $trx->idTransaksiPremium }}</span>
                                        <span class="text-blue-600">Rp {{ number_format($trx->totalBayar, 0, ',', '.') }}</span>
                                    </div>
                                    <p class="text-slate-500 mt-0.5">{{ $trx->metodePembayaran }}</p>
                                    <p class="text-slate-400">Aktif s/d: {{ $trx->masaBerlakuHingga }}</p>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>
        </div>
    </main>

    <!-- Simple Footer -->
    <footer class="bg-white border-t border-slate-200 py-4 text-center text-xs text-slate-400">
        &copy; {{ date('Y') }} BukuBook Perpustakaan & POS System. All rights reserved.
    </footer>

    <!-- Midtrans Snap Sandbox JS -->
    <script src="https://app.sandbox.midtrans.com/snap/snap.js" data-client-key="{{ config('services.midtrans.client_key') }}"></script>

    <script>
        const formUpgrade = document.getElementById('form-upgrade-premium');
        const btnSubmit = document.getElementById('btn-submit-bayar');
        const alertErrors = document.getElementById('alert-errors');
        const listErrors = document.getElementById('list-errors');
        const alertPending = document.getElementById('alert-pending');
        const btnCekStatus = document.getElementById('btn-cek-status');
        const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

        let currentOrderId = null;

        function resetErrors() {
            alertErrors.classList.add('hidden');
            listErrors.innerHTML = '';
            ['paketLangganan', 'metodePembayaran', 'nomorAkun', 'kodeVoucher', 'syaratKetentuan'].forEach(field => {
                const el = document.getElementById('err-' + field);
                if (el) {
                    el.textContent = '';
                    el.classList.add('hidden');
                }
            });
        }

        function showErrors(errorsObj) {
            listErrors.innerHTML = '';
            alertErrors.classList.remove('hidden');

            Object.keys(errorsObj).forEach(key => {
                const messages = errorsObj[key];
                messages.forEach(msg => {
                    const li = document.createElement('li');
                    li.textContent = msg;
                    listErrors.appendChild(li);
                });

                const fieldError = document.getElementById('err-' + key);
                if (fieldError && messages.length > 0) {
                    fieldError.textContent = messages[0];
                    fieldError.classList.remove('hidden');
                }
            });

            alertErrors.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }

        async function verifikasiKeServer(orderId) {
            try {
                const res = await fetch("{{ route('member.premium.confirm') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: JSON.stringify({ order_id: orderId })
                });

                const data = await res.json();

                if (res.ok && data.redirect_url) {
                    window.location.href = data.redirect_url;
                } else {
                    showErrors({ payment_gateway: [data.message || 'Pembayaran belum terkonfirmasi lunas.'] });
                }
            } catch (err) {
                showErrors({ system: ['Terjadi kesalahan koneksi saat memverifikasi pembayaran.'] });
            }
        }

        formUpgrade.addEventListener('submit', async function (e) {
            e.preventDefault();
            resetErrors();

            const originalText = btnSubmit.textContent;
            btnSubmit.disabled = true;
            btnSubmit.textContent = 'Memproses Midtrans...';

            try {
                const formData = new FormData(formUpgrade);
                const response = await fetch(formUpgrade.action, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: formData
                });

                const data = await response.json();

                if (!response.ok) {
                    showErrors(data.errors || { system: ['Terjadi kesalahan validasi.'] });
                    return;
                }

                currentOrderId = data.order_id;

                // Buka Pop-Up Pembayaran Midtrans Sandbox
                window.snap.pay(data.snap_token, {
                    onSuccess: function () {
                        verifikasiKeServer(currentOrderId);
                    },
                    onPending: function () {
                        alertPending.classList.remove('hidden');
                        alertPending.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    },
                    onError: function () {
                        showErrors({ payment_gateway: ['Pembayaran gagal diproses oleh Midtrans. Silakan coba lagi.'] });
                    },
                    onClose: function () {
                        if (currentOrderId) {
                            alertPending.classList.remove('hidden');
                        }
                    }
                });
            } catch (err) {
                showErrors({ system: ['Gagal menghubungi server aplikasi.'] });
            } finally {
                btnSubmit.disabled = false;
                btnSubmit.textContent = originalText;
            }
        });

        btnCekStatus.addEventListener('click', function () {
            if (currentOrderId) {
                verifikasiKeServer(currentOrderId);
            }
        });
    </script>

</body>
</html>