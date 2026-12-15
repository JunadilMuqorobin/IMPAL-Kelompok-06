<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Buku extends Model
{
    protected $table = 'buku';

    protected $primaryKey = 'idBuku';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'idBuku',
        'judul',
        'pengarang',
        'kategori',
        'status',
        'rating',
        'stok',
        'cover',
    ];

    protected $casts = [
        'stok' => 'integer',
    ];

    public function getCoverUrlAttribute(): ?string
    {
        if (! $this->cover) {
            return null;
        }

        return asset('storage/covers/' . ltrim($this->cover, '/'));
    }

    public function getStokTersediaAttribute(): int
    {
        $dipinjam = $this->relationLoaded('activeLoans')
            ? $this->activeLoans->count()
            : $this->activeLoans()->count();

        $dialokasikan = $this->relationLoaded('activeBookings')
            ? $this->activeBookings->whereNotNull('batasAmbil')->count()
            : $this->activeBookings()->whereNotNull('batasAmbil')->count();

        return max(0, (int) $this->stok - $dipinjam - $dialokasikan);
    }

    public function activeLoans()
    {
        return $this->hasMany(Peminjaman::class, 'idBuku', 'idBuku')
            ->whereIn('statusPengembalian', ['Dipinjam', 'Terlambat']);
    }

    public function activeBookings()
    {
        return $this->hasMany(Booking::class, 'idBuku', 'idBuku')
            ->where('statusBooking', 'Aktif');
    }

    public function peminjamans()
    {
        return $this->hasMany(Peminjaman::class, 'idBuku', 'idBuku');
    }

    public function bookings()
    {
        return $this->hasMany(Booking::class, 'idBuku', 'idBuku');
    }

    public function ulasans()
    {
        return $this->hasMany(Ulasan::class, 'idBuku', 'idBuku');
    }
}
