<?php

namespace App\Http\Controllers;

use App\Models\Buku;
use App\Models\Member;
use App\Models\TransaksiPremium;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class AdminController extends Controller
{
    public function dashboard()
    {
        // Sinkronkan otomatis peminjaman aktif yang melewati batas kembali menjadi 'Terlambat'
        DB::table('peminjaman')
            ->where('statusPengembalian', 'Dipinjam')
            ->whereDate('batasKembali', '<', Carbon::today()->toDateString())
            ->update(['statusPengembalian' => 'Terlambat']);

        // 1. Statistik Koleksi Buku
        $totalBuku = Buku::count();
        $bukuTersedia = Buku::where('status', 'Tersedia')->count();
        $bukuDipinjam = Buku::where('status', 'Dipinjam')->count();
        $bukuDibooking = Buku::where('status', 'Dibooking')->count();

        // 2. Statistik Keanggotaan Member
        $totalMember = Member::count();
        $memberPremium = Member::where('isPremium', true)->count();
        $memberBasic = max(0, $totalMember - $memberPremium);

        // 3. Statistik Langganan Premium (Read-Only dari Midtrans)
        $totalPendapatanPremium = (float) TransaksiPremium::sum('totalBayar');
        $jumlahTransaksiPremium = TransaksiPremium::count();

        $transaksiPremiumTerbaru = TransaksiPremium::with('member')
            ->orderBy('tanggalTransaksi', 'desc')
            ->limit(5)
            ->get();

        // 4. Statistik & Daftar Peminjaman Terlambat (Untuk Kasir Denda POS)
        $totalPendapatanDenda = (float) DB::table('pembayaran_denda')->sum('totalDenda');
        $jumlahTransaksiDenda = DB::table('pembayaran_denda')->count();

        $tarifDendaPerHari = 5000;
        $peminjamanTerlambat = DB::table('peminjaman')
            ->join('member', 'peminjaman.idMember', '=', 'member.idMember')
            ->join('buku', 'peminjaman.idBuku', '=', 'buku.idBuku')
            ->where('peminjaman.statusPengembalian', 'Terlambat')
            ->select(
                'peminjaman.idPeminjaman',
                'peminjaman.idMember',
                'peminjaman.idBuku',
                'peminjaman.tanggalPinjam',
                'peminjaman.batasKembali',
                'member.nama as namaMember',
                'buku.judul as judulBuku'
            )
            ->orderBy('peminjaman.batasKembali', 'asc')
            ->get()
            ->map(function ($item) use ($tarifDendaPerHari) {
                $batas = Carbon::parse($item->batasKembali)->startOfDay();
                $hariTerlambat = max(1, (int) $batas->diffInDays(Carbon::today()));
                $item->hariTerlambat = $hariTerlambat;
                $item->estimasiDenda = $hariTerlambat * $tarifDendaPerHari;
                return $item;
            });

        // 5. Antrean Pengajuan Peminjaman Menunggu Konfirmasi Admin
        $jumlahMenungguKonfirmasi = DB::table('peminjaman')
            ->where('statusPengembalian', 'Menunggu Konfirmasi')
            ->count();

        $pengajuanPeminjaman = DB::table('peminjaman')
            ->join('member', 'peminjaman.idMember', '=', 'member.idMember')
            ->join('buku', 'peminjaman.idBuku', '=', 'buku.idBuku')
            ->where('peminjaman.statusPengembalian', 'Menunggu Konfirmasi')
            ->select(
                'peminjaman.idPeminjaman',
                'peminjaman.idMember',
                'peminjaman.idBuku',
                'peminjaman.tanggalPinjam',
                'member.nama as namaMember',
                'buku.judul as judulBuku'
            )
            ->orderBy('peminjaman.idPeminjaman', 'asc')
            ->limit(5)
            ->get();

        return view('admin.dashboard', compact(
            'totalBuku',
            'bukuTersedia',
            'bukuDipinjam',
            'bukuDibooking',
            'totalMember',
            'memberPremium',
            'memberBasic',
            'totalPendapatanPremium',
            'jumlahTransaksiPremium',
            'transaksiPremiumTerbaru',
            'totalPendapatanDenda',
            'jumlahTransaksiDenda',
            'peminjamanTerlambat',
            'jumlahMenungguKonfirmasi',
            'pengajuanPeminjaman'
        ));
    }
}
