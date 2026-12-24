<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RkaItem extends Model
{
    use HasFactory;

    protected $table = 'rka_item';

    public const KEPUTUSAN_DISETUJUI = 'disetujui';
    public const KEPUTUSAN_DISETUJUI_CATATAN = 'disetujui_dengan_catatan';
    public const KEPUTUSAN_BELUM_DISETUJUI = 'belum_disetujui';

    public const TINDAK_LANJUT_PRIORITAS = 'Diprioritaskan';
    public const TINDAK_LANJUT_CATATAN = 'Disetujui dengan Catatan';
    public const TINDAK_LANJUT_BERIKUTNYA = 'Belum Disetujui';

    protected $fillable = [
        'rka_program_id',
        'kebutuhan',
        'spesifikasi',
        'analisis_penggunaan',
        'volume',
        'volume_usulan',
        'satuan',
        'satuan_usulan',
        'wajib_analisis',
        'link_referensi',
        'keterangan',
        'keputusan',
        'catatan_penolakan',
        'catatan',
        'status_tindak_lanjut',
        'harga_satuan',
        'total_harga',
        'anggaran_barang_jasa',
        'anggaran_modal',
        'anggaran_jumlah',
        'kode_rekening',
        'kode_program',
        'kode_prog',
        'kode_sub_prog',
        'kode_kegiatan',
        'lokasi_kegiatan',
    ];

    protected function casts(): array
    {
        return [
            'volume'               => 'integer',
            'volume_usulan'        => 'integer',
            'wajib_analisis'       => 'boolean',
            'harga_satuan'         => 'decimal:2',
            'total_harga'          => 'decimal:2',
            'anggaran_barang_jasa' => 'decimal:2',
            'anggaran_modal'       => 'decimal:2',
            'anggaran_jumlah'      => 'decimal:2',
        ];
    }

    public function program(): BelongsTo
    {
        return $this->belongsTo(RkaProgram::class, 'rka_program_id');
    }
}
