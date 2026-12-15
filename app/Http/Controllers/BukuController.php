<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Buku;
use App\Models\Member;
use App\Models\Peminjaman;
use App\Models\Ulasan;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class BukuController extends Controller
{
    /* ============================================================
     | ADMIN
     ============================================================ */

    public function adminIndex(Request $request)
    {
        $this->expireAllStaleReservations();

        $buku = $this->filterBuku($request, false)
            ->with(['activeLoans.member', 'activeBookings'])
            ->orderBy('idBuku')
            ->get();

        $kategoris = Buku::query()->distinct()->orderBy('kategori')->pluck('kategori');
        $jumlahMenungguKonfirmasi = Peminjaman::where('statusPengembalian', 'Menunggu Konfirmasi')->count();

        return view('admin.books.index', compact('buku', 'kategoris', 'jumlahMenungguKonfirmasi'));
    }

    public function adminBorrowRequests(Request $request)
    {
        $this->expireAllStaleReservations();

        $query = Peminjaman::with(['member', 'buku.activeLoans', 'buku.activeBookings'])
            ->where('statusPengembalian', 'Menunggu Konfirmasi')
            ->orderBy('idPeminjaman');

        if ($request->filled('q')) {
            $q = trim($request->input('q'));
            $query->where(function (Builder $builder) use ($q) {
                $builder->where('idPeminjaman', 'like', "%{$q}%")
                    ->orWhere('idMember', 'like', "%{$q}%")
                    ->orWhereHas('member', function (Builder $memberQuery) use ($q) {
                        $memberQuery->where('nama', 'like', "%{$q}%");
                    })
                    ->orWhereHas('buku', function (Builder $bookQuery) use ($q) {
                        $bookQuery->where('judul', 'like', "%{$q}%")
                            ->orWhere('idBuku', 'like', "%{$q}%");
                    });
            });
        }

        $pengajuanList = $query->get();

        return view('admin.books.borrow-requests', compact('pengajuanList'));
    }

    public function confirmBorrow(string $peminjaman)
    {
        $namaMember = null;
        $judulBuku = null;

        try {
            DB::transaction(function () use ($peminjaman, &$namaMember, &$judulBuku) {
                $loan = Peminjaman::where('idPeminjaman', $peminjaman)->lockForUpdate()->firstOrFail();

                if ($loan->statusPengembalian !== 'Menunggu Konfirmasi') {
                    $this->reject('Pengajuan peminjaman ini sudah diproses sebelumnya.');
                }

                $buku = Buku::where('idBuku', $loan->idBuku)->lockForUpdate()->firstOrFail();
                $member = Member::where('idMember', $loan->idMember)->lockForUpdate()->firstOrFail();

                $namaMember = $member->nama ?? $member->idMember;
                $judulBuku = $buku->judul;

                $this->expireStaleReservations($buku->idBuku);
                $buku = $buku->fresh(['activeLoans', 'activeBookings']);

                if ($buku->stok_tersedia <= 0) {
                    $this->reject('Stok fisik buku "' . $buku->judul . '" saat ini habis (0 tersedia), tidak dapat mengonfirmasi peminjaman.');
                }

                $pinjamanFisikAktif = Peminjaman::where('idMember', $member->idMember)
                    ->whereIn('statusPengembalian', ['Dipinjam', 'Terlambat'])
                    ->count();

                if ($pinjamanFisikAktif >= $member->maxPinjam) {
                    $this->reject('Kuota peminjaman aktif member ' . $namaMember . ' sudah penuh (' . $member->maxPinjam . ' buku).');
                }

                $loan->update([
                    'tanggalPinjam' => Carbon::today()->toDateString(),
                    'batasKembali' => Carbon::today()->addDays((int) $member->durasiPinjamHari)->toDateString(),
                    'statusPengembalian' => 'Dipinjam',
                ]);

                $this->syncStatus($buku->idBuku);
            });
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('success', 'Peminjaman "' . $judulBuku . '" atas nama ' . $namaMember . ' berhasil dikonfirmasi. Stok buku telah dikurangi.');
    }

    public function rejectBorrow(string $peminjaman)
    {
        $namaMember = null;
        $judulBuku = null;

        try {
            DB::transaction(function () use ($peminjaman, &$namaMember, &$judulBuku) {
                $loan = Peminjaman::with(['member', 'buku'])
                    ->where('idPeminjaman', $peminjaman)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($loan->statusPengembalian !== 'Menunggu Konfirmasi') {
                    $this->reject('Pengajuan peminjaman ini sudah diproses sebelumnya.');
                }

                $namaMember = $loan->member->nama ?? $loan->idMember;
                $judulBuku = $loan->buku->judul ?? $loan->idBuku;

                $loan->update([
                    'statusPengembalian' => 'Dibatalkan',
                ]);
            });
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('success', 'Pengajuan peminjaman "' . $judulBuku . '" atas nama ' . $namaMember . ' telah ditolak / dibatalkan.');
    }

    public function adminCreate()
    {
        return view('admin.books.create');
    }

    public function adminStore(Request $request)
    {
        $data = $request->validate([
            'judul' => 'required|string|max:150',
            'pengarang' => 'required|string|max:100',
            'kategori' => 'required|string|max:50',
            'stok' => 'required|integer|min:1|max:1000',
            'cover' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        $judulBersih = trim($data['judul']);
        $duplikatBuku = Buku::whereRaw('LOWER(TRIM(judul)) = ?', [mb_strtolower($judulBersih)])->first();

        if ($duplikatBuku) {
            return back()
                ->withInput($request->except('cover'))
                ->with('duplicate_book', [
                    'idBuku' => $duplikatBuku->idBuku,
                    'judul' => $duplikatBuku->judul,
                    'pengarang' => $duplikatBuku->pengarang,
                    'stok' => $duplikatBuku->stok,
                ]);
        }

        $data['cover'] = $this->storeCover($request);

        return $this->handle(function () use ($data, $judulBersih) {
            DB::transaction(function () use ($data, $judulBersih) {
                Buku::create([
                    'idBuku' => $this->generateId('buku', 'idBuku', 1, 'B'),
                    'judul' => $judulBersih,
                    'pengarang' => trim($data['pengarang']),
                    'kategori' => trim($data['kategori']),
                    'status' => 'Tersedia',
                    'rating' => '0.0',
                    'stok' => (int) $data['stok'],
                    'cover' => $data['cover'],
                ]);
            });
        }, 'Buku baru berhasil ditambahkan.', 'admin.books.index');
    }

    public function adminShow(string $id)
    {
        $this->expireForBook($id);

        $buku = Buku::with(['peminjamans.member', 'bookings.member', 'ulasans.member', 'activeLoans.member', 'activeBookings'])->findOrFail($id);
        $ulasans = $buku->ulasans->sortByDesc('tanggalUlasan');
        $average = $this->averageRating($ulasans);

        return view('admin.books.show', compact('buku', 'ulasans', 'average'));
    }

    public function adminEdit(string $id)
    {
        $this->expireForBook($id);

        $buku = Buku::with(['activeLoans', 'activeBookings'])->findOrFail($id);

        return view('admin.books.edit', compact('buku'));
    }

    public function adminUpdate(Request $request, string $id)
    {
        $data = $request->validate([
            'judul' => 'required|string|max:150',
            'pengarang' => 'required|string|max:100',
            'kategori' => 'required|string|max:50',
            'stok' => 'required|integer|min:1|max:1000',
            'cover' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        $judulBersih = trim($data['judul']);
        $duplikatLain = Buku::where('idBuku', '!=', $id)
            ->whereRaw('LOWER(TRIM(judul)) = ?', [mb_strtolower($judulBersih)])
            ->first();

        if ($duplikatLain) {
            return back()
                ->withInput($request->except('cover'))
                ->withErrors(['judul' => 'Judul buku "' . $duplikatLain->judul . '" sudah digunakan oleh buku lain (' . $duplikatLain->idBuku . ').']);
        }

        return $this->handle(function () use ($request, $data, $id, $judulBersih) {
            DB::transaction(function () use ($request, $data, $id, $judulBersih) {
                $buku = Buku::where('idBuku', $id)->lockForUpdate()->firstOrFail();

                $this->expireStaleReservations($id);

                $dipinjam = Peminjaman::where('idBuku', $id)
                    ->whereIn('statusPengembalian', ['Dipinjam', 'Terlambat'])
                    ->count();

                $dialokasikan = $this->activeBookings($id)
                    ->whereNotNull('batasAmbil')
                    ->count();

                $minimalStok = $dipinjam + $dialokasikan;

                if ((int) $data['stok'] < $minimalStok) {
                    $this->reject("Stok tidak boleh kurang dari {$minimalStok} karena sedang dipinjam atau dialokasikan untuk reservasi.");
                }

                $coverPath = $this->storeCover($request, $buku->cover);

                $buku->update([
                    'judul' => $judulBersih,
                    'pengarang' => trim($data['pengarang']),
                    'kategori' => trim($data['kategori']),
                    'stok' => (int) $data['stok'],
                    'cover' => $coverPath,
                ]);

                $this->expireStaleReservations($id);
            });
        }, 'Data buku berhasil diperbarui.', 'admin.books.index');
    }

    public function adminDestroy(string $id)
    {
        return $this->handle(function () use ($id) {
            DB::transaction(function () use ($id) {
                $buku = Buku::where('idBuku', $id)->lockForUpdate()->firstOrFail();

                if (Peminjaman::where('idBuku', $id)->whereIn('statusPengembalian', ['Menunggu Konfirmasi', 'Dipinjam', 'Terlambat'])->exists()) {
                    $this->reject('Buku tidak dapat dihapus karena sedang dipinjam atau memiliki pengajuan peminjaman aktif.');
                }

                if ($this->activeBookings($id)->exists()) {
                    $this->reject('Buku tidak dapat dihapus karena masih memiliki reservasi aktif.');
                }

                $this->deleteCover($buku->cover);
                $buku->delete();
            });
        }, 'Buku berhasil dihapus.', 'admin.books.index');
    }

    public function updateStatus(Request $request, string $id)
    {
        $request->validate([
            'status' => 'required|in:Tersedia,Dipinjam,Dibooking',
        ]);

        return $this->handle(function () use ($id) {
            DB::transaction(function () use ($id) {
                Buku::where('idBuku', $id)->lockForUpdate()->firstOrFail();
                $this->expireStaleReservations($id);
            });
        }, 'Status dan alokasi stok buku berhasil disesuaikan.', 'admin.books.index');
    }

    public function returnBook(Request $request, string $id)
    {
        $redirectDendaId = null;
        $namaPeminjam = null;

        try {
            DB::transaction(function () use ($request, $id, &$redirectDendaId, &$namaPeminjam) {
                Buku::where('idBuku', $id)->lockForUpdate()->firstOrFail();

                $activeQuery = Peminjaman::with('member')
                    ->where('idBuku', $id)
                    ->whereIn('statusPengembalian', ['Dipinjam', 'Terlambat'])
                    ->lockForUpdate();

                $idPeminjaman = $request->input('idPeminjaman');

                if ($idPeminjaman) {
                    $loan = (clone $activeQuery)->where('idPeminjaman', $idPeminjaman)->first();
                    if (! $loan) {
                        $this->reject('Data peminjaman aktif yang dipilih tidak ditemukan.');
                    }
                } else {
                    $activeLoans = (clone $activeQuery)->orderBy('tanggalPinjam')->get();
                    if ($activeLoans->isEmpty()) {
                        $this->reject('Tidak ada peminjaman aktif pada buku ini.');
                    }
                    if ($activeLoans->count() > 1) {
                        $this->reject('Terdapat lebih dari satu peminjam aktif. Pilih anggota yang mengembalikan buku terlebih dahulu.');
                    }
                    $loan = $activeLoans->first();
                }

                $namaPeminjam = $loan->member->nama ?? $loan->idMember;

                $batasKembali = Carbon::parse($loan->batasKembali)->startOfDay();
                if (Carbon::today()->greaterThan($batasKembali) || $loan->statusPengembalian === 'Terlambat') {
                    $loan->update(['statusPengembalian' => 'Terlambat']);
                    $redirectDendaId = $loan->idPeminjaman;
                    return;
                }

                $loan->update([
                    'statusPengembalian' => 'Dikembalikan',
                    'tanggalKembali' => Carbon::today()->toDateString(),
                ]);

                // Alokasikan eksemplar yang baru kembali ke antrean terdepan (batas 24 jam) jika ada
                $this->expireStaleReservations($id);
            });
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        if ($redirectDendaId) {
            return redirect()
                ->route('denda.create', ['idPeminjaman' => $redirectDendaId])
                ->with('error', 'Buku atas nama ' . $namaPeminjam . ' melewati batas pengembalian! Silakan proses pembayaran denda keterlambatan terlebih dahulu.');
        }

        return back()->with('success', 'Buku atas nama ' . $namaPeminjam . ' berhasil dikembalikan.');
    }

    public function statistics()
    {
        $this->expireAllStaleReservations();

        $total = Buku::count();
        $available = Buku::where('status', 'Tersedia')->count();
        $borrowed = Buku::where('status', 'Dipinjam')->count();
        $booked = Buku::where('status', 'Dibooking')->count();
        $average = number_format((float) (Ulasan::avg('nilaiRating') ?? 0), 1, '.', '');

        $kategori = Buku::select('kategori', DB::raw('COUNT(*) as total'))
            ->groupBy('kategori')
            ->orderByDesc('total')
            ->get();

        return view('admin.books.statistics', compact(
            'total',
            'available',
            'borrowed',
            'booked',
            'average',
            'kategori'
        ));
    }

    /* ============================================================
     | MEMBER
     ============================================================ */

    public function index(Request $request)
    {
        $this->expireAllStaleReservations();

        $buku = $this->filterBuku($request, true)
            ->with(['activeLoans', 'activeBookings'])
            ->orderBy('judul')
            ->get();

        $kategoris = Buku::query()->distinct()->orderBy('kategori')->pluck('kategori');

        return view('member.books.index', compact('buku', 'kategoris'));
    }

    public function show(string $id)
    {
        $this->expireForBook($id);

        $buku = Buku::with(['ulasans.member', 'activeLoans', 'activeBookings'])->findOrFail($id);
        $ulasans = $buku->ulasans->sortByDesc('tanggalUlasan');
        $average = $this->averageRating($ulasans);

        $member = Auth::guard('member')->user();
        $sudahPinjam = Peminjaman::where('idMember', $member->idMember)
            ->where('idBuku', $id)
            ->whereIn('statusPengembalian', ['Dipinjam', 'Terlambat', 'Dikembalikan'])
            ->exists();

        $pinjamanAktifSaya = Peminjaman::where('idMember', $member->idMember)
            ->where('idBuku', $id)
            ->whereIn('statusPengembalian', ['Dipinjam', 'Terlambat'])
            ->first();

        $pengajuanPendingSaya = Peminjaman::where('idMember', $member->idMember)
            ->where('idBuku', $id)
            ->where('statusPengembalian', 'Menunggu Konfirmasi')
            ->first();

        $sudahUlas = Ulasan::where('idMember', $member->idMember)->where('idBuku', $id)->exists();

        $myBooking = Booking::where('idMember', $member->idMember)
            ->where('idBuku', $id)
            ->where('statusBooking', 'Aktif')
            ->first();

        $jumlahAntrean = $this->activeBookings($id)->count();

        return view('member.books.show', compact(
            'buku',
            'ulasans',
            'average',
            'sudahPinjam',
            'pinjamanAktifSaya',
            'pengajuanPendingSaya',
            'sudahUlas',
            'myBooking',
            'jumlahAntrean'
        ));
    }

    public function borrow(string $id)
    {
        return $this->handle(function () use ($id) {
            DB::transaction(function () use ($id) {
                $buku = Buku::where('idBuku', $id)->lockForUpdate()->firstOrFail();
                $member = $this->lockedMember();

                $this->expireStaleReservations($id);
                $buku = $buku->fresh(['activeLoans', 'activeBookings']);

                if ($buku->stok_tersedia <= 0) {
                    $this->reject('Stok buku ini sedang habis atau sedang dialokasikan untuk antrean reservasi.');
                }

                $aktifDanPending = Peminjaman::where('idMember', $member->idMember)
                    ->whereIn('statusPengembalian', ['Menunggu Konfirmasi', 'Dipinjam', 'Terlambat'])
                    ->count();

                if ($aktifDanPending >= $member->maxPinjam) {
                    $this->reject('Kuota peminjaman Anda sudah penuh (' . $member->maxPinjam . ' buku termasuk pengajuan yang menunggu konfirmasi).');
                }

                $duplikat = Peminjaman::where('idMember', $member->idMember)
                    ->where('idBuku', $id)
                    ->whereIn('statusPengembalian', ['Menunggu Konfirmasi', 'Dipinjam', 'Terlambat'])
                    ->exists();

                if ($duplikat) {
                    $this->reject('Anda sudah mengajukan peminjaman atau sedang meminjam buku yang sama.');
                }

                Peminjaman::create([
                    'idPeminjaman' => $this->generateId('peminjaman', 'idPeminjaman', 1, 'P'),
                    'idMember' => $member->idMember,
                    'idBuku' => $id,
                    'tanggalPinjam' => Carbon::today()->toDateString(),
                    'batasKembali' => Carbon::today()->addDays((int) $member->durasiPinjamHari)->toDateString(),
                    'tanggalKembali' => null,
                    'statusPengembalian' => 'Menunggu Konfirmasi',
                ]);
            });
        }, 'Pengajuan peminjaman berhasil dikirim! Silakan datang ke perpustakaan agar Admin mengonfirmasi peminjaman Anda.', 'member.books.show', [$id]);
    }

    public function cancelBorrow(string $peminjaman)
    {
        return $this->handle(function () use ($peminjaman) {
            DB::transaction(function () use ($peminjaman) {
                $loan = Peminjaman::where('idPeminjaman', $peminjaman)->lockForUpdate()->firstOrFail();

                if ($loan->idMember !== Auth::guard('member')->user()->idMember) {
                    $this->reject('Pengajuan peminjaman ini bukan milik Anda.');
                }

                if ($loan->statusPengembalian !== 'Menunggu Konfirmasi') {
                    $this->reject('Hanya pengajuan yang masih menunggu konfirmasi yang dapat dibatalkan.');
                }

                $loan->update([
                    'statusPengembalian' => 'Dibatalkan',
                ]);
            });
        }, 'Pengajuan peminjaman berhasil dibatalkan.', 'member.books.borrowed');
    }

    public function reserve(string $id)
    {
        return $this->handle(function () use ($id) {
            DB::transaction(function () use ($id) {
                $buku = Buku::where('idBuku', $id)->lockForUpdate()->firstOrFail();
                $member = $this->lockedMember();

                $this->expireStaleReservations($id);
                $buku = $buku->fresh(['activeLoans', 'activeBookings']);

                if (! $member->isPremium && $member->tipeMember !== 'Premium') {
                    $this->reject('Fitur reservasi hanya tersedia untuk member Premium.');
                }

                if ($buku->stok_tersedia > 0) {
                    $this->reject('Stok buku masih tersedia (' . $buku->stok_tersedia . ' eksemplar), silakan langsung pinjam buku ini.');
                }

                $sedangDipinjamSendiri = Peminjaman::where('idMember', $member->idMember)
                    ->where('idBuku', $id)
                    ->whereIn('statusPengembalian', ['Menunggu Konfirmasi', 'Dipinjam', 'Terlambat'])
                    ->exists();

                if ($sedangDipinjamSendiri) {
                    $this->reject('Anda sudah mengajukan atau sedang meminjam buku ini, sehingga tidak dapat melakukan reservasi.');
                }

                $duplikat = $this->activeBookings($id)
                    ->where('idMember', $member->idMember)
                    ->exists();

                if ($duplikat) {
                    $this->reject('Anda sudah memiliki reservasi aktif untuk buku ini.');
                }

                $posisi = $this->activeBookings($id)->count() + 1;

                Booking::create([
                    'idBooking' => $this->generateId('booking', 'idBooking', 2, 'BK'),
                    'idMember' => $member->idMember,
                    'idBuku' => $id,
                    'waktuBooking' => Carbon::now()->format('Y-m-d H:i:s'),
                    'batasAmbil' => null,
                    'posisiAntrian' => $posisi,
                    'statusBooking' => 'Aktif',
                ]);

                $this->syncStatus($id);
            });
        }, 'Reservasi berhasil dibuat. Anda akan mendapat waktu konfirmasi 24 jam saat buku dikembalikan.', 'member.books.show', [$id]);
    }

    public function cancelReservation(string $booking)
    {
        return $this->handle(function () use ($booking) {
            DB::transaction(function () use ($booking) {
                $reservasi = Booking::where('idBooking', $booking)->lockForUpdate()->firstOrFail();

                if ($reservasi->idMember !== Auth::guard('member')->user()->idMember) {
                    $this->reject('Reservasi ini bukan milik Anda.');
                }

                if ($reservasi->statusBooking !== 'Aktif') {
                    $this->reject('Reservasi ini sudah tidak aktif.');
                }

                $idBuku = $reservasi->idBuku;
                Buku::where('idBuku', $idBuku)->lockForUpdate()->firstOrFail();

                $reservasi->update([
                    'statusBooking' => 'Dibatalkan',
                    'batasAmbil' => null,
                ]);

                $this->expireStaleReservations($idBuku);
            });
        }, 'Reservasi berhasil dibatalkan.', 'member.books.reservations');
    }

    public function claimReservation(string $booking)
    {
        return $this->handle(function () use ($booking) {
            DB::transaction(function () use ($booking) {
                $reservasi = Booking::where('idBooking', $booking)->lockForUpdate()->firstOrFail();
                $idBuku = $reservasi->idBuku;
                Buku::where('idBuku', $idBuku)->lockForUpdate()->firstOrFail();
                $member = $this->lockedMember();

                $this->expireStaleReservations($idBuku);
                $reservasi = $reservasi->fresh();

                if ($reservasi->idMember !== $member->idMember) {
                    $this->reject('Reservasi ini bukan milik Anda.');
                }

                if ($reservasi->statusBooking !== 'Aktif') {
                    $this->reject('Reservasi ini sudah tidak aktif atau batas waktu konfirmasi 24 jam telah berakhir.');
                }

                if (is_null($reservasi->batasAmbil)) {
                    $this->reject('Buku belum tersedia untuk giliran antrean Anda.');
                }

                if (Carbon::now()->greaterThan($reservasi->batasAmbil)) {
                    $this->reject('Batas waktu konfirmasi 24 jam telah berakhir.');
                }

                $aktif = Peminjaman::where('idMember', $member->idMember)
                    ->whereIn('statusPengembalian', ['Dipinjam', 'Terlambat'])
                    ->count();

                if ($aktif >= $member->maxPinjam) {
                    $this->reject('Kuota peminjaman Anda sudah penuh (' . $member->maxPinjam . ' buku).');
                }

                Peminjaman::create([
                    'idPeminjaman' => $this->generateId('peminjaman', 'idPeminjaman', 1, 'P'),
                    'idMember' => $member->idMember,
                    'idBuku' => $idBuku,
                    'tanggalPinjam' => Carbon::today()->toDateString(),
                    'batasKembali' => Carbon::today()->addDays((int) $member->durasiPinjamHari)->toDateString(),
                    'tanggalKembali' => null,
                    'statusPengembalian' => 'Dipinjam',
                ]);

                $reservasi->update([
                    'statusBooking' => 'Selesai',
                    'batasAmbil' => null,
                ]);

                $this->renumberQueue($idBuku);
                $this->allocateAvailableCopies($idBuku);
                $this->syncStatus($idBuku);
            });
        }, 'Konfirmasi berhasil! Buku resmi masuk ke daftar pinjaman Anda.', 'member.books.borrowed');
    }

    public function myBorrowed()
    {
        $idMember = Auth::guard('member')->user()->idMember;

        Peminjaman::where('idMember', $idMember)
            ->where('statusPengembalian', 'Dipinjam')
            ->whereDate('batasKembali', '<', Carbon::today()->toDateString())
            ->update(['statusPengembalian' => 'Terlambat']);

        $peminjamans = Peminjaman::with('buku')
            ->where('idMember', $idMember)
            ->orderByDesc('tanggalPinjam')
            ->orderByDesc('idPeminjaman')
            ->get();

        return view('member.books.borrowed', compact('peminjamans'));
    }

    public function myReservations()
    {
        $idMember = Auth::guard('member')->user()->idMember;

        $this->expireAllStaleReservations();

        $bookings = Booking::with(['buku.activeLoans', 'buku.activeBookings'])
            ->where('idMember', $idMember)
            ->orderByRaw("FIELD(statusBooking, 'Aktif', 'Selesai', 'Dibatalkan')")
            ->orderBy('posisiAntrian')
            ->get();

        return view('member.books.reservations', compact('bookings'));
    }

    public function storeReview(Request $request, string $id)
    {
        $data = $request->validate([
            'nilaiRating' => 'required|integer|min:1|max:5',
            'komentar' => 'nullable|string|max:1000',
        ]);

        return $this->handle(function () use ($data, $id) {
            DB::transaction(function () use ($data, $id) {
                Buku::where('idBuku', $id)->lockForUpdate()->firstOrFail();
                $idMember = Auth::guard('member')->user()->idMember;

                $pernahPinjam = Peminjaman::where('idMember', $idMember)
                    ->where('idBuku', $id)
                    ->whereIn('statusPengembalian', ['Dipinjam', 'Terlambat', 'Dikembalikan'])
                    ->exists();

                if (! $pernahPinjam) {
                    $this->reject('Anda hanya dapat mengulas buku yang pernah dipinjam.');
                }

                $ulasan = Ulasan::where('idMember', $idMember)->where('idBuku', $id)->first();

                if ($ulasan) {
                    $ulasan->update([
                        'nilaiRating' => $data['nilaiRating'],
                        'komentar' => $data['komentar'],
                        'tanggalUlasan' => Carbon::today()->toDateString(),
                    ]);
                } else {
                    Ulasan::create([
                        'idUlasan' => $this->generateId('ulasan', 'idUlasan', 1, 'U'),
                        'idMember' => $idMember,
                        'idBuku' => $id,
                        'nilaiRating' => $data['nilaiRating'],
                        'komentar' => $data['komentar'],
                        'tanggalUlasan' => Carbon::today()->toDateString(),
                    ]);
                }

                $rata = (float) (Ulasan::where('idBuku', $id)->avg('nilaiRating') ?? 0);
                Buku::where('idBuku', $id)->update([
                    'rating' => number_format($rata, 1, '.', ''),
                ]);
            });
        }, 'Ulasan Anda berhasil disimpan.', 'member.books.show', [$id]);
    }

    public function reviewHistory()
    {
        $ulasans = Ulasan::with('buku')
            ->where('idMember', Auth::guard('member')->user()->idMember)
            ->orderByDesc('tanggalUlasan')
            ->get();

        return view('member.books.review-history', compact('ulasans'));
    }

    /* ============================================================
     | HELPERS STOK & ANTREAN PRIORITAS 24 JAM
     ============================================================ */

    private function storeCover(Request $request, ?string $old = null): ?string
    {
        if (! $request->hasFile('cover')) {
            return $old;
        }

        if ($old) {
            $this->deleteCover($old);
        }

        return $request->file('cover')->store('', 'covers');
    }

    private function deleteCover(?string $cover): void
    {
        if ($cover) {
            Storage::disk('covers')->delete($cover);
        }
    }

    private function filterBuku(Request $request, bool $denganRating): Builder
    {
        $query = Buku::query();

        if ($request->filled('q')) {
            $q = $request->input('q');
            $query->where(function (Builder $builder) use ($q) {
                $builder->where('judul', 'like', "%{$q}%")
                    ->orWhere('pengarang', 'like', "%{$q}%");
            });
        }

        if ($request->filled('kategori')) {
            $query->where('kategori', $request->input('kategori'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($denganRating && $request->filled('rating')) {
            $query->whereRaw('CAST(rating AS DECIMAL(4,1)) >= ?', [(float) $request->input('rating')]);
        }

        return $query;
    }

    private function activeBookings(string $idBuku): Builder
    {
        return Booking::where('idBuku', $idBuku)->where('statusBooking', 'Aktif');
    }

    private function lockedMember(): Member
    {
        return Member::where('idMember', Auth::guard('member')->user()->idMember)
            ->lockForUpdate()
            ->firstOrFail();
    }

    private function syncStatus(string $idBuku): void
    {
        $buku = Buku::where('idBuku', $idBuku)->first();
        if (! $buku) {
            return;
        }

        $dipinjam = Peminjaman::where('idBuku', $idBuku)
            ->whereIn('statusPengembalian', ['Dipinjam', 'Terlambat'])
            ->count();

        $dialokasikan = $this->activeBookings($idBuku)
            ->whereNotNull('batasAmbil')
            ->count();

        $tersedia = max(0, (int) $buku->stok - $dipinjam - $dialokasikan);

        if ($tersedia > 0) {
            $status = 'Tersedia';
        } elseif ($dialokasikan > 0) {
            $status = 'Dibooking';
        } else {
            $status = 'Dipinjam';
        }

        Buku::where('idBuku', $idBuku)->update(['status' => $status]);
    }

    private function renumberQueue(string $idBuku): void
    {
        $antrian = $this->activeBookings($idBuku)
            ->orderByRaw('CASE WHEN batasAmbil IS NOT NULL THEN 0 ELSE 1 END')
            ->orderBy('posisiAntrian')
            ->orderBy('waktuBooking')
            ->get();

        foreach ($antrian as $index => $booking) {
            $posisi = $index + 1;
            if ((int) $booking->posisiAntrian !== $posisi) {
                $booking->update(['posisiAntrian' => $posisi]);
            }
        }
    }

    private function allocateAvailableCopies(string $idBuku): void
    {
        $buku = Buku::where('idBuku', $idBuku)->first();
        if (! $buku) {
            return;
        }

        $dipinjam = Peminjaman::where('idBuku', $idBuku)
            ->whereIn('statusPengembalian', ['Dipinjam', 'Terlambat'])
            ->count();

        $sudahDialokasikan = $this->activeBookings($idBuku)
            ->whereNotNull('batasAmbil')
            ->count();

        $slotKosong = max(0, (int) $buku->stok - $dipinjam - $sudahDialokasikan);

        if ($slotKosong <= 0) {
            return;
        }

        $menunggu = $this->activeBookings($idBuku)
            ->whereNull('batasAmbil')
            ->orderBy('posisiAntrian')
            ->orderBy('waktuBooking')
            ->take($slotKosong)
            ->get();

        foreach ($menunggu as $booking) {
            $booking->update([
                'batasAmbil' => Carbon::now()->addHours(24)->format('Y-m-d H:i:s'),
            ]);
        }
    }

    private function expireStaleReservations(string $idBuku): void
    {
        $now = Carbon::now();

        $expired = $this->activeBookings($idBuku)
            ->whereNotNull('batasAmbil')
            ->where('batasAmbil', '<', $now)
            ->orderBy('posisiAntrian')
            ->get();

        foreach ($expired as $booking) {
            $booking->update([
                'statusBooking' => 'Dibatalkan',
                'batasAmbil' => null,
            ]);
        }

        $this->renumberQueue($idBuku);
        $this->allocateAvailableCopies($idBuku);
        $this->syncStatus($idBuku);
    }

    private function expireForBook(string $idBuku): void
    {
        DB::transaction(function () use ($idBuku) {
            if (Buku::where('idBuku', $idBuku)->lockForUpdate()->exists()) {
                $this->expireStaleReservations($idBuku);
            }
        });
    }

    private function expireAllStaleReservations(): void
    {
        $bookIds = Booking::where('statusBooking', 'Aktif')
            ->whereNotNull('batasAmbil')
            ->where('batasAmbil', '<', Carbon::now())
            ->pluck('idBuku')
            ->unique();

        foreach ($bookIds as $idBuku) {
            $this->expireForBook($idBuku);
        }
    }

    private function averageRating(Collection $ulasan): string
    {
        $ratings = $ulasan->pluck('nilaiRating')->filter(fn($nilai) => ! is_null($nilai));

        return $ratings->isEmpty()
            ? '0.0'
            : number_format((float) $ratings->avg(), 1, '.', '');
    }

    private function generateId(string $tabel, string $kolom, int $panjangPrefix, string $prefix): string
    {
        $offset = $panjangPrefix + 1;
        $terakhir = DB::table($tabel)
            ->orderByRaw("CAST(SUBSTRING({$kolom}, {$offset}) AS UNSIGNED) DESC")
            ->lockForUpdate()
            ->value($kolom);

        $nomor = ($terakhir && preg_match('/(\d+)$/', $terakhir, $cocok))
            ? (int) $cocok[1] + 1
            : 1;

        return $prefix . str_pad((string) $nomor, 3, '0', STR_PAD_LEFT);
    }

    private function handle(callable $callback, string $pesan, string $rute, array $parameter = [])
    {
        try {
            $callback();
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return redirect()->route($rute, $parameter)->with('success', $pesan);
    }

    private function reject(string $pesan): never
    {
        throw ValidationException::withMessages(['error' => $pesan]);
    }
}
