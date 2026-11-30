<?php

namespace Database\Seeders;

use App\Models\ProgramKeahlian;
use App\Models\Ruangan;
use App\Models\Aset;
use Illuminate\Database\Seeder;

class AsetSeeder extends Seeder
{
    public function run(): void
    {
        $programKeahlianTkj = ProgramKeahlian::where('kode_program_keahlian', 'TKJ')->first();
        
        $lab1 = Ruangan::where('kode_ruangan', 'R-LAB-TKJ-1')->first();
        $lab2 = Ruangan::where('kode_ruangan', 'R-LAB-TKJ-2')->first();
        $teori = Ruangan::where('kode_ruangan', 'R-TEORI-01')->first();
        $guru = Ruangan::where('kode_ruangan', 'R-GURU')->first();
        $server = Ruangan::where('kode_ruangan', 'R-SERVER')->first();

        $asets = [
            [
                'nama_aset'           => 'Laptop ASUS ExpertBook',
                'kode_barang'         => '3.05.01.05.001',
                'kategori'            => 'Elektronik',
                'jenis_aset'          => 'Modal',
                'satuan'              => 'Unit',
                'jumlah'              => 15, // Akan dipecah jadi 15 baris
                'ruangan_id'          => $lab1?->id,
                'kondisi'             => 'baik',
                'status'              => 'tersedia',
                'tahun_pengadaan'     => 2023,
                'program_keahlian_id' => $programKeahlianTkj->id,
                'harga_satuan_perolehan' => 8500000,
            ],
            [
                'nama_aset'           => 'Proyektor Epson EB-X51',
                'kode_barang'         => '3.05.02.04.004',
                'kategori'            => 'Elektronik',
                'jenis_aset'          => 'Modal',
                'satuan'              => 'Unit',
                'jumlah'              => 2,
                'ruangan_id'          => $teori?->id,
                'kondisi'             => 'baik',
                'status'              => 'dipinjam',
                'tahun_pengadaan'     => 2022,
                'program_keahlian_id' => $programKeahlianTkj->id,
                'harga_satuan_perolehan' => 5200000,
            ],
            [
                'nama_aset'           => 'Kursi Ergonomis Merk X',
                'kode_barang'         => '3.05.01.04.001',
                'kategori'            => 'Furnitur',
                'jenis_aset'          => 'Modal',
                'satuan'              => 'Buah',
                'jumlah'              => 5, // Dibuat 5 saja agar tidak terlalu banyak
                'ruangan_id'          => $guru?->id,
                'kondisi'             => 'rusak_ringan',
                'status'              => 'tersedia',
                'tahun_pengadaan'     => 2021,
                'program_keahlian_id' => $programKeahlianTkj->id,
                'harga_satuan_perolehan' => 750000,
            ],
            [
                'nama_aset'           => 'AC Daikin 1 PK',
                'kode_barang'         => '3.05.01.05.010',
                'kategori'            => 'Elektronik',
                'jenis_aset'          => 'Modal',
                'satuan'              => 'Unit',
                'jumlah'              => 4,
                'ruangan_id'          => $lab2?->id,
                'kondisi'             => 'baik',
                'status'              => 'tersedia',
                'tahun_pengadaan'     => 2024,
                'program_keahlian_id' => $programKeahlianTkj->id,
                'harga_satuan_perolehan' => 4500000,
            ],
            [
                'nama_aset'           => 'Server Rack Dell PowerEdge',
                'kode_barang'         => '3.05.01.05.002',
                'kategori'            => 'Elektronik',
                'jenis_aset'          => 'Modal',
                'satuan'              => 'Unit',
                'jumlah'              => 1,
                'ruangan_id'          => $server?->id,
                'kondisi'             => 'baik',
                'status'              => 'dalam_pemeliharaan',
                'tahun_pengadaan'     => 2025,
                'program_keahlian_id' => $programKeahlianTkj->id,
                'harga_satuan_perolehan' => 35000000,
            ],
        ];

        foreach ($asets as $asetData) {
            $jumlahTotal = $asetData['jumlah'];
            
            for ($i = 0; $i < $jumlahTotal; $i++) {
                // Modifikasi data sebelum disimpan
                $item = $asetData;
                $item['jumlah'] = 1; // Selalu 1 per baris (fisik)
                $item['nilai_perolehan'] = $item['harga_satuan_perolehan'];
                
                // Jika ingin membuat nomor urut tertentu rusak:
                if ($item['nama_aset'] === 'Laptop ASUS ExpertBook' && $i === 1) {
                    $item['kondisi'] = 'rusak_berat';
                }

                Aset::create($item);
            }
        }
    }
}
