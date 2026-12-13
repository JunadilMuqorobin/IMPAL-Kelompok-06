<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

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
        'cover',
    ];

    public function getCoverUrlAttribute(): ?string
    {
        if (! $this->cover) {
            return null;
        }

        return asset('storage/covers/' . ltrim($this->cover, '/'));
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
