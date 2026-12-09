<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Booking;
use App\Models\Buku;
use App\Models\Member;
use App\Models\Peminjaman;
use App\Models\Ulasan;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class BukuControllerTest extends TestCase
{
    use DatabaseTransactions;

    private function buku(array $overrides = []): Buku
    {
        static $counter = 0;
        $counter++;

        return Buku::create(array_merge([
            'idBuku' => 'B'.str_pad((string) (900 + $counter), 3, '0', STR_PAD_LEFT),
            'judul' => 'Buku Uji '.$counter,
            'pengarang' => 'Penulis Uji',
            'kategori' => 'Uji',
            'status' => 'Tersedia',
            'rating' => '0.0',
        ], $overrides));
    }

    private function member(bool $premium = false, array $overrides = []): Member
    {
        static $counter = 0;
        $counter++;

        return Member::create(array_merge([
            'idMember' => 'M'.str_pad((string) (900 + $counter), 3, '0', STR_PAD_LEFT),
            'nama' => 'Member Uji '.$counter,
            'email' => 'member'.$counter.'@uji.test',
            'kataSandi' => bcrypt('rahasia'),
            'tipeMember' => $premium ? 'Premium' : 'Basic',
            'maxPinjam' => $premium ? 5 : 1,
            'durasiPinjamHari' => $premium ? 30 : 7,
            'isPremium' => $premium,
        ], $overrides));
    }

    private function admin(): Admin
    {
        static $counter = 0;
        $counter++;

        return Admin::create([
            'idAdmin' => 'A'.str_pad((string) $counter, 3, '0', STR_PAD_LEFT),
            'nama' => 'Admin Uji',
            'email' => 'admin'.$counter.'@uji.test',
            'kataSandi' => bcrypt('rahasia'),
        ]);
    }

    private function pinjam(Member $member, Buku $buku, array $overrides = []): Peminjaman
    {
        static $counter = 0;
        $counter++;

        return Peminjaman::create(array_merge([
            'idPeminjaman' => 'P'.str_pad((string) (900 + $counter), 3, '0', STR_PAD_LEFT),
            'idMember' => $member->idMember,
            'idBuku' => $buku->idBuku,
            'tanggalPinjam' => Carbon::today()->toDateString(),
            'batasKembali' => Carbon::today()->addDays(7)->toDateString(),
            'tanggalKembali' => null,
            'statusPengembalian' => 'Dipinjam',
        ], $overrides));
    }

    private function reservasi(Member $member, Buku $buku, int $posisi, array $overrides = []): Booking
    {
        static $counter = 0;
        $counter++;

        return Booking::create(array_merge([
            'idBooking' => 'BK'.str_pad((string) (900 + $counter), 3, '0', STR_PAD_LEFT),
            'idMember' => $member->idMember,
            'idBuku' => $buku->idBuku,
            'waktuBooking' => Carbon::now()->subMinutes(10 - $posisi)->format('Y-m-d H:i:s'),
            'posisiAntrian' => $posisi,
            'statusBooking' => 'Aktif',
        ], $overrides));
    }

    public function test_book_pages_render_successfully(): void
    {
        $buku = $this->buku();
        $member = $this->member();
        $admin = $this->admin();

        $this->actingAs($member, 'member')
            ->get(route('member.dashboard'))
            ->assertOk()
            ->assertSee(route('member.books.index'));
        $this->get(route('member.books.index'))->assertOk();
        $this->get(route('member.books.show', $buku->idBuku))->assertOk();
        $this->get(route('member.books.borrowed'))->assertOk();
        $this->get(route('member.books.reservations'))->assertOk();
        $this->get(route('member.books.reviews'))->assertOk();

        $this->actingAs($admin, 'admin')
            ->get(route('admin.books.index'))
            ->assertOk();
        $this->get(route('admin.books.create'))->assertOk();
        $this->get(route('admin.books.show', $buku->idBuku))->assertOk();
        $this->get(route('admin.books.edit', $buku->idBuku))->assertOk();
        $this->get(route('admin.books.statistics'))->assertOk();
    }

    public function test_borrow_available_book_success(): void
    {
        $buku = $this->buku();
        $member = $this->member();

        $response = $this->actingAs($member, 'member')
            ->post(route('member.books.borrow', $buku->idBuku));

        $response->assertRedirect(route('member.books.show', $buku->idBuku));
        $response->assertSessionHas('success');
        $this->assertDatabaseHas('peminjaman', [
            'idMember' => $member->idMember,
            'idBuku' => $buku->idBuku,
            'statusPengembalian' => 'Dipinjam',
        ]);
        $this->assertSame('Dipinjam', $buku->fresh()->status);
    }

    public function test_borrow_unavailable_book_rejected(): void
    {
        $buku = $this->buku(['status' => 'Dipinjam']);
        $member = $this->member();

        $response = $this->actingAs($member, 'member')
            ->post(route('member.books.borrow', $buku->idBuku));

        $response->assertSessionHasErrors('error');
        $this->assertDatabaseCount('peminjaman', 0);
        $this->assertSame('Dipinjam', $buku->fresh()->status);
    }

    public function test_borrow_beyond_max_pinjam_rejected(): void
    {
        $member = $this->member(false, ['maxPinjam' => 1]);
        $pertama = $this->buku();
        $kedua = $this->buku();
        $this->pinjam($member, $pertama);

        $response = $this->actingAs($member, 'member')
            ->post(route('member.books.borrow', $kedua->idBuku));

        $response->assertSessionHasErrors('error');
        $this->assertDatabaseMissing('peminjaman', ['idBuku' => $kedua->idBuku]);
    }

    public function test_borrow_same_book_twice_rejected(): void
    {
        $buku = $this->buku(['status' => 'Tersedia']);
        $member = $this->member(false, ['maxPinjam' => 5]);
        $this->pinjam($member, $buku);

        $response = $this->actingAs($member, 'member')
            ->post(route('member.books.borrow', $buku->idBuku));

        $response->assertSessionHasErrors('error');
        $this->assertSame(1, Peminjaman::where('idBuku', $buku->idBuku)->count());
    }

    public function test_basic_member_reserve_rejected(): void
    {
        $buku = $this->buku(['status' => 'Dipinjam']);
        $peminjam = $this->member();
        $this->pinjam($peminjam, $buku);
        $basic = $this->member(false);

        $response = $this->actingAs($basic, 'member')
            ->post(route('member.books.reserve', $buku->idBuku));

        $response->assertSessionHasErrors('error');
        $this->assertDatabaseCount('booking', 0);
    }

    public function test_premium_member_reserve_borrowed_book_success(): void
    {
        $buku = $this->buku(['status' => 'Dipinjam']);
        $peminjam = $this->member();
        $this->pinjam($peminjam, $buku);
        $premium = $this->member(true);

        $response = $this->actingAs($premium, 'member')
            ->post(route('member.books.reserve', $buku->idBuku));

        $response->assertSessionHas('success');
        $this->assertDatabaseHas('booking', [
            'idBuku' => $buku->idBuku,
            'idMember' => $premium->idMember,
            'posisiAntrian' => 1,
            'statusBooking' => 'Aktif',
        ]);
        $this->assertSame('Dipinjam', $buku->fresh()->status);
    }

    public function test_cancel_active_reservation_success(): void
    {
        $buku = $this->buku(['status' => 'Dipinjam']);
        $peminjam = $this->member();
        $this->pinjam($peminjam, $buku);
        $premium = $this->member(true);
        $booking = $this->reservasi($premium, $buku, 1);

        $response = $this->actingAs($premium, 'member')
            ->post(route('member.bookings.cancel', $booking->idBooking));

        $response->assertRedirect(route('member.books.reservations'));
        $this->assertSame('Dibatalkan', $booking->fresh()->statusBooking);
        $this->assertSame('Dipinjam', $buku->fresh()->status);
    }

    public function test_review_without_borrowing_history_rejected(): void
    {
        $buku = $this->buku();
        $member = $this->member();

        $response = $this->actingAs($member, 'member')
            ->post(route('member.books.review', $buku->idBuku), [
                'nilaiRating' => 5,
                'komentar' => 'Bagus',
            ]);

        $response->assertSessionHasErrors('error');
        $this->assertDatabaseCount('ulasan', 0);
    }

    public function test_duplicate_review_updates_existing(): void
    {
        $buku = $this->buku();
        $member = $this->member();
        $this->pinjam($member, $buku);
        Ulasan::create([
            'idUlasan' => 'U900',
            'idMember' => $member->idMember,
            'idBuku' => $buku->idBuku,
            'nilaiRating' => 3,
            'komentar' => 'Lama',
            'tanggalUlasan' => Carbon::today()->toDateString(),
        ]);

        $response = $this->actingAs($member, 'member')
            ->post(route('member.books.review', $buku->idBuku), [
                'nilaiRating' => 5,
                'komentar' => 'Diperbarui',
            ]);

        $response->assertSessionHas('success');
        $this->assertSame(1, Ulasan::where('idBuku', $buku->idBuku)->count());
        $this->assertDatabaseHas('ulasan', [
            'idBuku' => $buku->idBuku,
            'nilaiRating' => 5,
            'komentar' => 'Diperbarui',
        ]);
        $this->assertSame('5.0', $buku->fresh()->rating);
    }

    public function test_delete_book_with_active_loan_rejected(): void
    {
        $buku = $this->buku(['status' => 'Dipinjam']);
        $member = $this->member();
        $this->pinjam($member, $buku);

        $response = $this->actingAs($this->admin(), 'admin')
            ->delete(route('admin.books.destroy', $buku->idBuku));

        $response->assertSessionHasErrors('error');
        $this->assertDatabaseHas('buku', ['idBuku' => $buku->idBuku]);
    }

    public function test_return_with_reservation_status_becomes_dibooking(): void
    {
        $buku = $this->buku(['status' => 'Dipinjam']);
        $peminjam = $this->member();
        $pinjaman = $this->pinjam($peminjam, $buku);
        $premium = $this->member(true);
        $booking = $this->reservasi($premium, $buku, 1);

        $response = $this->actingAs($this->admin(), 'admin')
            ->post(route('admin.books.return', $buku->idBuku));

        $response->assertSessionHas('success');
        $this->assertSame('Dibooking', $buku->fresh()->status);
        $this->assertSame('Dikembalikan', $pinjaman->fresh()->statusPengembalian);
        $this->assertSame('Aktif', $booking->fresh()->statusBooking);
    }

    public function test_return_without_reservation_status_becomes_tersedia(): void
    {
        $buku = $this->buku(['status' => 'Dipinjam']);
        $peminjam = $this->member();
        $pinjaman = $this->pinjam($peminjam, $buku);

        $response = $this->actingAs($this->admin(), 'admin')
            ->post(route('admin.books.return', $buku->idBuku));

        $response->assertSessionHas('success');
        $this->assertSame('Tersedia', $buku->fresh()->status);
        $this->assertSame('Dikembalikan', $pinjaman->fresh()->statusPengembalian);
    }

    public function test_queue_renumber_after_first_reservation_canceled(): void
    {
        $buku = $this->buku(['status' => 'Dibooking']);
        $pertama = $this->member(true);
        $kedua = $this->member(true);
        $ketiga = $this->member(true);
        $bookingPertama = $this->reservasi($pertama, $buku, 1);
        $bookingKedua = $this->reservasi($kedua, $buku, 2);
        $bookingKetiga = $this->reservasi($ketiga, $buku, 3);

        $this->actingAs($pertama, 'member')
            ->post(route('member.bookings.cancel', $bookingPertama->idBooking))
            ->assertSessionHas('success');

        $this->assertSame(1, $bookingKedua->fresh()->posisiAntrian);
        $this->assertSame(2, $bookingKetiga->fresh()->posisiAntrian);
        $this->assertSame('Dibooking', $buku->fresh()->status);
    }

    public function test_second_in_queue_cannot_claim_before_first(): void
    {
        $buku = $this->buku(['status' => 'Dibooking']);
        $pertama = $this->member(true);
        $kedua = $this->member(true);
        $this->reservasi($pertama, $buku, 1);
        $bookingKedua = $this->reservasi($kedua, $buku, 2);

        $response = $this->actingAs($kedua, 'member')
            ->post(route('member.bookings.claim', $bookingKedua->idBooking));

        $response->assertSessionHasErrors('error');
        $this->assertSame('Aktif', $bookingKedua->fresh()->statusBooking);
        $this->assertSame(0, Peminjaman::where('idBuku', $buku->idBuku)->count());
    }

    public function test_first_in_queue_can_claim_and_status_becomes_dipinjam(): void
    {
        $buku = $this->buku(['status' => 'Dibooking']);
        $pertama = $this->member(true);
        $booking = $this->reservasi($pertama, $buku, 1);

        $response = $this->actingAs($pertama, 'member')
            ->post(route('member.bookings.claim', $booking->idBooking));

        $response->assertSessionHas('success');
        $this->assertSame('Selesai', $booking->fresh()->statusBooking);
        $this->assertDatabaseHas('peminjaman', ['idBuku' => $buku->idBuku, 'idMember' => $pertama->idMember]);
        $this->assertSame('Dipinjam', $buku->fresh()->status);
    }

    public function test_expired_first_reservation_is_canceled_and_next_promoted(): void
    {
        $buku = $this->buku(['status' => 'Dibooking']);
        $peminjam = $this->member();
        $this->pinjam($peminjam, $buku, [
            'tanggalKembali' => Carbon::today()->subDays(5)->toDateString(),
            'statusPengembalian' => 'Dikembalikan',
        ]);
        $pertama = $this->member(true);
        $kedua = $this->member(true);
        $waktuLama = Carbon::now()->subDays(5)->format('Y-m-d H:i:s');
        $bookingPertama = $this->reservasi($pertama, $buku, 1, ['waktuBooking' => $waktuLama]);
        $bookingKedua = $this->reservasi($kedua, $buku, 2, ['waktuBooking' => $waktuLama]);

        $this->actingAs($kedua, 'member')->get(route('member.books.reservations'));

        $this->assertSame('Dibatalkan', $bookingPertama->fresh()->statusBooking);
        $this->assertSame(1, $bookingKedua->fresh()->posisiAntrian);
        $this->assertSame('Dibooking', $buku->fresh()->status);
    }
}
