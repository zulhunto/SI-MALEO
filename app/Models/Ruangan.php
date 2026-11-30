<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ruangan extends Model
{
    use HasFactory;

    protected $table = 'ruangan';

    protected $fillable = [
        'kode_ruangan',
        'nama_ruangan',
        'program_keahlian_id',
        'kapasitas',
        'lantai',
        'foto',
        'status',
        'fasilitas',
        'guru_id',
        'bisa_dipinjam',
        'jenis_ruangan',
    ];

    protected $casts = [
        'fasilitas'     => 'array',
        'bisa_dipinjam' => 'boolean',
    ];

    public function programKeahlian(): BelongsTo
    {
        return $this->belongsTo(ProgramKeahlian::class, 'program_keahlian_id');
    }

    public function guru(): BelongsTo
    {
        return $this->belongsTo(Guru::class, 'guru_id');
    }



    public function asets(): HasMany
    {
        return $this->hasMany(Aset::class);
    }

    public function peminjamans(): HasMany
    {
        return $this->hasMany(Peminjaman::class);
    }
}