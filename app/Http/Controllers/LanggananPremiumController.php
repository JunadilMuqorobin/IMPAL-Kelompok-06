<?php

namespace App\Http\Controllers;

use App\Models\Admin;
use App\Models\Diskon;
use App\Models\Member;
use App\Models\Struk;
use App\Models\TransaksiPremium;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class LanggananPremiumController extends Controller
{
    /**
     * Daftar paket resmi (harga dikunci di server agar aman dari manipulasi frontend)
     */
    private array $daftarPaket = [
        '1_bulan' => [
            'nama'   => 'Premium 1 Bulan',
            'harga'  => 20000,
            'durasi' => 30,
        ],
        '6_bulan' => [
            'nama'   => 'Ultimate 6 Bulan (Hemat 16.6%)',
            'harga'  => 100000,
            'durasi' => 180,
        ],
    ];

    /**
     * Menampilkan halaman upgrade langganan di sisi Member
     */
    public function index()
    {
        $member = Auth::guard('member')->user() ?? Member::where('idMember', 'M001')->first();

        $riwayatMember = $member
            ? TransaksiPremium::with('diskon')
            ->where('idMember', $member->idMember)
            ->orderBy('tanggalTransaksi', 'desc')
            ->get()
            : collect();

        return view('member.upgrade-premium', [
            'member'        => $member,
            'daftarPaket'   => $this->daftarPaket,
            'riwayatMember' => $riwayatMember,
        ]);
    }

    /**
     * Validasi form & membuat Snap Token Midtrans Sandbox sesuai metode yang dipilih
     */
    public function store(Request $request)
    {
        // 1. Validasi Input Form Sisi User
        $validated = $request->validate([
            'paketLangganan'   => ['required', 'string', 'in:' . implode(',', array_keys($this->daftarPaket))],
            'kodeVoucher'      => ['nullable', 'string', 'exists:diskon,kodeVoucher'],
            'metodePembayaran' => ['required', 'string', 'in:QRIS,Virtual Account,Transfer E-Wallet'],
            'nomorAkun'        => ['required', 'digits_between:10,14'],
            'syaratKetentuan'  => ['accepted'],
        ], [
            'paketLangganan.required'   => 'Silakan pilih paket langganan terlebih dahulu.',
            'paketLangganan.in'         => 'Paket langganan yang dipilih tidak valid.',
            'kodeVoucher.exists'        => 'Kode voucher tidak valid atau tidak ditemukan.',
            'metodePembayaran.required' => 'Pilih metode pembayaran cashless yang tersedia.',
            'metodePembayaran.in'       => 'Metode pembayaran tidak valid (Hanya mendukung QRIS, Virtual Account, atau Transfer E-Wallet).',
            'nomorAkun.required'        => 'Nomor HP / E-Wallet wajib diisi untuk verifikasi Payment Gateway.',
            'nomorAkun.digits_between'  => 'Nomor HP / E-Wallet harus berupa angka 10 hingga 14 digit.',
            'syaratKetentuan.accepted'  => 'Anda wajib menyetujui Syarat & Ketentuan berlangganan.',
        ]);

        $member = Auth::guard('member')->user() ?? Member::where('idMember', 'M001')->first();

        if (!$member) {
            return $this->errorResponse($request, ['akun' => ['Sesi member tidak ditemukan. Silakan login terlebih dahulu.']]);
        }

        // 2. Validasi Aturan Bisnis: Cek apakah sudah Premium
        if ($member->isPremium || $member->tipeMember === 'Premium') {
            return $this->errorResponse($request, ['akun' => ['Akun Anda saat ini sudah berstatus Member Premium.']]);
        }

        $paketTerpilih = $this->daftarPaket[$validated['paketLangganan']];
        $biayaLangganan = (int) $paketTerpilih['harga'];

        // 3. Validasi Voucher & Masa Berlaku
        $diskon = null;
        $nominalDiskon = 0;

        if (!empty($validated['kodeVoucher'])) {
            $diskon = Diskon::where('kodeVoucher', $validated['kodeVoucher'])->first();

            if (Carbon::parse($diskon->tanggalKadaluarsa)->lt(Carbon::today())) {
                return $this->errorResponse($request, ['kodeVoucher' => ['Kode voucher sudah melewati batas masa berlaku.']]);
            }

            if ($diskon->persenDiskon > 0) {
                $nominalDiskon = (int) round(($diskon->persenDiskon / 100) * $biayaLangganan);
            } else {
                $nominalDiskon = (int) $diskon->nominalPotongan;
            }
        }

        $totalBayar = max(1000, $biayaLangganan - $nominalDiskon);
        $orderId = 'BB-PRM-' . $member->idMember . '-' . time();

        // 4. Petakan 3 Kategori Dropdown Form ke Channel Resmi Midtrans Snap
        $enabledPayments = match ($validated['metodePembayaran']) {
            'QRIS'              => ['other_qris'],
            'Virtual Account'   => ['bca_va', 'bni_va', 'bri_va', 'echannel', 'permata_va'],
            'Transfer E-Wallet' => ['gopay', 'shopeepay'],
        };

        // 5. Request Snap Token ke Midtrans Sandbox API
        $serverKey = config('services.midtrans.server_key');
        $isProduction = config('services.midtrans.is_production', false);
        $snapUrl = $isProduction
            ? 'https://app.midtrans.com/snap/v1/transactions'
            : 'https://app.sandbox.midtrans.com/snap/v1/transactions';

        $payload = [
            'transaction_details' => [
                'order_id'     => $orderId,
                'gross_amount' => $totalBayar,
            ],
            'enabled_payments' => $enabledPayments,
            'item_details' => [
                [
                    'id'       => $validated['paketLangganan'],
                    'price'    => $totalBayar,
                    'quantity' => 1,
                    'name'     => substr($paketTerpilih['nama'], 0, 50),
                ],
            ],
            'customer_details' => [
                'first_name' => $member->nama,
                'email'      => $member->email,
                'phone'      => $validated['nomorAkun'],
            ],
            'custom_field1' => $member->idMember,
            'custom_field2' => $validated['paketLangganan'],
            'custom_field3' => implode('|', [
                $diskon ? $diskon->idDiskon : '',
                $validated['metodePembayaran'],
                $validated['nomorAkun'],
            ]),
        ];

        $http = Http::withBasicAuth($serverKey, '')->acceptJson();
        if (!$isProduction) {
            $http = $http->withoutVerifying();
        }

        $response = $http->post($snapUrl, $payload);

        if (!$response->successful() || empty($response->json('token'))) {
            $msg = $response->json('error_messages.0') ?? 'Gagal terhubung ke Midtrans Sandbox. Periksa Server Key di .env.';
            return $this->errorResponse($request, ['payment_gateway' => [$msg]], 500);
        }

        return response()->json([
            'snap_token' => $response->json('token'),
            'order_id'   => $orderId,
        ]);
    }

    /**
     * Verifikasi status pembayaran langsung ke Midtrans API & aktifkan Premium
     */
    public function confirmPayment(Request $request)
    {
        $request->validate([
            'order_id' => ['required', 'string'],
        ]);

        $orderId = $request->input('order_id');
        $hasil = $this->verifikasiDanAktifkanMidtrans($orderId);

        if (!$hasil['status']) {
            return response()->json([
                'message' => $hasil['message'],
            ], 422);
        }

        session()->flash('success', 'Pembayaran Midtrans berhasil terverifikasi! Akun Anda kini otomatis aktif sebagai Member Premium.');
        session()->flash('struk_digital', $hasil['struk']);

        return response()->json([
            'redirect_url' => route('member.premium.index'),
        ]);
    }

    /**
     * Endpoint Webhook Notification dari server Midtrans (opsional)
     */
    public function handleNotification(Request $request)
    {
        $orderId = $request->input('order_id');
        if (!$orderId) {
            return response()->json(['message' => 'Invalid payload'], 400);
        }

        $this->verifikasiDanAktifkanMidtrans($orderId);
        return response()->json(['message' => 'OK']);
    }

    /**
     * Mengecek status asli transaksi ke Midtrans API & menyimpan ke database
     */
    private function verifikasiDanAktifkanMidtrans(string $orderId): array
    {
        $strukLama = Struk::where('noReferensi', $orderId)->first();
        if ($strukLama) {
            return [
                'status' => true,
                'struk'  => $strukLama->toArray(),
            ];
        }

        $serverKey = config('services.midtrans.server_key');
        $isProduction = config('services.midtrans.is_production', false);
        $statusUrl = $isProduction
            ? "https://api.midtrans.com/v2/{$orderId}/status"
            : "https://api.sandbox.midtrans.com/v2/{$orderId}/status";

        $http = Http::withBasicAuth($serverKey, '')->acceptJson();
        if (!$isProduction) {
            $http = $http->withoutVerifying();
        }

        $response = $http->get($statusUrl);
        if (!$response->successful()) {
            return [
                'status'  => false,
                'message' => 'Transaksi belum ditemukan di Midtrans.',
            ];
        }

        $data = $response->json();
        $transactionStatus = $data['transaction_status'] ?? '';
        $fraudStatus = $data['fraud_status'] ?? 'accept';

        $isPaid = ($transactionStatus === 'settlement')
            || ($transactionStatus === 'capture' && $fraudStatus === 'accept');

        if (!$isPaid) {
            return [
                'status'  => false,
                'message' => "Status pembayaran di Midtrans saat ini: {$transactionStatus}. Silakan selesaikan pembayaran terlebih dahulu.",
            ];
        }

        $idMember = $data['custom_field1'] ?? null;
        $kodePaket = $data['custom_field2'] ?? '1_bulan';
        $metaParts = explode('|', $data['custom_field3'] ?? '');
        $idDiskon = !empty($metaParts[0]) ? $metaParts[0] : null;
        $metodeForm = $metaParts[1] ?? 'Midtrans';
        $nomorAkun = $metaParts[2] ?? '-';

        $member = Member::where('idMember', $idMember)->first();
        if (!$member) {
            return [
                'status'  => false,
                'message' => 'Data member tidak ditemukan.',
            ];
        }

        $paketTerpilih = $this->daftarPaket[$kodePaket] ?? $this->daftarPaket['1_bulan'];
        $biayaLangganan = (float) $paketTerpilih['harga'];
        $totalBayar = (float) ($data['gross_amount'] ?? $biayaLangganan);
        $nominalDiskon = max(0, $biayaLangganan - $totalBayar);
        $durasiHari = (int) $paketTerpilih['durasi'];

        $paymentChannel = strtoupper($data['payment_type'] ?? $metodeForm);
        $metodeSimpan = substr("{$paymentChannel} (Midtrans)", 0, 30);
        $systemAdminId = Admin::value('idAdmin') ?? 'ADM001';

        DB::beginTransaction();
        try {
            $countTrx = TransaksiPremium::count() + 1;
            $idTransaksi = 'TP' . str_pad($countTrx, 4, '0', STR_PAD_LEFT);

            $waktuSekarang = Carbon::now();
            $masaBerlaku = Carbon::today()->addDays($durasiHari);

            $transaksi = TransaksiPremium::create([
                'idTransaksiPremium' => $idTransaksi,
                'idMember'           => $member->idMember,
                'idAdmin'            => $systemAdminId,
                'idDiskon'           => $idDiskon,
                'biayaLangganan'     => $biayaLangganan,
                'nominalDiskon'      => $nominalDiskon,
                'totalBayar'         => $totalBayar,
                'metodePembayaran'   => $metodeSimpan,
                'tanggalTransaksi'   => $waktuSekarang,
                'masaBerlakuHingga'  => $masaBerlaku,
            ]);

            $member->update([
                'tipeMember'       => 'Premium',
                'isPremium'        => true,
                'maxPinjam'        => 5,
                'durasiPinjamHari' => 30,
            ]);

            $countStruk = Struk::count() + 1;
            $idStruk = 'S' . str_pad($countStruk, 3, '0', STR_PAD_LEFT);

            $rincian = "{$paketTerpilih['nama']} - {$member->nama} ({$member->idMember}) | "
                . "Via {$paymentChannel} ({$nomorAkun}) | "
                . "Diskon: Rp " . number_format($nominalDiskon, 0, ',', '.');

            $struk = Struk::create([
                'idStruk'            => $idStruk,
                'noReferensi'        => $orderId,
                'jenisTransaksi'     => 'Premium',
                'idDenda'            => null,
                'idTransaksiPremium' => $transaksi->idTransaksiPremium,
                'tanggalCetak'       => $waktuSekarang,
                'rincianTransaksi'   => $rincian,
                'totalBiaya'         => $totalBayar,
            ]);

            DB::commit();

            return [
                'status' => true,
                'struk'  => $struk->toArray(),
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            return [
                'status'  => false,
                'message' => 'Gagal menyimpan transaksi: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Helper respons error agar mendukung AJAX JSON maupun form biasa
     */
    private function errorResponse(Request $request, array $errors, int $status = 422)
    {
        if ($request->expectsJson()) {
            return response()->json(['errors' => $errors], $status);
        }

        return back()->withInput()->withErrors($errors);
    }

    /**
     * Halaman Monitoring Admin (Read-Only)
     */
    public function adminMonitoring()
    {
        $semuaTransaksi = TransaksiPremium::with(['member', 'diskon'])
            ->orderBy('tanggalTransaksi', 'desc')
            ->get();

        $totalPendapatan = $semuaTransaksi->sum('totalBayar');
        $totalMemberPremium = Member::where('isPremium', true)->count();

        return view('admin.monitoring-premium', compact(
            'semuaTransaksi',
            'totalPendapatan',
            'totalMemberPremium'
        ));
    }
}
