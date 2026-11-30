<?php

namespace App\Http\Controllers;

use App\Exports\AsetExport;
use App\Exports\AsetFailedImportExport;
use App\Exports\AsetTemplateExport;
use App\Http\Requests\StoreAsetRequest;
use App\Http\Requests\UpdateAsetRequest;
use App\Jobs\ProcessAsetImportJob;
use App\Models\Aset;
use App\Models\AsetImportLog;
use App\Models\Ruangan;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Maatwebsite\Excel\Facades\Excel;

class AsetController extends Controller
{
    /**
     * Tampilkan halaman daftar inventaris Aset Modal.
     */
    public function indexModal()
    {
        return $this->renderIndex('Modal');
    }

    /**
     * Tampilkan halaman daftar inventaris Barang Habis Pakai.
     */
    public function indexHabisPakai()
    {
        if (auth()->user()?->role === 'kaprog') {
            return redirect()->route('inventaris.modal')->with('error', 'Akses dibatasi. Kepala Program Keahlian hanya mengelola Inventaris Modal.');
        }
        return $this->renderIndex('Barang Habis Pakai');
    }

    /**
     * Tampilkan halaman rincian unit aset modal (berdasarkan nama)
     */
    public function rincian(Request $request)
    {
        $nama = $request->query('nama');
        $kodeBarang = $request->query('kode_barang');

        if (!$nama && !$kodeBarang) {
            return redirect()->route('inventaris.modal');
        }

        $user = auth()->user();
        $query = Aset::with(['programKeahlian', 'ruangan'])
            ->where(function ($q) {
                $q->where('jenis_aset', 'Modal')->orWhereNull('jenis_aset');
            })
            ->where(function ($q) {
                $q->whereNull('status')->orWhere('status', '!=', 'dihapus');
            });

        if ($kodeBarang) {
            $query->where('kode_barang', $kodeBarang);
        }
        if ($nama) {
            $query->where('nama_aset', $nama);
        }

        if ($user && $user->role === 'kaprog' && $user->program_keahlian_id) {
            $query->where('program_keahlian_id', $user->program_keahlian_id);
        }

        $assets = $query->orderByRaw('CAST(nomor_register AS UNSIGNED) ASC')
            ->orderBy('nomor_register', 'asc')
            ->get()
            ->map(function ($aset) {
                $hargaSatuan = $aset->harga_satuan_perolehan ?? $aset->harga_perolehan ?? 0;
                $jumlah = (int)($aset->jumlah ?? 1);
                $nilaiTotal = $aset->nilai_perolehan ?? ($hargaSatuan * $jumlah);

                return [
                    'id'                     => $aset->id,
                    'kode'                   => $aset->kode_aset,
                    'kode_barang'            => $aset->kode_barang,
                    'nomor_register'         => $aset->nomor_register,
                    'nama'                   => $aset->nama_aset,
                    'merek_tipe'             => $aset->merek_tipe ?? $aset->merk,
                    'spesifikasi'            => $aset->spesifikasi,
                    'kategori'               => $aset->kategori,
                    'jenis'                  => $aset->jenis_aset ?? 'Modal',
                    'satuan'                 => $aset->satuan,
                    'jumlah'                 => $jumlah,
                    'harga_satuan_perolehan' => (float)$hargaSatuan,
                    'nilai_perolehan'        => (float)$nilaiTotal,
                    'ruangan'                => $aset->ruangan->nama_ruangan ?? 'Tidak ada',
                    'kondisi'                => $aset->kondisi_barang ?? ucwords(str_replace('_', ' ', $aset->kondisi ?? 'Baik')),
                    'tanggal_perolehan'      => $aset->tanggal_perolehan,
                    'tahun_pengadaan'        => $aset->tahun_pengadaan ?? $aset->tahun_pembelian,
                    'cara_perolehan'         => $aset->cara_perolehan,
                    'batas_stok_minimum'     => $aset->batas_stok_minimum,
                    'tanggal_kadaluarsa'     => $aset->tanggal_kadaluarsa,
                    'qr_code'                => $aset->qr_code ?? ('QR-' . ($aset->kode_aset ?: $aset->id)),
                ];
            });

        $firstItem = $assets->first();
        $ruanganList = \App\Models\Ruangan::orderBy('nama_ruangan')->get(['id', 'nama_ruangan']);

        return Inertia::render('Inventaris/Rincian', [
            'namaAset'    => $nama ?: ($firstItem['nama'] ?? 'Aset Modal'),
            'kodeBarang'  => $kodeBarang ?: ($firstItem['kode_barang'] ?? '-'),
            'units'       => $assets,
            'ruanganList' => $ruanganList,
            'baseAsset'   => $firstItem,
        ]);
    }

    /**
     * Fungsi helper untuk merender halaman index berdasarkan jenis aset.
     */
    private function renderIndex($jenis)
    {
        $user = auth()->user();
        if ($jenis === 'Modal') {
            $query = Aset::with(['programKeahlian', 'ruangan'])->where(function ($q) {
                $q->where('jenis_aset', 'Modal')->orWhereNull('jenis_aset');
            })->where(function ($q) {
                $q->whereNull('status')->orWhere('status', '!=', 'dihapus');
            });
        } else {
            $query = Aset::with(['programKeahlian', 'ruangan'])->where('jenis_aset', $jenis)
                ->where(function ($q) {
                    $q->whereNull('status')->orWhere('status', '!=', 'dihapus');
                });
        }
        if ($user && $user->role === 'kaprog' && $user->program_keahlian_id) {
            $query->where('program_keahlian_id', $user->program_keahlian_id);
        }

        $assets = $query->get()->map(function ($aset) use ($jenis) {
            $isBHP = ($jenis === 'Barang Habis Pakai' || $aset->jenis_aset === 'Barang Habis Pakai');
            $hargaSatuan = $aset->harga_satuan_perolehan ?? $aset->harga_perolehan ?? 0;
            $jumlah = (int)($aset->jumlah ?? 1);
            $nilaiTotal = $aset->nilai_perolehan ?? ($hargaSatuan * $jumlah);

            return [
                'id'                     => $aset->id,
                'kode'                   => $isBHP ? null : $aset->kode_aset,
                'kode_barang'            => $isBHP ? null : $aset->kode_barang,
                'nomor_register'         => $isBHP ? null : $aset->nomor_register,
                'nama'                   => $aset->nama_aset,
                'merek_tipe'             => $aset->merek_tipe ?? $aset->merk,
                'spesifikasi'            => $aset->spesifikasi,
                'kategori'               => $aset->kategori,
                'jenis'                  => $aset->jenis_aset ?? 'Modal',
                'jenis_aset'             => $aset->jenis_aset ?? 'Modal',
                'satuan'                 => $aset->satuan,
                'jumlah'                 => $jumlah,
                'satuan_kemasan'         => $aset->satuan_kemasan,
                'isi_per_kemasan'        => (int)($aset->isi_per_kemasan ?? 1),
                'jumlah_kemasan'         => $aset->jumlah_kemasan,
                'harga_kemasan'          => (float)($aset->harga_kemasan ?? 0),
                'harga_satuan_perolehan' => (float)$hargaSatuan,
                'nilai_perolehan'        => (float)$nilaiTotal,
                'ruangan'                => $aset->ruangan->nama_ruangan ?? 'Tidak ada',
                'kondisi'                => $aset->kondisi_barang ?? ucwords(str_replace('_', ' ', $aset->kondisi ?? 'Baik')),
                'status'                 => ucwords(str_replace('_', ' ', $aset->status ?? 'tersedia')),
                'tahun'                  => $aset->tahun_pengadaan,
                'tanggal_kadaluarsa'     => $aset->tanggal_kadaluarsa ? \Carbon\Carbon::parse($aset->tanggal_kadaluarsa)->format('d/m/Y') : null,
                'batas_stok_minimum'     => (int)($aset->batas_stok_minimum ?? 0),
                'dokumentasi_url'        => $aset->dokumentasi_url,
                'qr_code'                => $isBHP ? null : ($aset->qr_code ?? ('QR-' . ($aset->kode_aset ?: $aset->id))),
            ];
        });

        $ruanganList = \App\Models\Ruangan::orderBy('nama_ruangan')->get(['id', 'nama_ruangan']);

        return Inertia::render('Inventaris/Index', [
            'assetsProp'  => $assets,
            'jenisAset'   => $jenis,
            'ruanganList' => $ruanganList,
        ]);
    }

    /**
     * Export data inventaris ke PDF / Excel.
     */
    public function export(Request $request)
    {
        $type = $request->query('type', 'excel');
        $jenis = $request->query('jenis');

        // Tentukan nama file yang informatif
        $prefix = 'laporan-inventaris-aset';
        if ($jenis === 'habis-pakai' || $jenis === 'Barang Habis Pakai') {
            $prefix = 'laporan-inventaris-barang-habis-pakai';
        } elseif ($jenis === 'modal' || $jenis === 'Modal') {
            $prefix = 'laporan-inventaris-aset-modal';
        }

        $dateSuffix = date('Ymd_His');

        if ($type === 'pdf') {
            $query = Aset::with(['programKeahlian', 'ruangan'])
                ->where(function ($q) {
                    $q->whereNull('status')->orWhere('status', '!=', 'dihapus');
                });

            if ($jenis === 'habis-pakai' || $jenis === 'Barang Habis Pakai') {
                $query->where('jenis_aset', 'Barang Habis Pakai');
            } elseif ($jenis === 'modal' || $jenis === 'Modal') {
                $query->where('jenis_aset', 'Modal');
            }

            $user = auth()->user();
            if ($user && $user->role === 'kaprog' && $user->program_keahlian_id) {
                $query->where('program_keahlian_id', $user->program_keahlian_id);
            }

            if ($request->filled('kategori')) {
                $query->where('kategori', $request->query('kategori'));
            }

            if ($request->filled('tahun')) {
                $query->where('tahun_pengadaan', $request->query('tahun'));
            }

            if ($request->filled('kondisi')) {
                $kondisi = $request->query('kondisi');
                $query->where(function ($q) use ($kondisi) {
                    $q->where('kondisi_barang', $kondisi)
                      ->orWhere('kondisi', $kondisi);
                });
            }

            if ($request->filled('search')) {
                $search = $request->query('search');
                $query->where(function ($q) use ($search) {
                    $q->where('nama_aset', 'like', "%{$search}%")
                      ->orWhere('kode_aset', 'like', "%{$search}%")
                      ->orWhere('kode_barang', 'like', "%{$search}%")
                      ->orWhere('merek_tipe', 'like', "%{$search}%");
                });
            }

            $assets = $query->orderBy('id', 'desc')->get();
            $tampilan = $request->query('tampilan', 'nama');
            $pdf = Pdf::loadView('exports.aset-pdf', compact('assets', 'tampilan'))->setPaper('a4', 'landscape');
            return $pdf->download("{$prefix}-{$dateSuffix}.pdf");
        }
        
        return Excel::download(new AsetExport($request), "{$prefix}-{$dateSuffix}.xlsx");
    }

    /**
     * Tampilkan halaman scanner/QR.
     */
    public function qrcode()
    {
        $assets = Aset::with('ruangan')
            ->where(function ($q) {
                $q->whereNull('status')->orWhere('status', '!=', 'dihapus');
            })
            ->orderBy('id', 'desc')
            ->get()
            ->map(function ($aset) {
                return [
                    'id'       => $aset->id,
                    'kode'     => $aset->kode_barang ?? $aset->kode_aset ?? '-',
                    'nama'     => $aset->nama_aset,
                    'kategori' => $aset->kategori ?? '-',
                    'ruangan'  => $aset->ruangan->nama_ruangan ?? 'Tidak ada',
                    'qr_code'  => $aset->qr_code ?? ('QR-' . ($aset->kode_aset ?: $aset->id)),
                ];
            });

        return Inertia::render('Inventaris/QrCode', [
            'assetsProp' => $assets
        ]);
    }

    /**
     * Verifikasi hak kelola (CRUD) aset untuk operator dan role lainnya.
     */
    private function checkManagePermission($jenisAset = 'Modal'): void
    {
        $user = auth()->user();
        if (!$user) {
            abort(401);
        }

        if (in_array($user->role, ['admin', 'sarpras'])) {
            return;
        }

        if ($user->role === 'waka') {
            abort(403, 'Waka Sarpras hanya memiliki hak akses untuk melihat data inventaris (Read-Only).');
        }

        if ($user->role === 'kaprog') {
            abort(403, 'Kaprog tidak memiliki hak akses untuk mengubah data inventaris.');
        }

        if ($user->role === 'operator') {
            $isBhp = (strtolower((string)$jenisAset) === 'barang habis pakai' || strtolower((string)$jenisAset) === 'habis-pakai');
            $requiredPerm = $isBhp ? 'inventaris_habis_pakai_kelola' : 'inventaris_modal_kelola';

            if (!$user->canAccessMenu($requiredPerm)) {
                abort(403, 'Tipe operator Anda hanya memiliki hak akses melihat data (Read-Only) dan tidak dapat mengelola/mengubah aset.');
            }
            return;
        }

        abort(403, 'Anda tidak memiliki hak akses untuk mengelola aset.');
    }

    /**
     * Tampilkan halaman buat aset baru.
     */
    public function create(Request $request)
    {
        $user = auth()->user();
        $defaultJenis = 'modal';
        if ($user && $user->role === 'operator' && !$user->canAccessMenu('inventaris_modal') && $user->canAccessMenu('inventaris_habis_pakai')) {
            $defaultJenis = 'habis-pakai';
        }

        $jenisParam = $request->query('jenis', $defaultJenis);
        $this->checkManagePermission($jenisParam);

        $existingAssets = Aset::select('nama_aset', 'kode_barang', 'kategori', 'satuan', 'merek_tipe')
            ->whereNotNull('nama_aset')
            ->where('nama_aset', '!=', '')
            ->distinct()
            ->orderBy('nama_aset')
            ->get();

        $existingNames = $existingAssets->pluck('nama_aset')->unique()->values();

        // Ambil nomor register tertinggi per kode_barang dan nama_aset (mendukung format satuan maupun range kolektif)
        $rawRegisters = Aset::whereNotNull('nomor_register')
            ->where('nomor_register', '!=', '')
            ->get(['kode_barang', 'nama_aset', 'nomor_register']);

        $latestRegisters = [];
        $latestRegistersByName = [];

        foreach ($rawRegisters as $row) {
            $regStr = trim($row->nomor_register);
            $regNum = 0;
            if (preg_match('/(\d+)\s*$/', $regStr, $matches)) {
                $regNum = (int)$matches[1];
            } else if (is_numeric($regStr)) {
                $regNum = (int)$regStr;
            }

            if ($row->kode_barang) {
                $kb = $row->kode_barang;
                $latestRegisters[$kb] = max($latestRegisters[$kb] ?? 0, $regNum);
            }
            if ($row->nama_aset) {
                $na = $row->nama_aset;
                $latestRegistersByName[$na] = max($latestRegistersByName[$na] ?? 0, $regNum);
            }
        }

        $ruangans = Ruangan::select('id', 'nama_ruangan')
            ->orderBy('nama_ruangan')
            ->get();

        $gurus = \App\Models\Guru::select('id', 'nama')
            ->orderBy('nama')
            ->get();

        $programKeahlians = \App\Models\ProgramKeahlian::select('id', 'nama_program_keahlian', 'kode_program_keahlian')
            ->orderBy('nama_program_keahlian')
            ->get();

        return Inertia::render('Inventaris/Create', [
            'existingNames'         => $existingNames,
            'existingAssets'        => $existingAssets,
            'latestRegisters'       => $latestRegisters,
            'latestRegistersByName' => $latestRegistersByName,
            'ruangansProp'          => $ruangans,
            'gurusProp'             => $gurus,
            'programKeahliansProp'  => $programKeahlians,
            'defaultJenis'          => $jenisParam,
        ]);
    }

    /**
     * Simpan aset baru ke dalam database.
     */
    public function store(StoreAsetRequest $request)
    {
        $jenis = $request->input('jenis_aset') ?? $request->input('jenis') ?? $request->query('jenis') ?? 'Modal';
        $this->checkManagePermission($jenis);

        // 1. Upload dokumentasi jika ada
        $dokumentasiPath = null;
        if ($request->hasFile('dokumentasi')) {
            $dokumentasiPath = $request->file('dokumentasi')->store('dokumentasi_aset', 'public');
        }

        // 2. Tentukan Program Keahlian ID
        $user = auth()->user();
        $programKeahlianId = ($user && $user->role === 'kaprog' && $user->program_keahlian_id) 
            ? $user->program_keahlian_id 
            : ($request->filled('program_keahlian_id') ? (int) $request->program_keahlian_id : null);

        // Resolve ruangan_id (baik dari dropdown maupun input manual / custom)
        $ruanganId = $this->resolveRuanganId($request, $programKeahlianId);

        // 3. Persiapkan variabel harga & looping
        $hargaSatuan = $request->harga_satuan_perolehan !== null ? (float) $request->harga_satuan_perolehan : null;
        $jumlahInput = (int) $request->jumlah;
        $nomorRegisters = $request->input('nomor_registers', []);

        // 4. Simpan ke database
        $metodePencatatan = $request->input('metode_pencatatan', 'satuan');
        $isHabisPakai = ($request->jenis === 'Barang Habis Pakai');

        $jumlahKemasan = $request->jumlah_kemasan !== null ? (int) $request->jumlah_kemasan : null;
        $satuanKemasan = $request->satuan_kemasan;
        $isiPerKemasan = max(1, (int) ($request->isi_per_kemasan ?: 1));
        $hargaKemasan = $request->harga_kemasan !== null ? (float) $request->harga_kemasan : null;
        $nilaiPerolehanBhp = null;

        if ($isHabisPakai) {
            if ($jumlahKemasan !== null && $isiPerKemasan > 0) {
                $jumlahInput = $jumlahKemasan * $isiPerKemasan;
            }
            if ($hargaKemasan !== null && $isiPerKemasan > 0) {
                $hargaSatuan = $hargaKemasan / $isiPerKemasan;
                $nilaiPerolehanBhp = $hargaKemasan * ($jumlahKemasan ?: ($jumlahInput / $isiPerKemasan));
            } else {
                $nilaiPerolehanBhp = ($hargaSatuan !== null) ? ($hargaSatuan * $jumlahInput) : null;
                $hargaKemasan = ($hargaSatuan !== null) ? ($hargaSatuan * $isiPerKemasan) : null;
            }
        }

        $isKolektif = (!$isHabisPakai && $metodePencatatan === 'kolektif');
        $loopCount = ($isHabisPakai || $isKolektif) ? 1 : $jumlahInput;

        // Kode mengidentifikasikan 1 nama aset: cari dari data yang sudah ada jika belum diisi (hanya untuk Modal)
        $kodeBarang = null;
        if (!$isHabisPakai) {
            $kodeBarang = $request->kode_barang;
            if (!$kodeBarang && $request->nama_aset) {
                $existing = Aset::where('nama_aset', $request->nama_aset)
                    ->whereNotNull('kode_barang')
                    ->where('kode_barang', '!=', '')
                    ->first();
                if ($existing) {
                    $kodeBarang = $existing->kode_barang;
                } else {
                    $kodeBarang = Aset::generateVariedKodeBarang($request->kategori, $request->nama_aset);
                }
            }
        }

        // Tentukan nomor register awal untuk batch aset modal ini secara otomatis (mendukung register satuan maupun range)
        $startRegisterNum = 1;
        if (!$isHabisPakai && $kodeBarang) {
            $existingRegisters = Aset::where('kode_barang', $kodeBarang)
                ->whereNotNull('nomor_register')
                ->where('nomor_register', '!=', '')
                ->pluck('nomor_register');

            $maxReg = 0;
            foreach ($existingRegisters as $regStr) {
                if (preg_match('/(\d+)\s*$/', trim($regStr), $matches)) {
                    $maxReg = max($maxReg, (int)$matches[1]);
                } else if (is_numeric(trim($regStr))) {
                    $maxReg = max($maxReg, (int)trim($regStr));
                }
            }
            $startRegisterNum = $maxReg + 1;
        }

        if ($isKolektif) {
            // Mode Kolektif per Ruangan: 1 baris untuk seluruh jumlah barang di ruangan
            $endRegisterNum = $startRegisterNum + $jumlahInput - 1;
            $regDisplay = ($jumlahInput > 1)
                ? str_pad($startRegisterNum, 4, '0', STR_PAD_LEFT) . ' s/d ' . str_pad($endRegisterNum, 4, '0', STR_PAD_LEFT)
                : str_pad($startRegisterNum, 4, '0', STR_PAD_LEFT);

            $kodeAset = ($jumlahInput > 1)
                ? $kodeBarang . '.' . str_pad($startRegisterNum, 4, '0', STR_PAD_LEFT) . '-' . str_pad($endRegisterNum, 4, '0', STR_PAD_LEFT)
                : $kodeBarang . '.' . str_pad($startRegisterNum, 4, '0', STR_PAD_LEFT);

            $aset = Aset::create([
                'nama_aset'              => $request->nama_aset,
                'kode_barang'            => $kodeBarang,
                'nomor_register'         => $regDisplay,
                'kode_aset'              => $kodeAset,
                'qr_code'                => 'QR-' . $kodeAset,
                'spesifikasi'            => $request->spesifikasi,
                'merek_tipe'             => $request->merek_tipe,
                'merk'                   => $request->merek_tipe,
                'kategori'               => $request->kategori,
                'jenis_aset'             => $request->jenis ?? 'Modal',
                'satuan'                 => $request->satuan,
                'jumlah'                 => $jumlahInput,
                'harga_satuan_perolehan' => $hargaSatuan,
                'harga_perolehan'        => $hargaSatuan,
                'nilai_perolehan'        => ($hargaSatuan !== null) ? ($hargaSatuan * $jumlahInput) : null,
                'cara_perolehan'         => $request->cara_perolehan,
                'sumber_dana'            => $request->cara_perolehan,
                'tanggal_perolehan'      => $request->tanggal_perolehan,
                'tahun_pengadaan'        => $request->tahun_pengadaan ?: ($request->tanggal_perolehan ? substr($request->tanggal_perolehan, 0, 4) : date('Y')),
                'penanggung_jawab'       => $request->penanggung_jawab,
                'ruangan_id'             => $ruanganId,
                'ba'                     => $request->ba,
                'kondisi_barang'         => $request->kondisi_barang ?? 'Baik',
                'catatan_lapangan'       => $request->catatan_lapangan,
                'keterangan'             => $request->keterangan,
                'status'                 => $request->status ?? 'tersedia',
                'program_keahlian_id'    => $programKeahlianId,
                'dokumentasi'            => $dokumentasiPath,
                'tanggal_kadaluarsa'     => null,
                'batas_stok_minimum'     => 0,
            ]);
        } else {
            // Mode Satuan (Individual Register) atau Habis Pakai
            for ($i = 0; $i < $loopCount; $i++) {
                $reg = null;
                if (!$isHabisPakai) {
                    if (!empty($nomorRegisters[$i]) && trim($nomorRegisters[$i]) !== '') {
                        $reg = str_pad((int)trim($nomorRegisters[$i]), 4, '0', STR_PAD_LEFT);
                    } else {
                        $reg = str_pad($startRegisterNum + $i, 4, '0', STR_PAD_LEFT);
                    }
                }

                $aset = Aset::create([
                    'nama_aset'              => $request->nama_aset,
                    'kode_barang'            => $kodeBarang,
                    'nomor_register'         => $isHabisPakai ? null : $reg,
                    'spesifikasi'            => $isHabisPakai ? null : $request->spesifikasi,
                    'merek_tipe'             => $request->merek_tipe,
                    'merk'                   => $request->merek_tipe,
                    'kategori'               => $request->kategori,
                    'jenis_aset'             => $request->jenis ?? 'Modal',
                    'satuan'                 => $request->satuan,
                    'jumlah'                 => $isHabisPakai ? $jumlahInput : 1, // Habis pakai disatukan dalam satuan terkecil
                    'jumlah_kemasan'         => $isHabisPakai ? ($jumlahKemasan ?: $jumlahInput) : null,
                    'satuan_kemasan'         => $isHabisPakai ? ($satuanKemasan ?: $request->satuan) : null,
                    'isi_per_kemasan'        => $isHabisPakai ? $isiPerKemasan : 1,
                    'harga_kemasan'          => $isHabisPakai ? $hargaKemasan : null,
                    'harga_satuan_perolehan' => $hargaSatuan,
                    'harga_perolehan'        => $hargaSatuan,
                    'nilai_perolehan'        => $isHabisPakai ? $nilaiPerolehanBhp : $hargaSatuan,
                    'cara_perolehan'         => $request->cara_perolehan,
                    'sumber_dana'            => $request->cara_perolehan,
                    'tanggal_perolehan'      => $request->tanggal_perolehan,
                    'tahun_pengadaan'        => $request->tahun_pengadaan ?: ($request->tanggal_perolehan ? substr($request->tanggal_perolehan, 0, 4) : date('Y')),
                    'penanggung_jawab'       => $isHabisPakai ? null : $request->penanggung_jawab,
                    'ruangan_id'             => $ruanganId,
                    'ba'                     => $isHabisPakai ? null : $request->ba,
                    'kondisi_barang'         => $isHabisPakai ? 'Baik' : ($request->kondisi_barang ?? 'Baik'),
                    'catatan_lapangan'       => $isHabisPakai ? null : $request->catatan_lapangan,
                    'keterangan'             => $request->keterangan,
                    'status'                 => $request->status ?? 'tersedia',
                    'program_keahlian_id'    => $programKeahlianId,
                    'dokumentasi'            => $dokumentasiPath,
                    'tanggal_kadaluarsa'     => $isHabisPakai ? $request->tanggal_kadaluarsa : null,
                    'batas_stok_minimum'     => $isHabisPakai ? (int)$request->batas_stok_minimum : 0,
                ]);

                if ($isHabisPakai) {
                    \App\Models\PenerimaanBhp::create([
                        'aset_id'        => $aset->id,
                        'tanggal_masuk'  => $request->tanggal_perolehan ?: now()->toDateString(),
                        'no_dokumen'     => $request->ba,
                        'jumlah_kemasan' => $jumlahKemasan ?: $jumlahInput,
                        'satuan_kemasan' => $satuanKemasan ?: $request->satuan,
                        'isi_per_kemasan'=> $isiPerKemasan,
                        'jumlah'         => $jumlahInput,
                        'satuan'         => $request->satuan,
                        'harga_kemasan'  => $hargaKemasan,
                        'harga_satuan'   => $hargaSatuan,
                        'total_nilai'    => $nilaiPerolehanBhp,
                        'vendor'         => $request->cara_perolehan,
                        'sumber_dana'    => $request->cara_perolehan,
                        'keterangan'     => $request->keterangan ?: 'Penerimaan Awal saat pendaftaran barang',
                        'dicatat_oleh'   => auth()->id(),
                    ]);
                }
            }
        }

        $route = $aset->jenis_aset === 'Barang Habis Pakai' ? 'inventaris.habis-pakai' : 'inventaris.modal';
        return redirect()->route($route)->with('success', 'Data aset berhasil ditambahkan ke inventaris.');
    }

    /**
     * Tampilkan detail spesifik dari sebuah aset.
     */
    public function show($id)
    {
        $aset = Aset::with(['programKeahlian', 'ruangan'])->findOrFail($id);
        $isBHP = ($aset->jenis_aset === 'Barang Habis Pakai');

        $mutasiPersediaan = [];
        $riwayatPeminjaman = [];
        $riwayatPemeliharaan = [];

        if ($isBHP) {
            $penerimaan = \App\Models\PenerimaanBhp::where('aset_id', $aset->id)
                ->with('pencatat')
                ->get()
                ->map(fn($p) => [
                    'id'             => 'in_' . $p->id,
                    'tipe'           => 'masuk',
                    'tanggal'        => $p->tanggal_masuk ? $p->tanggal_masuk->format('Y-m-d') : substr((string)$p->created_at, 0, 10),
                    'no_dokumen'     => $p->no_dokumen ?: '-',
                    'jumlah_kemasan' => $p->jumlah_kemasan,
                    'satuan_kemasan' => $p->satuan_kemasan,
                    'isi_per_kemasan'=> (int)($p->isi_per_kemasan ?: 1),
                    'jumlah'         => (int)$p->jumlah,
                    'satuan'         => $p->satuan ?: $aset->satuan,
                    'harga_kemasan'  => (float)($p->harga_kemasan ?? 0),
                    'harga_satuan'   => (float)($p->harga_satuan ?? 0),
                    'total_nilai'    => (float)($p->total_nilai ?? 0),
                    'pihak'          => $p->vendor ?: ($p->sumber_dana ?: 'Penerimaan Stok'),
                    'keterangan'     => $p->keterangan ?: 'Penerimaan Stok Masuk',
                    'pencatat'       => $p->pencatat->name ?? '-',
                    'created_at'     => $p->created_at,
                ]);

            $pengeluaran = \App\Models\PengeluaranBhp::where('aset_id', $aset->id)
                ->with('pencatat')
                ->get()
                ->map(fn($k) => [
                    'id'             => 'out_' . $k->id,
                    'tipe'           => 'keluar',
                    'tanggal'        => $k->tanggal_keluar instanceof \Carbon\Carbon ? $k->tanggal_keluar->format('Y-m-d') : substr((string)$k->tanggal_keluar, 0, 10),
                    'no_dokumen'     => 'OUT-' . str_pad($k->no_urut, 4, '0', STR_PAD_LEFT),
                    'jumlah_kemasan' => null,
                    'satuan_kemasan' => null,
                    'isi_per_kemasan'=> 1,
                    'jumlah'         => (int)$k->jumlah,
                    'satuan'         => $k->satuan ?: $aset->satuan,
                    'harga_kemasan'  => null,
                    'harga_satuan'   => (float)($aset->harga_satuan_perolehan ?? 0),
                    'total_nilai'    => (float)(($aset->harga_satuan_perolehan ?? 0) * $k->jumlah),
                    'pihak'          => $k->penerima,
                    'keterangan'     => $k->keterangan ?: 'Distribusi ke guru/pegawai',
                    'pencatat'       => $k->pencatat->name ?? '-',
                    'created_at'     => $k->created_at,
                ]);

            // Gabungkan dan urutkan secara kronologis untuk menghitung saldo berjalan
            $allTransactions = $penerimaan->concat($pengeluaran)->sortBy(function ($item) {
                return $item['tanggal'] . '_' . ($item['tipe'] === 'masuk' ? '0' : '1') . '_' . $item['created_at'];
            })->values();

            $runningSaldo = 0;
            $mutasiPersediaan = $allTransactions->map(function ($item) use (&$runningSaldo) {
                if ($item['tipe'] === 'masuk') {
                    $runningSaldo += (int)$item['jumlah'];
                } else {
                    $runningSaldo = max(0, $runningSaldo - (int)$item['jumlah']);
                }
                $item['saldo'] = $runningSaldo;
                return $item;
            });
        } else {
            // Load Riwayat Peminjaman & Pemeliharaan untuk Barang Modal
            $riwayatPeminjaman = \App\Models\Peminjaman::where('aset_id', $aset->id)
                ->with('peminjam')
                ->latest()
                ->get()
                ->map(fn($p) => [
                    'id'              => $p->id,
                    'kode_peminjaman' => $p->kode_peminjaman,
                    'peminjam'        => $p->nama_peminjam ?: ($p->peminjam->name ?? 'Anonim'),
                    'jabatan'         => $p->kategori_peminjam ?: 'Peminjam',
                    'tanggal_pinjam'  => $p->tanggal_pinjam ? $p->tanggal_pinjam->format('d/m/Y') : '-',
                    'tanggal_kembali' => $p->tanggal_kembali_aktual ? $p->tanggal_kembali_aktual->format('d/m/Y') : ($p->tanggal_kembali_rencana ? $p->tanggal_kembali_rencana->format('d/m/Y') : '-'),
                    'kondisi_kembali' => $p->kondisi_kembali ?: ($p->kondisi_awal ?: 'Baik'),
                    'status'          => $p->status,
                ])
                ->values();

            $riwayatPemeliharaan = \App\Models\Pemeliharaan::where('aset_id', $aset->id)
                ->with('petugas')
                ->latest()
                ->get()
                ->map(fn($m) => [
                    'id'      => $m->id,
                    'jenis'   => $m->jenis_pemeliharaan ?: 'Pemeliharaan',
                    'tanggal' => $m->tanggal_mulai ? (is_string($m->tanggal_mulai) ? substr($m->tanggal_mulai, 0, 10) : $m->tanggal_mulai->format('d/m/Y')) : '-',
                    'teknisi' => $m->petugas->name ?? 'Teknisi Sekolah',
                    'biaya'   => (float)($m->biaya ?? 0),
                    'hasil'   => $m->hasil_pemeliharaan ?: ($m->kondisi_setelah ?: 'Selesai'),
                    'catatan' => $m->deskripsi_pekerjaan ?: '-',
                ])
                ->values();
        }

        return Inertia::render('Inventaris/Detail', [
            'id'                  => $aset->id,
            'mutasiPersediaan'    => $mutasiPersediaan,
            'riwayatPeminjaman'   => $riwayatPeminjaman,
            'riwayatPemeliharaan' => $riwayatPemeliharaan,
            'aset' => [
                'id'                     => $aset->id,
                'kode'                   => $isBHP ? null : $aset->kode_aset,
                'nama'                   => $aset->nama_aset,
                'kode_barang'            => $isBHP ? null : $aset->kode_barang,
                'nomor_register'         => $isBHP ? null : $aset->nomor_register,
                'kategori'               => $aset->kategori,
                'jenis'                  => $aset->jenis_aset ?? 'Modal',
                'jenis_aset'             => $aset->jenis_aset ?? 'Modal',
                'satuan'                 => $aset->satuan,
                'jumlah'                 => $aset->jumlah,
                'satuan_kemasan'         => $aset->satuan_kemasan,
                'isi_per_kemasan'        => (int)($aset->isi_per_kemasan ?? 1),
                'jumlah_kemasan'         => $aset->jumlah_kemasan,
                'harga_kemasan'          => $aset->harga_kemasan,
                'ruangan_id'             => $aset->ruangan_id,
                'ruangan'                => $aset->ruangan->nama_ruangan ?? 'Tidak ada',
                'kondisi'                => $aset->kondisi_barang ?? ucwords(str_replace('_', ' ', $aset->kondisi)),
                'kondisi_barang'         => $aset->kondisi_barang ?? ucwords(str_replace('_', ' ', $aset->kondisi)),
                'status'                 => ucwords(str_replace('_', ' ', $aset->status)),
                'tahun'                  => $aset->tahun_pengadaan,
                'tanggal_perolehan'      => $aset->tanggal_perolehan ? $aset->tanggal_perolehan->format('Y-m-d') : null,
                'harga'                  => $aset->harga_satuan_perolehan ?? $aset->harga_perolehan,
                'harga_satuan_perolehan' => $aset->harga_satuan_perolehan ?? $aset->harga_perolehan,
                'nilai_perolehan'        => $aset->nilai_perolehan,
                'cara_perolehan'         => $aset->cara_perolehan ?? $aset->sumber_dana,
                'sumber_dana'            => $aset->sumber_dana ?? $aset->cara_perolehan,
                'penanggung_jawab'       => $aset->penanggung_jawab,
                'ba'                     => $aset->ba,
                'catatan_lapangan'       => $aset->catatan_lapangan,
                'merek_tipe'             => $aset->merek_tipe ?? $aset->merk,
                'spesifikasi'            => $aset->spesifikasi,
                'keterangan'             => $aset->keterangan,
                'dokumentasi'            => $aset->dokumentasi,
                'dokumentasi_url'        => $aset->dokumentasi_url,
                'qr_code'                => $isBHP ? null : ($aset->qr_code ?? ('QR-' . ($aset->kode_aset ?: $aset->id))),
                'tanggal_kadaluarsa'     => $aset->tanggal_kadaluarsa ? \Carbon\Carbon::parse($aset->tanggal_kadaluarsa)->format('d/m/Y') : null,
                'batas_stok_minimum'     => (int)($aset->batas_stok_minimum ?? 0),
                'program_keahlian'       => $aset->programKeahlian->nama_program_keahlian ?? '-',
            ],
        ]);
    }

    /**
     * Tampilkan halaman edit aset.
     */
    public function edit($id)
    {
        $aset = Aset::with(['programKeahlian', 'ruangan'])->findOrFail($id);
        $this->checkManagePermission($aset->jenis_aset);
        $isBHP = ($aset->jenis_aset === 'Barang Habis Pakai');

        $ruangans = Ruangan::select('id', 'nama_ruangan')->orderBy('nama_ruangan')->get();
        $programKeahlians = \App\Models\ProgramKeahlian::select('id', 'nama_program_keahlian', 'kode_program_keahlian')
            ->orderBy('nama_program_keahlian')
            ->get();

        return Inertia::render('Inventaris/Edit', [
            'id'           => $aset->id,
            'aset'         => [
                'id'                     => $aset->id,
                'kode'                   => $isBHP ? null : $aset->kode_aset,
                'nama_aset'              => $aset->nama_aset,
                'kode_barang'            => $isBHP ? null : $aset->kode_barang,
                'nomor_register'         => $isBHP ? null : $aset->nomor_register,
                'kategori'               => $aset->kategori,
                'jenis'                  => $aset->jenis_aset ?? 'Modal',
                'jenis_aset'             => $aset->jenis_aset ?? 'Modal',
                'satuan'                 => $aset->satuan,
                'jumlah'                 => $aset->jumlah,
                'satuan_kemasan'         => $aset->satuan_kemasan,
                'isi_per_kemasan'        => (int)($aset->isi_per_kemasan ?? 1),
                'jumlah_kemasan'         => $aset->jumlah_kemasan,
                'harga_kemasan'          => $aset->harga_kemasan,
                'ruangan_id'             => $aset->ruangan_id,
                'ruangan'                => $aset->ruangan->nama_ruangan ?? '',
                'kondisi_barang'         => $aset->kondisi_barang ?? ucwords(str_replace('_', ' ', $aset->kondisi)),
                'tanggal_perolehan'      => $aset->tanggal_perolehan ? $aset->tanggal_perolehan->format('Y-m-d') : null,
                'tahun_pengadaan'        => $aset->tahun_pengadaan,
                'harga_satuan_perolehan' => $aset->harga_satuan_perolehan ?? $aset->harga_perolehan,
                'nilai_perolehan'        => $aset->nilai_perolehan,
                'cara_perolehan'         => $aset->cara_perolehan ?? $aset->sumber_dana,
                'penanggung_jawab'       => $aset->penanggung_jawab,
                'ba'                     => $aset->ba,
                'catatan_lapangan'       => $aset->catatan_lapangan,
                'merek_tipe'             => $aset->merek_tipe ?? $aset->merk,
                'spesifikasi'            => $aset->spesifikasi,
                'keterangan'             => $aset->keterangan,
                'dokumentasi'            => $aset->dokumentasi,
                'dokumentasi_url'        => $aset->dokumentasi_url,
                'tanggal_kadaluarsa'     => $aset->tanggal_kadaluarsa ? \Carbon\Carbon::parse($aset->tanggal_kadaluarsa)->format('Y-m-d') : null,
                'batas_stok_minimum'     => (int)($aset->batas_stok_minimum ?? 0),
            ],
            'ruangansProp'         => $ruangans,
            'gurusProp'            => \App\Models\Guru::select('id', 'nama')->orderBy('nama')->get(),
            'programKeahliansProp' => $programKeahlians,
        ]);
    }

    /**
     * Update data aset di database.
     */
    public function update(UpdateAsetRequest $request, $id)
    {
        $aset = Aset::findOrFail($id);
        $this->checkManagePermission($aset->jenis_aset);

        $dokumentasiPath = $aset->dokumentasi;
        if ($request->hasFile('dokumentasi')) {
            // Hapus file lama jika ada
            if ($aset->dokumentasi && Storage::disk('public')->exists($aset->dokumentasi)) {
                Storage::disk('public')->delete($aset->dokumentasi);
            }
            $dokumentasiPath = $request->file('dokumentasi')->store('dokumentasi_aset', 'public');
        }

        $hargaSatuan = $request->harga_satuan_perolehan !== null ? (float) $request->harga_satuan_perolehan : null;
        $jumlah = (int) $request->jumlah;
        $nilaiPerolehan = ($hargaSatuan !== null) ? ($hargaSatuan * $jumlah) : null;

        $newJenis = $request->jenis ?? $aset->jenis_aset;
        if (auth()->user()->role === 'operator' && !auth()->user()->canAccessMenu('inventaris_modal_kelola')) {
            $newJenis = $aset->jenis_aset;
        }

        $isHabisPakai = ($newJenis === 'Barang Habis Pakai' || $aset->jenis_aset === 'Barang Habis Pakai');

        if ($isHabisPakai) {
            // Untuk Barang Habis Pakai:
            // Kuantitas stok (jumlah & jumlah_kemasan), harga perolehan, dan pemasok
            // tidak boleh diubah manual di fitur Edit karena dikelola oleh transaksi penerimaan (restock) & pengeluaran BHP.
            $jumlah = (int)$aset->jumlah;
            $jumlahKemasan = $aset->jumlah_kemasan;
            $satuanKemasan = $request->satuan_kemasan ?: $aset->satuan_kemasan;
            $isiPerKemasan = max(1, (int) ($request->isi_per_kemasan ?: ($aset->isi_per_kemasan ?: 1)));
            $hargaKemasan = $aset->harga_kemasan;
            $hargaSatuan = $aset->harga_satuan_perolehan;
            $nilaiPerolehan = $aset->nilai_perolehan;
            $caraPerolehan = $request->cara_perolehan ?: $aset->cara_perolehan;
            $tanggalPerolehan = $request->tanggal_perolehan ?: $aset->tanggal_perolehan;
            $tahunPengadaan = $request->tanggal_perolehan ? substr($request->tanggal_perolehan, 0, 4) : $aset->tahun_pengadaan;
        } else {
            $hargaSatuan = $request->harga_satuan_perolehan !== null ? (float) $request->harga_satuan_perolehan : null;
            $jumlah = (int) $request->jumlah;
            $nilaiPerolehan = ($hargaSatuan !== null) ? ($hargaSatuan * $jumlah) : null;
            $hargaKemasan = null;
            $jumlahKemasan = null;
            $satuanKemasan = null;
            $isiPerKemasan = 1;
            $caraPerolehan = $request->cara_perolehan;
            $tanggalPerolehan = $request->tanggal_perolehan;
            $tahunPengadaan = $request->tahun_pengadaan ?: ($request->tanggal_perolehan ? substr($request->tanggal_perolehan, 0, 4) : $aset->tahun_pengadaan);
        }

        $aset->update([
            'nama_aset'              => $request->nama_aset,
            'kode_barang'            => $isHabisPakai ? null : $request->kode_barang,
            'nomor_register'         => $isHabisPakai ? null : $request->nomor_register,
            'kode_aset'              => $isHabisPakai ? null : $aset->kode_aset,
            'qr_code'                => $isHabisPakai ? null : $aset->qr_code,
            'nomor_register'         => $isHabisPakai ? null : $request->nomor_register,
            'spesifikasi'            => $isHabisPakai ? null : $request->spesifikasi,
            'merek_tipe'             => $request->merek_tipe,
            'merk'                   => $request->merek_tipe,
            'kategori'               => $request->kategori,
            'jenis_aset'             => $newJenis,
            'satuan'                 => $request->satuan,
            'jumlah'                 => $jumlah,
            'jumlah_kemasan'         => $isHabisPakai ? ($jumlahKemasan ?: $jumlah) : null,
            'satuan_kemasan'         => $isHabisPakai ? ($satuanKemasan ?: $request->satuan) : null,
            'isi_per_kemasan'        => $isHabisPakai ? $isiPerKemasan : 1,
            'harga_kemasan'          => $isHabisPakai ? $hargaKemasan : null,
            'harga_satuan_perolehan' => $hargaSatuan,
            'harga_perolehan'        => $hargaSatuan,
            'nilai_perolehan'        => $nilaiPerolehan,
            'cara_perolehan'         => $caraPerolehan,
            'sumber_dana'            => $caraPerolehan,
            'tanggal_perolehan'      => $tanggalPerolehan,
            'tahun_pengadaan'        => $tahunPengadaan,
            'penanggung_jawab'       => $isHabisPakai ? null : $request->penanggung_jawab,
            'ruangan_id'             => $this->resolveRuanganId($request, (auth()->user()->role === 'kaprog' && auth()->user()->program_keahlian_id) ? auth()->user()->program_keahlian_id : ($request->filled('program_keahlian_id') ? (int)$request->program_keahlian_id : null)),
            'program_keahlian_id'    => (auth()->user()->role === 'kaprog' && auth()->user()->program_keahlian_id) ? auth()->user()->program_keahlian_id : ($request->filled('program_keahlian_id') ? (int)$request->program_keahlian_id : null),
            'ba'                     => $isHabisPakai ? null : $request->ba,
            'kondisi_barang'         => $isHabisPakai ? 'Baik' : $request->kondisi_barang,
            'catatan_lapangan'       => $isHabisPakai ? null : $request->catatan_lapangan,
            'keterangan'             => $request->keterangan,
            'dokumentasi'            => $dokumentasiPath,
            'tanggal_kadaluarsa'     => $isHabisPakai ? $request->tanggal_kadaluarsa : null,
            'batas_stok_minimum'     => $isHabisPakai ? (int)$request->batas_stok_minimum : 0,
        ]);

        if ($isHabisPakai && $request->filled('tanggal_perolehan')) {
            // Sinkronkan ke histori penerimaan awal aset BHP ini
            $firstPenerimaan = \App\Models\PenerimaanBhp::where('aset_id', $aset->id)->orderBy('id', 'asc')->first();
            if ($firstPenerimaan) {
                $firstPenerimaan->update([
                    'tanggal_masuk' => $request->tanggal_perolehan,
                ]);
            }
        }

        return redirect()->route('inventaris.detail', $id)->with('success', 'Data aset berhasil diperbarui.');
    }

    /**
     * Tambah stok persediaan Barang Habis Pakai (Restock Masuk) dengan pencatatan riwayat transaksi.
     */
    public function tambahStokBhp(Request $request, $id)
    {
        $aset = Aset::findOrFail($id);
        if ($aset->jenis_aset !== 'Barang Habis Pakai') {
            return back()->with('error', 'Penambahan stok hanya berlaku untuk Barang Habis Pakai.');
        }

        $this->checkManagePermission('Barang Habis Pakai');

        $request->validate([
            'tanggal_masuk'  => 'required|date',
            'jumlah_kemasan' => 'required|numeric|min:0.01',
            'satuan_kemasan' => 'nullable|string|max:50',
            'isi_per_kemasan'=> 'nullable|integer|min:1',
            'harga_kemasan'  => 'nullable|numeric|min:0',
            'harga_satuan'   => 'nullable|numeric|min:0',
            'vendor'         => 'nullable|string|max:255',
            'sumber_dana'    => 'nullable|string|max:100',
            'no_dokumen'     => 'nullable|string|max:100',
            'keterangan'     => 'nullable|string|max:500',
        ], [
            'tanggal_masuk.required'  => 'Tanggal masuk wajib diisi.',
            'jumlah_kemasan.required' => 'Jumlah kemasan / stok masuk wajib diisi.',
            'jumlah_kemasan.min'      => 'Jumlah kemasan harus lebih dari 0.',
        ]);

        $isiPerKemasan = (int)($request->isi_per_kemasan ?: ($aset->isi_per_kemasan ?: 1));
        if ($isiPerKemasan < 1) $isiPerKemasan = 1;

        $satuanKemasan = trim((string)($request->satuan_kemasan ?: ($aset->satuan_kemasan ?: $aset->satuan)));
        $jumlahKemasan = (float)$request->jumlah_kemasan;
        $jumlahSatuanMasuk = (int)round($jumlahKemasan * $isiPerKemasan);

        $hargaKemasan = $request->harga_kemasan !== null && $request->harga_kemasan !== '' ? (float)$request->harga_kemasan : null;
        $hargaSatuan = $request->harga_satuan !== null && $request->harga_satuan !== '' ? (float)$request->harga_satuan : null;

        if ($hargaKemasan && !$hargaSatuan && $isiPerKemasan > 0) {
            $hargaSatuan = $hargaKemasan / $isiPerKemasan;
        } elseif ($hargaSatuan && !$hargaKemasan) {
            $hargaKemasan = $hargaSatuan * $isiPerKemasan;
        }

        $totalNilaiMasuk = 0;
        if ($hargaKemasan) {
            $totalNilaiMasuk = $hargaKemasan * $jumlahKemasan;
        } elseif ($hargaSatuan) {
            $totalNilaiMasuk = $hargaSatuan * $jumlahSatuanMasuk;
        }

        DB::transaction(function () use ($aset, $request, $jumlahKemasan, $satuanKemasan, $isiPerKemasan, $jumlahSatuanMasuk, $hargaKemasan, $hargaSatuan, $totalNilaiMasuk) {
            \App\Models\PenerimaanBhp::create([
                'aset_id'        => $aset->id,
                'tanggal_masuk'  => $request->tanggal_masuk,
                'no_dokumen'     => $request->no_dokumen,
                'jumlah_kemasan' => $jumlahKemasan,
                'satuan_kemasan' => $satuanKemasan,
                'isi_per_kemasan'=> $isiPerKemasan,
                'jumlah'         => $jumlahSatuanMasuk,
                'satuan'         => $aset->satuan,
                'harga_kemasan'  => $hargaKemasan,
                'harga_satuan'   => $hargaSatuan,
                'total_nilai'    => $totalNilaiMasuk,
                'vendor'         => $request->vendor,
                'sumber_dana'    => $request->sumber_dana,
                'keterangan'     => $request->keterangan ?: 'Restock persediaan stok masuk',
                'dicatat_oleh'   => auth()->id(),
            ]);

            // Update master Aset
            $newJumlah = (int)$aset->jumlah + $jumlahSatuanMasuk;
            $newJumlahKemasan = (float)($aset->jumlah_kemasan ?? 0) + $jumlahKemasan;
            $newNilaiPerolehan = (float)($aset->nilai_perolehan ?? 0) + $totalNilaiMasuk;

            $updateData = [
                'jumlah'         => $newJumlah,
                'jumlah_kemasan' => $newJumlahKemasan,
                'satuan_kemasan' => $satuanKemasan,
                'isi_per_kemasan'=> $isiPerKemasan,
                'nilai_perolehan'=> $newNilaiPerolehan,
            ];

            if ($hargaKemasan) {
                $updateData['harga_kemasan'] = $hargaKemasan;
            }
            if ($hargaSatuan) {
                $updateData['harga_satuan_perolehan'] = $hargaSatuan;
            }

            $aset->update($updateData);
        });

        $infoKonversi = ($satuanKemasan !== $aset->satuan && $isiPerKemasan > 1) 
            ? " ({$jumlahKemasan} {$satuanKemasan} × {$isiPerKemasan} = +{$jumlahSatuanMasuk} {$aset->satuan})" 
            : " (+{$jumlahSatuanMasuk} {$aset->satuan})";

        return back()->with('success', "Stok {$aset->nama_aset} berhasil ditambahkan{$infoKonversi}. Total stok saat ini: " . ($aset->jumlah + $jumlahSatuanMasuk) . " {$aset->satuan}.");
    }

    /**
     * Tambah unit fisik baru untuk aset modal yang sudah ada (dengan auto-increment nomor register).
     */
    public function tambahUnitModal(Request $request, $id)
    {
        $aset = Aset::findOrFail($id);
        if ($aset->jenis_aset === 'Barang Habis Pakai') {
            return back()->with('error', 'Fitur tambah unit baru hanya berlaku untuk Aset Modal.');
        }

        $this->checkManagePermission('Modal');

        $request->validate([
            'jumlah'                 => 'required|integer|min:1|max:500',
            'ruangan_id'             => 'nullable',
            'nama_ruangan_manual'    => 'nullable|string|max:100',
            'tanggal_perolehan'      => 'nullable|date',
            'harga_satuan_perolehan' => 'nullable|numeric|min:0',
            'cara_perolehan'         => 'nullable|string|max:100',
            'kondisi_barang'         => 'nullable|in:Baik,Rusak Ringan,Rusak Berat',
            'keterangan'             => 'nullable|string|max:255',
            'spesifikasi'            => 'nullable|string|max:500',
            'merek_tipe'             => 'nullable|string|max:255',
        ], [
            'jumlah.required' => 'Jumlah unit baru wajib diisi.',
            'jumlah.min'      => 'Minimal penambahan adalah 1 unit.',
        ]);

        $jumlahInput = (int) $request->jumlah;
        $kodeBarang = $aset->kode_barang;

        if (!$kodeBarang) {
            $existing = Aset::where('nama_aset', $aset->nama_aset)
                ->whereNotNull('kode_barang')
                ->where('kode_barang', '!=', '')
                ->first();
            $kodeBarang = $existing ? $existing->kode_barang : Aset::generateVariedKodeBarang($aset->kategori, $aset->nama_aset);
        }

        // Tentukan nomor register berikutnya untuk kode_barang ini
        $existingRegisters = Aset::where('kode_barang', $kodeBarang)
            ->whereNotNull('nomor_register')
            ->where('nomor_register', '!=', '')
            ->pluck('nomor_register');

        $maxReg = 0;
        foreach ($existingRegisters as $regStr) {
            if (preg_match('/(\d+)\s*$/', trim($regStr), $matches)) {
                $maxReg = max($maxReg, (int)$matches[1]);
            } else if (is_numeric(trim($regStr))) {
                $maxReg = max($maxReg, (int)trim($regStr));
            }
        }
        $startRegisterNum = $maxReg + 1;

        $user = auth()->user();
        $programKeahlianId = ($user && $user->role === 'kaprog' && $user->program_keahlian_id)
            ? $user->program_keahlian_id
            : $aset->program_keahlian_id;

        $ruanganId = $this->resolveRuanganId($request, $programKeahlianId) ?: $aset->ruangan_id;
        $hargaSatuan = $request->filled('harga_satuan_perolehan')
            ? (float) $request->harga_satuan_perolehan
            : ($aset->harga_satuan_perolehan ?? $aset->harga_perolehan ?? 0);
        $tanggalPerolehan = $request->tanggal_perolehan ?: now()->toDateString();
        $tahunPengadaan = substr($tanggalPerolehan, 0, 4);
        $caraPerolehan = $request->cara_perolehan ?: ($aset->cara_perolehan ?: 'BOS Reguler');
        $kondisiBarang = $request->kondisi_barang ?: 'Baik';
        $keterangan = $request->keterangan ?: 'Penambahan unit baru';
        $spesifikasi = $request->filled('spesifikasi') ? $request->spesifikasi : $aset->spesifikasi;
        $merekTipe = $request->filled('merek_tipe') ? $request->merek_tipe : ($aset->merek_tipe ?? $aset->merk);

        DB::transaction(function () use (
            $aset, $kodeBarang, $startRegisterNum, $jumlahInput,
            $ruanganId, $hargaSatuan, $tanggalPerolehan, $tahunPengadaan,
            $caraPerolehan, $kondisiBarang, $keterangan, $spesifikasi, $merekTipe, $programKeahlianId
        ) {
            for ($i = 0; $i < $jumlahInput; $i++) {
                $regNum = $startRegisterNum + $i;
                $regStr = str_pad($regNum, 4, '0', STR_PAD_LEFT);
                $kodeAset = $kodeBarang . '.' . $regStr;
                $qrCode = 'QR-' . $kodeAset;

                Aset::create([
                    'nama_aset'              => $aset->nama_aset,
                    'kode_barang'            => $kodeBarang,
                    'nomor_register'         => $regStr,
                    'kode_aset'              => $kodeAset,
                    'qr_code'                => $qrCode,
                    'spesifikasi'            => $spesifikasi,
                    'merek_tipe'             => $merekTipe,
                    'merk'                   => $merekTipe,
                    'kategori'               => $aset->kategori,
                    'jenis_aset'             => 'Modal',
                    'satuan'                 => $aset->satuan ?: 'Unit',
                    'jumlah'                 => 1,
                    'harga_satuan_perolehan' => $hargaSatuan,
                    'harga_perolehan'        => $hargaSatuan,
                    'nilai_perolehan'        => $hargaSatuan,
                    'cara_perolehan'         => $caraPerolehan,
                    'sumber_dana'            => $caraPerolehan,
                    'tanggal_perolehan'      => $tanggalPerolehan,
                    'tahun_pengadaan'        => $tahunPengadaan,
                    'penanggung_jawab'       => $aset->penanggung_jawab,
                    'ruangan_id'             => $ruanganId,
                    'kondisi_barang'         => $kondisiBarang,
                    'keterangan'             => $keterangan,
                    'status'                 => 'tersedia',
                    'program_keahlian_id'    => $programKeahlianId,
                    'dokumentasi'            => $aset->dokumentasi,
                ]);
            }
        });

        $endRegisterNum = $startRegisterNum + $jumlahInput - 1;
        $regRange = ($jumlahInput > 1)
            ? str_pad($startRegisterNum, 4, '0', STR_PAD_LEFT) . ' s/d ' . str_pad($endRegisterNum, 4, '0', STR_PAD_LEFT)
            : str_pad($startRegisterNum, 4, '0', STR_PAD_LEFT);

        return back()->with('success', "Berhasil menambahkan {$jumlahInput} unit baru untuk \"{$aset->nama_aset}\" (No. Register: {$regRange}).");
    }

    /**
     * Hapus aset.
     */
    public function destroy($id)
    {
        $aset = Aset::findOrFail($id);
        $this->checkManagePermission($aset->jenis_aset);

        if ($aset->status === 'dipinjam') {
            return back()->with('error', 'Aset tidak dapat dihapus karena sedang dalam status dipinjam.');
        }

        // Hapus file dokumentasi fisik jika ada
        if ($aset->dokumentasi && Storage::disk('public')->exists($aset->dokumentasi)) {
            Storage::disk('public')->delete($aset->dokumentasi);
        }

        $jenis = $aset->jenis_aset;
        
        // Jika aset BHP dihapus (karena kesalahan input), hapus juga seluruh riwayat transaksi penerimaan dan pengeluaran terkait
        if ($jenis === 'Barang Habis Pakai' || $aset->jenis_aset === 'Barang Habis Pakai') {
            \App\Models\PenerimaanBhp::where('aset_id', $aset->id)->delete();
            \App\Models\PengeluaranBhp::where('aset_id', $aset->id)->delete();
        }

        $aset->delete();

        $route = $jenis === 'Barang Habis Pakai' ? 'inventaris.habis-pakai' : 'inventaris.modal';
        return redirect()->route($route)->with('success', 'Aset berhasil dihapus dari inventaris.');
    }

    // ==========================================
    // FITUR IMPORT EXCEL ASINKRON
    // ==========================================

    /**
     * Tampilkan halaman antarmuka Import Excel.
     */
    public function import(Request $request)
    {
        $user = auth()->user();
        $defaultJenis = 'modal';
        if ($user && $user->role === 'operator' && !$user->canAccessMenu('inventaris_modal') && $user->canAccessMenu('inventaris_habis_pakai')) {
            $defaultJenis = 'habis-pakai';
        }

        $jenis = $request->query('jenis', $defaultJenis);
        if (!in_array($jenis, ['modal', 'habis-pakai'])) {
            $jenis = 'modal';
        }
        $this->checkManagePermission($jenis);

        $recentLogs = AsetImportLog::with('user')
            ->latest()
            ->take(10)
            ->get();

        $ruangans = Ruangan::select('id', 'nama_ruangan')
            ->orderBy('nama_ruangan')
            ->get();

        return Inertia::render('Inventaris/Import', [
            'recentLogs' => $recentLogs,
            'ruangans'   => $ruangans,
            'jenis'      => $jenis,
        ]);
    }

    /**
     * Inspeksi struktur file Excel (headers, preview 5 baris, deteksi otomatis header row).
     */
    public function importInspect(Request $request)
    {
        $rawJenis = $request->input('jenis_aset') ?? $request->input('jenis') ?? $request->query('jenis') ?? 'modal';
        $this->checkManagePermission($rawJenis);

        $request->validate([
            'file' => [
                'required',
                'file',
                'mimes:xlsx,xls,csv',
                'max:51200', // 50 MB
            ],
        ], [
            'file.required' => 'File Excel wajib dipilih.',
            'file.mimes'    => 'Format file harus berupa Excel (.xlsx, .xls) atau CSV (.csv).',
            'file.max'      => 'Ukuran file Excel tidak boleh melebihi 50 MB.',
        ]);

        $file = $request->file('file');
        $originalName = $file->getClientOriginalName();
        $tempPath = $file->store('temp_imports', 'local');
        $fullPath = Storage::disk('local')->path($tempPath);

        try {
            $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($fullPath);
            $worksheet = $spreadsheet->getActiveSheet();
            $highestRow = (int) $worksheet->getHighestRow();
            $highestColumn = $worksheet->getHighestColumn();
            $highestColIndex = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($highestColumn);

            // Scan baris 1-10 untuk mencari baris header terbaik (paling banyak sel teks terisi)
            $maxHeaderCells = 0;
            $bestHeaderRow = 1;
            $allRowHeaders = [];

            for ($row = 1; $row <= min(10, $highestRow); $row++) {
                $rowHeaders = [];
                $nonEmptyCount = 0;
                for ($col = 1; $col <= $highestColIndex; $col++) {
                    $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($col);
                    $cell = $worksheet->getCell($colLetter . $row);
                    try {
                        $val = trim((string) $cell->getValue());
                    } catch (\Throwable $e) {
                        $val = '';
                    }

                    if ($val !== '') {
                        $nonEmptyCount++;
                        $rowHeaders[] = $val;
                    } else {
                        $rowHeaders[] = "Kolom " . $colLetter;
                    }
                }
                $allRowHeaders[$row] = $rowHeaders;
                if ($nonEmptyCount > $maxHeaderCells) {
                    $maxHeaderCells = $nonEmptyCount;
                    $bestHeaderRow = $row;
                }
            }

            $headers = $allRowHeaders[$bestHeaderRow] ?? [];

            // Ambil sampel data (hingga 5 baris di bawah header yang terdeteksi)
            $sampleRows = [];
            $startDataRow = $bestHeaderRow + 1;
            $endSampleRow = min($highestRow, $startDataRow + 4);

            for ($row = $startDataRow; $row <= $endSampleRow; $row++) {
                $rowData = [];
                $hasData = false;
                for ($col = 1; $col <= count($headers); $col++) {
                    $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($col);
                    $headerKey = $headers[$col - 1] ?? ("Kolom " . $colLetter);
                    $cell = $worksheet->getCell($colLetter . $row);
                    try {
                        $val = (string) $cell->getFormattedValue();
                    } catch (\Throwable $e) {
                        $val = (string) $cell->getValue();
                    }

                    if (trim($val) !== '') {
                        $hasData = true;
                    }
                    $rowData[$headerKey] = $val;
                }
                if ($hasData) {
                    $sampleRows[] = $rowData;
                }
            }

            $estimatedTotalRows = max(0, $highestRow - $bestHeaderRow);

            return response()->json([
                'success'             => true,
                'temp_file_path'      => $tempPath,
                'original_name'       => $originalName,
                'headers'             => array_values($headers),
                'all_row_headers'     => $allRowHeaders,
                'detected_header_row' => $bestHeaderRow,
                'sample_rows'         => $sampleRows,
                'total_rows_estimate' => $estimatedTotalRows,
            ]);
        } catch (\Throwable $e) {
            if (Storage::disk('local')->exists($tempPath)) {
                Storage::disk('local')->delete($tempPath);
            }
            return response()->json([
                'success' => false,
                'message' => 'Gagal membaca isi file Excel: ' . $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Eksekusi import data aset dengan pemetaan kolom dan dispatch queue job.
     */
    public function importStore(Request $request)
    {
        $rawJenis = $request->input('jenis_aset') ?? $request->input('jenis') ?? $request->query('jenis');
        if (!$rawJenis && $request->has('default_values')) {
            $dv = json_decode((string)$request->input('default_values'), true);
            if (is_array($dv)) {
                $rawJenis = $dv['jenis_aset'] ?? $dv['jenis'] ?? null;
            }
        }
        $this->checkManagePermission($rawJenis ?? 'modal');

        $tempFilePath = $request->input('temp_file_path');
        $storedPath = null;
        $originalName = 'import_kib_' . date('Ymd_His') . '.xlsx';

        if ($tempFilePath && Storage::disk('local')->exists($tempFilePath)) {
            $originalName = $request->input('original_name', basename($tempFilePath));
            $storedPath = $tempFilePath;
        } elseif ($request->hasFile('file')) {
            $request->validate([
                'file' => [
                    'required',
                    'file',
                    'mimes:xlsx,xls,csv',
                    'max:51200', // Maksimal 50 MB
                ],
            ], [
                'file.required' => 'File Excel wajib dipilih.',
                'file.mimes'    => 'Format file harus berupa Excel (.xlsx, .xls) atau CSV (.csv).',
                'file.max'      => 'Ukuran file Excel tidak boleh melebihi 50 MB.',
            ]);

            $file = $request->file('file');
            $originalName = $file->getClientOriginalName();
            $storedPath = $file->store('imports', 'local');
        } else {
            return response()->json([
                'success' => false,
                'message' => 'File Excel tidak ditemukan atau sesi upload telah berakhir. Silakan pilih kembali file Anda.',
            ], 422);
        }

        $columnMapping = $request->input('column_mapping', []);
        if (is_string($columnMapping)) {
            $columnMapping = json_decode($columnMapping, true) ?: [];
        }

        $defaultValues = $request->input('default_values', []);
        if (is_string($defaultValues)) {
            $defaultValues = json_decode($defaultValues, true) ?: [];
        }

        $headerRowIndex = (int) $request->input('header_row_index', 1);
        if ($headerRowIndex < 1) {
            $headerRowIndex = 1;
        }

        $user = auth()->user();
        $importLog = AsetImportLog::create([
            'user_id'     => $user ? $user->id : null,
            'file_name'   => $originalName,
            'status'      => 'pending',
            'total_rows'  => 0,
            'success_rows'=> 0,
            'failed_rows' => 0,
        ]);

        // Dispatch background queue job dengan konfigurasi mapping
        ProcessAsetImportJob::dispatch(
            $importLog->id,
            $storedPath,
            $user ? $user->id : null,
            $user && $user->program_keahlian_id ? $user->program_keahlian_id : null,
            $columnMapping,
            $defaultValues,
            $headerRowIndex
        );

        return response()->json([
            'success'     => true,
            'message'     => 'File berhasil diterima dan sedang diproses dalam antrean dengan pemetaan kolom.',
            'importLogId' => $importLog->id,
        ]);
    }

    /**
     * Cek status progress import secara real-time (polling).
     */
    public function importStatus($id)
    {
        $log = AsetImportLog::findOrFail($id);

        return response()->json([
            'id'              => $log->id,
            'status'          => $log->status,
            'total_rows'      => $log->total_rows,
            'success_rows'    => $log->success_rows,
            'failed_rows'     => $log->failed_rows,
            'errors'          => $log->errors_json ?? [],
            'has_failed_file' => !empty($log->failed_file_path),
            'updated_at'      => $log->updated_at->toDateTimeString(),
        ]);
    }

    /**
     * Download template Excel resmi KIB MALEO.
     */
    public function downloadTemplate(Request $request)
    {
        $type = $request->query('type', 'modal');
        $filename = $type === 'habis-pakai' ? 'template-inventaris-barang-habis-pakai.xlsx' : 'template-inventaris-aset-modal.xlsx';
        return Excel::download(new AsetTemplateExport($type), $filename);
    }

    /**
     * Download log data baris yang gagal diimport.
     */
    public function downloadFailedLog($id)
    {
        $log = AsetImportLog::findOrFail($id);

        if ($log->failed_file_path && Storage::disk('public')->exists($log->failed_file_path)) {
            return Storage::disk('public')->download($log->failed_file_path, "log-gagal-import-{$id}.xlsx");
        }

        if (!empty($log->errors_json) && is_array($log->errors_json)) {
            return Excel::download(new AsetFailedImportExport($log->errors_json), "log-gagal-import-{$id}.xlsx");
        }

        return back()->with('error', 'Tidak ada data kegagalan yang dapat diunduh.');
    }

    /**
     * Cari ID ruangan berdasarkan input (ID dropdown atau nama manual), 
     * atau buat ruangan baru jika diisi manual / custom.
     */
    protected function resolveRuanganId(Request $request, ?int $programKeahlianId = null): ?int
    {
        $manualRuanganName = trim($request->input('nama_ruangan_manual') ?? '');

        // Jika tidak ada nama_ruangan_manual tapi ruangan_id terisi string nama (misal dari opsi custom)
        if (empty($manualRuanganName) && !empty($request->ruangan_id)) {
            if (is_numeric($request->ruangan_id)) {
                return (int) $request->ruangan_id;
            }
            $manualRuanganName = trim((string) $request->ruangan_id);
        }

        if (!empty($manualRuanganName)) {
            // Cari ruangan yang sudah ada dengan nama yang sama (case-insensitive)
            $existing = Ruangan::whereRaw('LOWER(nama_ruangan) = ?', [strtolower($manualRuanganName)])->first();
            if ($existing) {
                return $existing->id;
            }

            // Buat ruangan baru secara otomatis
            $cleanName = preg_replace('/[^a-zA-Z0-9]/', '', $manualRuanganName);
            $prefixRng = strtoupper(substr($cleanName, 0, 4) ?: 'RNG');
            $kodeRuangan = 'RNG-' . $prefixRng . '-' . rand(100, 999);
            while (Ruangan::where('kode_ruangan', $kodeRuangan)->exists()) {
                $kodeRuangan = 'RNG-' . $prefixRng . '-' . rand(100, 999);
            }

            $newRuangan = Ruangan::create([
                'nama_ruangan'        => $manualRuanganName,
                'kode_ruangan'        => $kodeRuangan,
                'program_keahlian_id' => $programKeahlianId,
                'status'              => 'tersedia',
                'bisa_dipinjam'       => false,
                'jenis_ruangan'       => 'penempatan',
            ]);

            return $newRuangan->id;
        }

        return !empty($request->ruangan_id) && is_numeric($request->ruangan_id) ? (int)$request->ruangan_id : null;
    }
}

