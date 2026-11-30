<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProgramKeahlian extends Model
{
    use HasFactory;

    protected $table = 'program_keahlian';

    protected $fillable = [
        'kode_program_keahlian',
        'nama_program_keahlian',
        'kepala_program_keahlian',
        'deskripsi',
    ];

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'program_keahlian_id');
    }

    public function ruangans(): HasMany
    {
        return $this->hasMany(Ruangan::class, 'program_keahlian_id');
    }

    public function asets(): HasMany
    {
        return $this->hasMany(Aset::class, 'program_keahlian_id');
    }
}
