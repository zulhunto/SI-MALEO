<?php

namespace App\Http\Controllers;

use App\Models\LaporanKerusakan;
use App\Models\Aset;
use App\Models\Ruangan;
use App\Models\User;
use App\Services\NotifikasiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;

class LaporanKerusakanController extends Controller
{
    private function parseFotoUrls(?string $fotoKerusakan): array
    {
        if (!$fotoKerusakan) {
            return [];
        }

        return array_values(array_filter(array_map(function ($p) {
            $p = str_replace('\\', '/', trim((string)$p));
            if (!$p) return null;
            if (str_starts_with($p, 'http://') || str_starts_with($p, 'https://')) return $p;
            if (str_starts_with($p, '/storage/')) return $p;
            if (str_starts_with($p, 'storage/')) return '/' . $p;
            return '/storage/' . ltrim($p, '/');
        }, explode(',', $fotoKerusakan))));
    }

    public function index()
    {
        $laporan = LaporanKerusakan::with(['aset.ruangan', 'ruangan', 'pelapor', 'penangan'])
            ->orderBy('id', 'desc')
            ->get()
            ->map(function ($item) {
                $fotoUrls = $this->parseFotoUrls($item->foto_kerusakan);
                return [
                    'id'               => $item->id,
                    'kode'             => $item->kode_laporan,
                    'targetTipe'       => $item->target_tipe,
                    'asetId'           => $item->aset_id,
                    'ruanganId'        => $item->ruangan_id,
                    'kodeAset'         => $item->target_tipe === 'ruangan' ? ($item->ruangan->kode_ruangan ?? '-') : ($item->aset->kode_aset ?? '-'),
                    'namaAset'         => $item->target_tipe === 'ruangan' ? ($item->ruangan->nama_ruangan ?? '-') : ($item->aset->nama_aset ?? '-'),
                    'pelapor'          => $item->pelapor->name ?? '-',
                    'pelaporId'        => $item->pelapor_id,
                    'jabatan'          => $item->pelapor->role ?? '-',
                    'lokasiAset'       => $item->target_tipe === 'ruangan' ? '-' : ($item->aset->ruangan->nama_ruangan ?? '-'),
                    'tingkatKerusakan' => $item->tingkat_kerusakan ? ucfirst($item->tingkat_kerusakan) : null,
                    'tingkatRaw'       => $item->tingkat_kerusakan,
                    'deskripsi'        => $item->deskripsi_kerusakan ?? '-',
                    'tanggal'          => $item->tanggal_laporan,
                    'status'           => $item->status,
                    'ditanganiOleh'    => $item->penangan->name ?? null,
                    'catatanPenanganan'=> $item->catatan_penanganan ?? null,
                    'tanggalSelesai'   => $item->tanggal_selesai,
                    'fotoCount'        => count($fotoUrls),
                    'fotoUrls'         => $fotoUrls,
                    'fotoAset'         => $item->aset?->dokumentasi_url,
                ];
            });

        return Inertia::render('LaporanKerusakan/Index', [
            'laporanProp' => $laporan
        ]);
    }

    public function create()
    {
        $user = auth()->user();

        // ID aset & ruangan yang saat ini sudah memiliki laporan kerusakan aktif (belum tuntas)
        $activeReportedAsetIds = LaporanKerusakan::whereIn('status', ['dilaporkan', 'diverifikasi', 'dalam_perbaikan'])
            ->whereNotNull('aset_id')
            ->pluck('aset_id')
            ->toArray();

        $activeReportedRuanganIds = LaporanKerusakan::whereIn('status', ['dilaporkan', 'diverifikasi', 'dalam_perbaikan'])
            ->whereNotNull('ruangan_id')
            ->pluck('ruangan_id')
            ->toArray();

        // Hanya ambil aset MODAL yang dalam kondisi BAIK di inventaris dan belum dilaporkan / tidak dalam pemeliharaan
        // Eksklusikan Barang Habis Pakai (BHP) - Item 9
        $asets = Aset::with(['ruangan', 'programKeahlian'])
            ->where(function ($q) {
                $q->whereNull('status')
                  ->orWhereNotIn('status', ['dihapus', 'dihapuskan', 'dalam_pemeliharaan', 'rusak', 'hilang']);
            })
            ->where(function ($q) {
                $q->where('kondisi_barang', 'Baik')
                  ->orWhere(function ($sub) {
                      $sub->whereNull('kondisi_barang')
                          ->where(function ($k) {
                              $k->whereNull('kondisi')
                                ->orWhere('kondisi', 'baik');
                          });
                  });
            })
            ->whereNotIn('kondisi_barang', ['Rusak', 'Rusak Ringan', 'Rusak Berat', 'rusak', 'rusak ringan', 'rusak berat'])
            ->whereNotIn('kondisi', ['rusak', 'rusak_ringan', 'rusak_berat'])
            ->where(function ($q) {
                $q->where('jenis_aset', 'Modal')
                  ->orWhereNull('jenis_aset');
            })
            ->whereRaw("LOWER(COALESCE(jenis_aset, 'modal')) NOT LIKE '%habis%'")
            ->whereNotIn('id', $activeReportedAsetIds)
            ->get()
            ->sortBy(function ($a) use ($user) {
                $isOwnPk = ($user && $user->program_keahlian_id && $a->program_keahlian_id == $user->program_keahlian_id) ? 0 : 1;
                return $isOwnPk . '_' . strtolower($a->nama_aset);
            })
            ->values()
            ->map(function ($a) {
                $lokasi = $a->ruangan->nama_ruangan ?? ($a->programKeahlian->nama_program_keahlian ?? '');
                return [
                    'id'                => $a->id,
                    'nama'              => $a->nama_aset,
                    'nama_aset'         => $a->nama_aset,
                    'kode'              => $a->kode_barang ?? $a->kode_aset ?? '-',
                    'kode_aset'         => $a->kode_aset ?? $a->kode_barang ?? '-',
                    'lokasi'            => $lokasi,
                    'jumlah'            => (int) ($a->jumlah ?? 1),
                    'metode_pencatatan' => $a->metode_pencatatan ?? 'satuan',
                ];
            });

        // Ambil ruangan yang tidak sedang dalam perbaikan dan tidak sedang dilaporkan
        $ruangans = Ruangan::with('programKeahlian')
            ->where(function ($q) {
                $q->whereNull('status')
                  ->orWhereNotIn('status', ['perbaikan', 'nonaktif', 'dihapus', 'rusak']);
            })
            ->whereNotIn('id', $activeReportedRuanganIds)
            ->get()
            ->sortBy(function ($r) use ($user) {
                $isOwnPk = ($user && $user->program_keahlian_id && $r->program_keahlian_id == $user->program_keahlian_id) ? 0 : 1;
                return $isOwnPk . '_' . strtolower($r->nama_ruangan);
            })
            ->values()
            ->map(function ($r) {
                $subLokasi = $r->lantai ? $r->lantai : ($r->programKeahlian->nama_program_keahlian ?? '');
                return [
                    'id'           => $r->id,
                    'nama'         => $r->nama_ruangan,
                    'nama_ruangan' => $r->nama_ruangan,
                    'kode'         => $r->kode_ruangan ?? '-',
                    'lokasi'       => $subLokasi,
                ];
            });

        return Inertia::render('ProgramKeahlian/LaporKerusakan', [
            'asetsProp'    => $asets,
            'ruangansProp' => $ruangans,
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'tipe_laporan' => 'required|in:Aset,Ruangan,Gedung',
            'aset_id'      => 'required_if:tipe_laporan,Aset|nullable|exists:aset,id',
            'jumlah_rusak' => 'nullable|integer|min:1',
            'ruangan_id'   => 'required_if:tipe_laporan,Ruangan,Gedung|nullable|exists:ruangan,id',
            'bagian'       => 'nullable|string',
            'deskripsi'    => 'required|string',
            'tingkat'      => 'nullable|in:Ringan,Sedang,Berat',
            'fotos.*'      => 'image|mimes:jpeg,png,jpg,webp|max:8192'
        ]);

        $targetTipe = in_array(strtolower($request->tipe_laporan), ['ruangan', 'gedung']) ? 'ruangan' : 'aset';
        $asetId = $targetTipe === 'aset' ? $request->aset_id : null;
        $ruanganId = $targetTipe === 'ruangan' ? $request->ruangan_id : null;

        // Validasi kelaikan aset / ruangan: tidak boleh yang sudah tercatat rusak atau memiliki laporan aktif
        if ($targetTipe === 'aset' && $asetId) {
            $aset = Aset::find($asetId);
            if (!$aset) {
                return back()->withErrors(['aset_id' => 'Data aset tidak ditemukan.']);
            }

            $isDamagedInInventaris = in_array(strtolower($aset->kondisi_barang ?? ''), ['rusak', 'rusak ringan', 'rusak berat'])
                || in_array(strtolower($aset->kondisi ?? ''), ['rusak', 'rusak_ringan', 'rusak_berat'])
                || in_array(strtolower($aset->status ?? ''), ['rusak', 'dihapus', 'dihapuskan', 'dalam_pemeliharaan', 'hilang']);

            if ($isDamagedInInventaris) {
                return back()->withErrors(['aset_id' => 'Aset ini sudah tercatat dalam kondisi rusak atau sedang dalam pemeliharaan di inventaris.']);
            }

            $hasActiveReport = LaporanKerusakan::where('aset_id', $asetId)
                ->whereIn('status', ['dilaporkan', 'diverifikasi', 'dalam_perbaikan'])
                ->exists();

            if ($hasActiveReport) {
                return back()->withErrors(['aset_id' => 'Aset ini sudah memiliki laporan kerusakan aktif yang sedang diproses.']);
            }
        } elseif ($targetTipe === 'ruangan' && $ruanganId) {
            $ruangan = Ruangan::find($ruanganId);
            if (!$ruangan) {
                return back()->withErrors(['ruangan_id' => 'Data ruangan tidak ditemukan.']);
            }

            if (in_array(strtolower($ruangan->status ?? ''), ['perbaikan', 'nonaktif', 'dihapus', 'rusak'])) {
                return back()->withErrors(['ruangan_id' => 'Ruangan ini sedang dalam status perbaikan atau non-aktif.']);
            }

            $hasActiveReport = LaporanKerusakan::where('ruangan_id', $ruanganId)
                ->whereIn('status', ['dilaporkan', 'diverifikasi', 'dalam_perbaikan'])
                ->exists();

            if ($hasActiveReport) {
                return back()->withErrors(['ruangan_id' => 'Ruangan ini sudah memiliki laporan kerusakan aktif yang sedang diproses.']);
            }
        }

        $fotoPaths = [];
        if ($request->hasFile('fotos')) {
            // Pastikan folder storage public ada
            try {
                if (!Storage::disk('public')->exists('laporan-kerusakan')) {
                    Storage::disk('public')->makeDirectory('laporan-kerusakan');
                }
            } catch (\Throwable $e) {
                Log::warning('Gagal membuat direktori laporan-kerusakan: ' . $e->getMessage());
            }

            foreach ($request->file('fotos') as $foto) {
                if ($foto && $foto->isValid()) {
                    try {
                        $fotoPaths[] = $foto->store('laporan-kerusakan', 'public');
                    } catch (\Throwable $e) {
                        Log::error('Gagal upload foto laporan kerusakan di storage: ' . $e->getMessage());
                        return back()->withErrors([
                            'fotos' => 'Gagal menyimpan foto ke server: ' . $e->getMessage() . '. Mohon periksa izin tulis (write permission) folder storage/app/public di server.'
                        ]);
                    }
                } else if ($foto && !$foto->isValid()) {
                    return back()->withErrors([
                        'fotos' => 'Foto gagal diunggah: ukuran file mungkin melebihi batas upload_max_filesize di php.ini server.'
                    ]);
                }
            }
        }

        $today = now()->format('Ymd');
        $lastLaporan = LaporanKerusakan::whereDate('created_at', now()->toDateString())->orderBy('id', 'desc')->first();
        $nextNum = $lastLaporan ? ($lastLaporan->id + 1) : 1;
        $kodeLaporan = 'LAP-' . $today . '-' . str_pad($nextNum, 4, '0', STR_PAD_LEFT);

        $targetTipe = in_array(strtolower($request->tipe_laporan), ['ruangan', 'gedung']) ? 'ruangan' : 'aset';
        $asetId = $targetTipe === 'aset' ? $request->aset_id : null;
        $ruanganId = $targetTipe === 'ruangan' ? $request->ruangan_id : null;

        $jumlahRusak = max(1, (int) ($request->input('jumlah_rusak') ?: 1));
        $finalAsetId = $asetId;

        // Perbarui kondisi fisik pada data master Aset / Ruangan di inventaris
        if ($targetTipe === 'aset' && $asetId) {
            $aset = Aset::find($asetId);
            if ($aset) {
                $currentJumlah = (int) ($aset->jumlah ?? 1);
                $jumlahRusak = min($jumlahRusak, $currentJumlah);
                $tingkat = strtolower($request->tingkat ?: 'sedang');
                $kondisiBarang = ($tingkat === 'ringan') ? 'Rusak Ringan' : 'Rusak Berat';
                $kondisi = ($tingkat === 'ringan') ? 'rusak_ringan' : 'rusak_berat';

                if ($currentJumlah > 1 && $jumlahRusak < $currentJumlah) {
                    // Pecah unit kolektif: sisa unit baik tetap pada aset lama di ruangan
                    $aset->jumlah = $currentJumlah - $jumlahRusak;
                    $aset->nilai_perolehan = $aset->jumlah * ($aset->harga_satuan_perolehan ?? 0);
                    $aset->save();

                    // Buat aset pecahan baru untuk unit yang rusak
                    $damagedAset = $aset->replicate();
                    $damagedAset->jumlah = $jumlahRusak;
                    $damagedAset->nilai_perolehan = $jumlahRusak * ($aset->harga_satuan_perolehan ?? 0);
                    $damagedAset->kondisi_barang = $kondisiBarang;
                    $damagedAset->kondisi = $kondisi;
                    $damagedAset->status = 'dalam_pemeliharaan';
                    $damagedAset->save();

                    $finalAsetId = $damagedAset->id;
                } else {
                    $aset->update([
                        'kondisi_barang' => $kondisiBarang,
                        'kondisi'        => $kondisi,
                        'status'         => 'dalam_pemeliharaan',
                    ]);
                    $finalAsetId = $aset->id;
                }
            }
        } elseif ($targetTipe === 'ruangan' && $ruanganId) {
            $ruangan = Ruangan::find($ruanganId);
            if ($ruangan) {
                $ruangan->update(['status' => 'perbaikan']);
            }
        }

        $laporan = LaporanKerusakan::create([
            'kode_laporan'        => $kodeLaporan,
            'pelapor_id'          => auth()->id(),
            'target_tipe'         => $targetTipe,
            'aset_id'             => $finalAsetId,
            'jumlah_rusak'        => $jumlahRusak,
            'ruangan_id'          => $ruanganId,
            'tingkat_kerusakan'   => strtolower($request->tingkat ?: 'sedang'),
            'deskripsi_kerusakan' => $request->deskripsi . ($request->bagian ? ' (Bagian: ' . $request->bagian . ')' : ''),
            'status'              => 'dilaporkan',
            'tanggal_laporan'     => now(),
            'foto_kerusakan'      => !empty($fotoPaths) ? implode(',', $fotoPaths) : null,
        ]);

        // Notifikasi ke Operator & Waka Sarpras
        $petugasIds = User::whereIn('role', ['admin', 'operator', 'waka'])->pluck('id')->toArray();
        if (!empty($petugasIds)) {
            $pelaporName = auth()->user()->name ?? 'Pengguna';
            $targetName = $targetTipe === 'ruangan' 
                ? (Ruangan::find($ruanganId)?->nama_ruangan ?? 'Ruangan/Gedung')
                : (Aset::find($asetId)?->nama_aset ?? 'Aset/Barang');

            NotifikasiService::kirimMassal(
                $petugasIds,
                "Laporan Kerusakan Baru: {$kodeLaporan}",
                "Laporan kerusakan untuk \"{$targetName}\" telah diajukan oleh {$pelaporName}.",
                '/pemeliharaan?tab=laporan',
                'warning'
            );
        }

        $redirectUrl = in_array(auth()->user()->role, ['guru', 'koordinator_mapel'])
            ? '/guru/riwayat-laporan'
            : (auth()->user()->role === 'kaprog' ? '/program-keahlian/riwayat-laporan' : '/riwayat-laporan');

        return redirect($redirectUrl)->with('success', 'Laporan kerusakan berhasil dikirim dan tercatat di sistem.');
    }


    public function update(Request $request, $id) 
    {
        $laporan = LaporanKerusakan::with(['aset', 'ruangan', 'pelapor'])->findOrFail($id);
        
        $request->validate([
            'tingkat_kerusakan'   => 'nullable|in:ringan,sedang,berat',
            'status'              => 'required|in:dilaporkan,diverifikasi,dalam_perbaikan,selesai,tidak_dapat_diperbaiki',
            'catatan_penanganan'  => 'nullable|string',
        ]);

        $updateData = [
            'status'             => $request->status,
            'catatan_penanganan' => $request->catatan_penanganan,
            'ditangani_oleh'     => auth()->id(),
        ];

        if ($request->filled('tingkat_kerusakan')) {
            $updateData['tingkat_kerusakan'] = $request->tingkat_kerusakan;
        }

        if ($request->status === 'selesai') {
            $updateData['tanggal_selesai'] = now()->toDateString();
        }

        $laporan->update($updateData);

        // Update status dan kondisi aset/ruangan jika relevan
        if ($laporan->target_tipe === 'aset' && $laporan->aset) {
            if ($request->status === 'dalam_perbaikan') {
                $laporan->aset->update([
                    'status' => 'dalam_pemeliharaan'
                ]);
            } elseif ($request->status === 'selesai') {
                $laporan->aset->update([
                    'status'         => 'tersedia',
                    'kondisi'        => 'baik',
                    'kondisi_barang' => 'Baik',
                ]);
            } elseif ($request->status === 'tidak_dapat_diperbaiki') {
                $laporan->aset->update([
                    'kondisi'        => 'rusak_berat',
                    'kondisi_barang' => 'Rusak Berat',
                ]);
            } elseif ($request->filled('tingkat_kerusakan')) {
                if ($request->tingkat_kerusakan === 'ringan') {
                    $laporan->aset->update([
                        'kondisi'        => 'rusak_ringan',
                        'kondisi_barang' => 'Rusak Ringan',
                    ]);
                } else {
                    $laporan->aset->update([
                        'kondisi'        => 'rusak_berat',
                        'kondisi_barang' => 'Rusak Berat',
                    ]);
                }
            }
        } elseif ($laporan->target_tipe === 'ruangan' && $laporan->ruangan) {
            if ($request->status === 'dalam_perbaikan') {
                $laporan->ruangan->update([
                    'status' => 'perbaikan'
                ]);
            } elseif ($request->status === 'selesai') {
                $laporan->ruangan->update([
                    'status' => 'tersedia'
                ]);
            }
        }

        // Kirim Notifikasi ke User Pelapor tentang tindak lanjut penanganan aset/ruangan
        if ($laporan->pelapor_id) {
            $statusLabels = [
                'dilaporkan'            => 'Dilaporkan (Menunggu Tindak Lanjut)',
                'diverifikasi'          => 'Telah Diverifikasi',
                'dalam_perbaikan'       => 'Sedang Dalam Perbaikan / Penanganan',
                'selesai'               => 'Selesai Ditangani / Diperbaiki',
                'tidak_dapat_diperbaiki'=> 'Tidak Dapat Diperbaiki',
            ];
            $statusText = $statusLabels[$request->status] ?? ucfirst(str_replace('_', ' ', $request->status));
            $tingkatText = $laporan->tingkat_kerusakan ? ucfirst($laporan->tingkat_kerusakan) : 'Belum Ditentukan';
            $petugasName = auth()->user()->name ?? 'Petugas';
            $namaAset = $laporan->target_tipe === 'ruangan' ? ($laporan->ruangan->nama_ruangan ?? 'Ruangan') : ($laporan->aset->nama_aset ?? 'Aset');

            $pesan = "Laporan kerusakan aset \"{$namaAset}\" ({$laporan->kode_laporan}) telah ditindaklanjuti oleh {$petugasName}."
                   . " Status Penanganan saat ini: {$statusText}."
                   . " Tingkat Kerusakan: {$tingkatText}.";

            if (!empty($request->catatan_penanganan)) {
                $pesan .= " Catatan: " . $request->catatan_penanganan;
            }

            $tipeNotif = match($request->status) {
                'selesai'                => 'success',
                'tidak_dapat_diperbaiki' => 'danger',
                'dalam_perbaikan'        => 'warning',
                default                  => 'info'
            };

            $pelaporUser = User::find($laporan->pelapor_id);
            $notifLink = match($pelaporUser?->role) {
                'guru'    => '/guru/riwayat-laporan',
                'kaprog'  => '/program-keahlian/riwayat-laporan',
                default   => '/riwayat-laporan',
            };

            NotifikasiService::kirim(
                $laporan->pelapor_id,
                "Penanganan Kerusakan: {$namaAset}",
                $pesan,
                $notifLink,
                $tipeNotif
            );
        }

        return redirect()->back()->with('success', 'Laporan kerusakan berhasil ditindaklanjuti dan notifikasi telah dikirim ke pelapor.');
    }

    /**
     * Tampilkan riwayat laporan kerusakan untuk role pelapor (Guru & Kaprog).
     */
    public function riwayatPelapor(Request $request)
    {
        $user = auth()->user();
        $query = LaporanKerusakan::with(['aset.ruangan', 'ruangan', 'penangan']);

        if ($user && $user->role === 'kaprog' && $user->program_keahlian_id) {
            $query->where(function($q) use ($user) {
                $q->where('pelapor_id', $user->id)
                  ->orWhereHas('aset', function($sq) use ($user) {
                      $sq->where('program_keahlian_id', $user->program_keahlian_id);
                  })
                  ->orWhereHas('ruangan', function($sq) use ($user) {
                      $sq->where('program_keahlian_id', $user->program_keahlian_id);
                  });
            });
        } else {
            $query->where('pelapor_id', $user ? $user->id : 0);
        }

        $laporan = $query->orderBy('id', 'desc')
            ->get()
            ->map(function ($item) {
                $fotoUrls = $this->parseFotoUrls($item->foto_kerusakan);
                return [
                    'id'                => $item->id,
                    'kode'              => $item->kode_laporan,
                    'targetTipe'        => $item->target_tipe,
                    'asetId'            => $item->aset_id,
                    'ruanganId'         => $item->ruangan_id,
                    'kodeAset'          => $item->target_tipe === 'ruangan' ? ($item->ruangan->kode_ruangan ?? '-') : ($item->aset->kode_aset ?? '-'),
                    'namaAset'          => $item->target_tipe === 'ruangan' ? ($item->ruangan->nama_ruangan ?? '-') : ($item->aset->nama_aset ?? '-'),
                    'lokasiAset'        => $item->target_tipe === 'ruangan' ? ($item->ruangan->lantai ?? '-') : ($item->aset->ruangan->nama_ruangan ?? '-'),
                    'tingkatKerusakan'  => $item->tingkat_kerusakan ? ucfirst($item->tingkat_kerusakan) : 'Sedang',
                    'deskripsi'         => $item->deskripsi_kerusakan ?? '-',
                    'jumlahRusak'       => $item->jumlah_rusak ?? 1,
                    'tanggal'           => $item->tanggal_laporan ? \Carbon\Carbon::parse($item->tanggal_laporan)->format('d/m/Y H:i') : '-',
                    'status'            => $item->status,
                    'ditanganiOleh'     => $item->penangan->name ?? null,
                    'catatanPenanganan' => $item->catatan_penanganan ?? null,
                    'tanggalSelesai'    => $item->tanggal_selesai ? \Carbon\Carbon::parse($item->tanggal_selesai)->format('d/m/Y') : null,
                    'fotoUrls'          => $fotoUrls,
                    'fotoAset'          => $item->aset?->dokumentasi_url,
                ];
            });

        return Inertia::render('ProgramKeahlian/RiwayatLaporan', [
            'laporanProp' => $laporan
        ]);
    }
}
