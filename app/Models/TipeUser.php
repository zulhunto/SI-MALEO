<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TipeUser extends Model
{
    use HasFactory;

    protected $table = 'tipe_users';

    protected $fillable = [
        'role_utama',
        'nama_tipe',
        'deskripsi',
        'permissions',
    ];

    protected $casts = [
        'permissions' => 'array',
    ];

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'tipe_user_id');
    }

    public function hasPermission(string $permission): bool
    {
        if (!$this->permissions) return false;
        if (in_array($permission, $this->permissions) || in_array('*', $this->permissions)) {
            return true;
        }

        // Kelola implies base permission
        if ($permission === 'inventaris_modal' && in_array('inventaris_modal_kelola', $this->permissions)) {
            return true;
        }
        if ($permission === 'inventaris_habis_pakai' && in_array('inventaris_habis_pakai_kelola', $this->permissions)) {
            return true;
        }

        return false;
    }

    public static function getAvailablePermissions(): array
    {
        return [
            [
                'group' => 'TUGAS TAMBAHAN (GURU)',
                'items' => [
                    [
                        'key'         => 'rka_pengajuan',
                        'label'       => 'Pengajuan RKA',
                        'description' => 'Akses untuk mengajukan RKA sebagai Unit Pengusul (Koordinator Mapel / Waka Bidang Lainnya)',
                    ],
                ]
            ],
            [
                'group' => 'MANAJEMEN ASET (OPERATOR)',
                'items' => [
                    [
                        'key'         => 'inventaris_modal',
                        'label'       => 'Inventaris Modal (Lihat)',
                        'href'        => '/inventaris/modal',
                        'icon'        => 'cube',
                        'description' => 'Melihat katalog aset modal KIB, spesifikasi, lokasi ruangan, dan detail unit (Read-Only)',
                        'routes'      => ['inventaris.modal', 'inventaris.detail', 'inventaris.rincian', 'inventaris.export', 'inventaris.qrcode'],
                    ],
                    [
                        'key'         => 'inventaris_modal_kelola',
                        'label'       => 'Kelola Aset Modal (CRUD)',
                        'description' => 'Hak menambah aset baru, mengedit data, menghapus, import Excel, dan ajukan penghapusan aset modal',
                        'routes'      => ['inventaris.create', 'inventaris.store', 'inventaris.edit', 'inventaris.update', 'inventaris.destroy', 'inventaris.import', 'inventaris.import.*', 'inventaris.penghapusan.*'],
                    ],
                    [
                        'key'         => 'inventaris_habis_pakai',
                        'label'       => 'Inventaris Habis Pakai (Lihat)',
                        'href'        => '/inventaris/habis-pakai',
                        'icon'        => 'boxes',
                        'description' => 'Melihat katalog dan persediaan sisa stok fisik barang habis pakai (Read-Only)',
                        'routes'      => ['inventaris.habis-pakai', 'inventaris.detail', 'inventaris.export'],
                    ],
                    [
                        'key'         => 'inventaris_habis_pakai_kelola',
                        'label'       => 'Kelola Habis Pakai (CRUD)',
                        'description' => 'Hak menambah barang baru, mengubah data/stok persediaan, menghapus, dan import Excel BHP',
                        'routes'      => ['inventaris.create', 'inventaris.store', 'inventaris.edit', 'inventaris.update', 'inventaris.destroy'],
                    ],
                    [
                        'key'         => 'histori_penerimaan_bhp',
                        'label'       => 'Histori Penerimaan BHP',
                        'href'        => '/operator/penerimaan-bhp',
                        'icon'        => 'clock',
                        'description' => 'Log riwayat transaksi penerimaan dan penambahan stok barang persediaan habis pakai',
                        'routes'      => ['operator.penerimaan-bhp.*', 'penerimaan-bhp.*'],
                    ],
                    [
                        'key'         => 'mutasi_aset',
                        'label'       => 'Mutasi Aset',
                        'href'        => '/mutasi',
                        'icon'        => 'switch',
                        'description' => 'Pencatatan dan riwayat perpindahan / mutasi lokasi aset',
                        'routes'      => ['mutasi.*'],
                    ],
                    [
                        'key'         => 'ruangan',
                        'label'       => 'Ruangan',
                        'href'        => '/ruangan',
                        'icon'        => 'building',
                        'description' => 'Pengelolaan daftar ruangan, laboratorium, dan fasilitas sekolah',
                        'routes'      => ['ruangan.*'],
                    ],
                    [
                        'key'         => 'distribusi_aset',
                        'label'       => 'Distribusi Aset',
                        'href'        => '/distribusi',
                        'icon'        => 'boxes',
                        'description' => 'Pencatatan penyerahan/distribusi barang dan cetak berita acara',
                        'routes'      => ['distribusi.*'],
                    ],
                    [
                        'key'         => 'pengeluaran_bhp',
                        'label'       => 'Pengeluaran BHP',
                        'href'        => '/operator/pengeluaran-bhp',
                        'icon'        => 'clipboard-list',
                        'description' => 'Pencatatan dan buku catatan pengeluaran barang habis pakai',
                        'routes'      => ['operator.pengeluaran-bhp.*', 'pengeluaran-bhp.*'],
                    ],
                    [
                        'key'         => 'pemeliharaan',
                        'label'       => 'Pemeliharaan',
                        'href'        => '/pemeliharaan',
                        'icon'        => 'wrench',
                        'description' => 'Pencatatan riwayat perawatan, servis, dan pemeliharaan aset',
                        'routes'      => ['pemeliharaan.*'],
                    ],
                ],
            ],
            [
                'group' => 'PERENCANAAN & ANGGARAN (OPERATOR)',
                'items' => [
                    [
                        'key'         => 'kertas_kerja_rka',
                        'label'       => 'Kertas Kerja RKA',
                        'href'        => '/operator/rka',
                        'icon'        => 'document-text',
                        'description' => 'Menelaah dan mengolah kertas kerja usulan RKA dari unit/program keahlian',
                        'routes'      => ['operator.rka.*'],
                    ],
                    [
                        'key'         => 'anggaran_pemeliharaan',
                        'label'       => 'Anggaran Pemeliharaan',
                        'href'        => '/operator/anggaran-pemeliharaan',
                        'icon'        => 'clipboard-list',
                        'description' => 'Pengelolaan rancangan dan realisasi anggaran pemeliharaan sarpras',
                        'routes'      => ['operator.anggaran-pemeliharaan.*'],
                    ],
                ],
            ],
            [
                'group' => 'LAYANAN (OPERATOR)',
                'items' => [
                    [
                        'key'         => 'peminjaman',
                        'label'       => 'Peminjaman',
                        'href'        => '/peminjaman',
                        'icon'        => 'arrows',
                        'description' => 'Pengelolaan, persetujuan, dan pengembalian peminjaman aset / ruangan',
                        'routes'      => ['peminjaman.*'],
                    ],
                ],
            ],
            [
                'group' => 'LAPORAN (OPERATOR)',
                'items' => [
                    [
                        'key'         => 'laporan_kerusakan',
                        'label'       => 'Laporan Kerusakan',
                        'href'        => '/laporan-kerusakan',
                        'icon'        => 'warning',
                        'description' => 'Monitoring dan tindak lanjut aduan kerusakan sarana prasarana',
                        'routes'      => ['laporan.kerusakan.*'],
                    ],
                    [
                        'key'         => 'laporan',
                        'label'       => 'Laporan',
                        'href'        => '/laporan',
                        'icon'        => 'chart-bar',
                        'description' => 'Rekapitulasi laporan buku inventaris KIB, KIR, dan Berita Acara',
                        'routes'      => ['laporan.index', 'laporan.kib', 'laporan.kir', 'laporan.rekapitulasi', 'laporan.berita-acara'],
                    ],
                ],
            ],
        ];
    }
}
