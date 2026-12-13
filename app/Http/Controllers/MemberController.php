<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Buku;
use App\Models\Peminjaman;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

class MemberController extends Controller
{
    public function dashboard()
    {
        $member = Auth::guard('member')->user();
        $today = Carbon::today();
        $tarifDendaPerHari = 2000;

        // Sinkronkan peminjaman aktif yang melewati batas kembali menjadi 'Terlambat'
        Peminjaman::where('idMember', $member->idMember)
            ->where('statusPengembalian', 'Dipinjam')
            ->whereDate('batasKembali', '<', $today->toDateString())
            ->update(['statusPengembalian' => 'Terlambat']);

        // Ambil peminjaman yang masih di tangan member (Dipinjam maupun Terlambat)
        $peminjamanAktif = Peminjaman::with('buku')
            ->where('idMember', $member->idMember)
            ->whereIn('statusPengembalian', ['Dipinjam', 'Terlambat'])
            ->orderBy('batasKembali', 'asc')
            ->get()
            ->map(function ($item) use ($today, $tarifDendaPerHari) {
                $batas = Carbon::parse($item->batasKembali)->startOfDay();
                $isTerlambat = $today->greaterThan($batas) || $item->statusPengembalian === 'Terlambat';
                $hariTerlambat = $isTerlambat ? max(1, (int) $batas->diffInDays($today)) : 0;

                $item->isTerlambat = $isTerlambat;
                $item->hariTerlambat = $hariTerlambat;
                $item->nominalDenda = $hariTerlambat * $tarifDendaPerHari;

                return $item;
            });

        $totalDendaAktif = $peminjamanAktif->sum('nominalDenda');
        $jumlahTerlambat = $peminjamanAktif->where('isTerlambat', true)->count();

        // Ambil data booking aktif member
        $bookingAktif = Booking::with('buku')
            ->where('idMember', $member->idMember)
            ->where('statusBooking', 'Aktif')
            ->get();

        // Ambil katalog buku untuk penjelajahan ringkas
        $katalogBuku = Buku::limit(6)->get();

        return view('member.dashboard', compact(
            'member',
            'peminjamanAktif',
            'totalDendaAktif',
            'jumlahTerlambat',
            'bookingAktif',
            'katalogBuku'
        ));
    }
}
