<?php

namespace App\Http\Controllers;

use App\Models\Aset;
use App\Models\MutasiAset;
use App\Models\Ruangan;
use App\Models\ProgramKeahlian;
use App\Models\User;
use App\Models\Pengaturan;
use App\Services\NotifikasiService;
use App\Services\QrCodeService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Str;

class MutasiAsetController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();
        $query = MutasiAset::with(['aset', 'dariRuangan', 'keRuangan', 'pengaju', 'penyetuju'])
            ->whereHas('aset', function($q) {
                $q->where(function ($sub) {
                    $sub->where('jenis_aset', 'Modal')
                        ->orWhereNull('jenis_aset');
                })
                ->whereNotIn('jenis_aset', ['Barang Habis Pakai', 'habis-pakai', 'Habis Pakai']);
            });

        if ($user && $user->role === 'kaprog' && $user->program_keahlian_id) {
            $query->whereHas('aset', function($q) use ($user) {
                $q->where('program_keahlian_id', $user->program_keahlian_id);
            });
        }

        $mutasi = $query->latest()
            ->get()
            ->groupBy('kode_mutasi')
            ->map(function($group) {
                $m = $group->first();
                $names = $group->map(fn($it) => $it->aset->nama_aset ?? '(Aset Dihapus)')->filter()->unique()->values();
                $codes = $group->map(fn($it) => $it->aset->kode_aset ?? '-')->filter()->unique()->values();
                $totalItems = $group->count();

                $nameDisplay = $names->first() ?? '-';
                if ($totalItems > 1) {
                    $nameDisplay = $names->first() . " (+" . ($totalItems - 1) . " aset lainnya)";
                }

                $dariRuanganNama = $m->dariRuangan 
                    ? $m->dariRuangan->nama_ruangan 
                    : ($group->map(fn($it) => $it->dariRuangan->nama_ruangan ?? '-')->unique()->implode(', ') ?: '-');

                return [
                    'id' => $m->id,
                    'kode_mutasi' => $m->kode_mutasi,
                    'total_items' => $totalItems,
                    'aset_nama' => $nameDisplay,
                    'aset_kode' => $codes->implode(', ') ?: '-',
                    'dari_ruangan' => $dariRuanganNama,
                    'ke_ruangan' => $m->keRuangan ? $m->keRuangan->nama_ruangan : '-',
                    'pj_sebelumnya' => $m->penanggung_jawab_sebelumnya ?? '-',
                    'pj_baru' => $m->penanggung_jawab_baru ?? '-',
                    'ttd_pj_sebelumnya' => $m->ttd_penanggung_jawab_sebelumnya,
                    'ttd_pj_baru' => $m->ttd_penanggung_jawab_baru,
                    'has_ttd_sebelumnya' => !empty($m->ttd_penanggung_jawab_sebelumnya),
                    'has_ttd_baru' => !empty($m->ttd_penanggung_jawab_baru),
                    'status' => $m->status ?? 'selesai',
                    'tanggal_mutasi' => $m->tanggal_mutasi ? $m->tanggal_mutasi->format('d/m/Y') : '-',
                    'alasan' => $m->alasan,
                    'diajukan_oleh' => $m->pengaju ? $m->pengaju->name : '-',
                    'disetujui_oleh' => $m->penyetuju ? $m->penyetuju->name : null,
                ];
            })
            ->values();

        return Inertia::render('Mutasi/Index', [
            'mutasi' => $mutasi
        ]);
    }

    public function create()
    {
        $user = auth()->user();
        $asetQuery = Aset::with('ruangan')
            ->where(function ($q) {
                $q->whereNull('status')
                  ->orWhereNotIn('status', ['dihapus', 'dihapuskan']);
            })
            ->where(function ($q) {
                $q->where('jenis_aset', 'Modal')
                  ->orWhereNull('jenis_aset');
            })
            ->whereNotIn('jenis_aset', ['Barang Habis Pakai', 'habis-pakai', 'Habis Pakai']);
        
        if ($user && $user->role === 'kaprog' && $user->program_keahlian_id) {
            $asetQuery->where('program_keahlian_id', $user->program_keahlian_id);
        }

        $asets = $asetQuery->get()->map(function($a) {
            return [
                'id' => $a->id,
                'kode_aset' => $a->kode_aset ?? '-',
                'kode_barang' => $a->kode_barang ?? ($a->kode_aset ? preg_replace('/\.\d{4}$/', '', $a->kode_aset) : '-'),
                'nomor_register' => $a->nomor_register ?? ($a->kode_aset ? substr(strrchr($a->kode_aset, '.'), 1) : '-'),
                'nama_aset' => $a->nama_aset,
                'merek_tipe' => $a->merek_tipe ?? '-',
                'kondisi_barang' => $a->kondisi_barang ?? 'Baik',
                'ruangan_id' => $a->ruangan_id,
                'nama_ruangan' => $a->ruangan ? $a->ruangan->nama_ruangan : 'Belum Ditempatkan',
                'penanggung_jawab' => $a->penanggung_jawab ?? '-',
                'program_keahlian_id' => $a->program_keahlian_id,
                'jumlah' => (int) ($a->jumlah ?? 1),
                'satuan' => $a->satuan ?? 'Unit',
                'is_kolektif' => ($a->metode_pencatatan === 'kolektif' || (int)($a->jumlah ?? 1) > 1),
            ];
        });

        $ruangans = Ruangan::all()->map(function($r) {
            return [
                'id' => $r->id,
                'nama_ruangan' => $r->nama_ruangan,
            ];
        });
        
        $programKeahlians = ProgramKeahlian::all()->map(function($p) {
            return [
                'id' => $p->id,
                'nama' => $p->nama_program_keahlian ?? $p->nama_program,
            ];
        });

        $gurus = \App\Models\Guru::orderBy('nama', 'asc')->get();

        return Inertia::render('Mutasi/Create', [
            'asets'            => $asets,
            'ruangans'         => $ruangans,
            'programKeahlians' => $programKeahlians,
            'gurus'            => $gurus,
        ]);
    }

    public function store(Request $request)
    {
        // Mendukung multi aset (aset_ids[]) atau single aset (aset_id)
        $asetIds = $request->input('aset_ids', []);
        if (empty($asetIds) && $request->filled('aset_id')) {
            $asetIds = [$request->input('aset_id')];
        }

        $request->merge(['aset_ids' => $asetIds]);

        $request->validate([
            'aset_ids' => 'required|array|min:1',
            'aset_ids.*' => 'required|exists:aset,id',
            'ke_ruangan_id' => 'required|exists:ruangan,id',
            'ke_program_keahlian_id' => 'nullable|exists:program_keahlian,id',
            'penanggung_jawab_baru' => 'required|string|max:255',
            'tanggal_mutasi' => 'required|date',
            'alasan' => 'required|string',
            'catatan' => 'nullable|string',
        ], [
            'aset_ids.required' => 'Pilih minimal 1 unit aset modal yang akan dimutasi.',
            'aset_ids.min' => 'Pilih minimal 1 unit aset modal yang akan dimutasi.',
        ]);

        $user = auth()->user();
        
        // Logika Role: Waka/Admin/Sarpras langsung 'selesai', selain itu 'menunggu' (In Progress)
        $isAutoApproved = in_array($user->role, ['waka', 'admin', 'sarpras']);
        $status = $isAutoApproved ? 'selesai' : 'menunggu';
        $disetujuiOleh = $isAutoApproved ? $user->id : null;

        $kodeMutasi = 'MUT-' . date('Ymd') . '-' . strtoupper(Str::random(5));
        $quantities = $request->input('quantities', []);

        $savedCount = 0;
        foreach ($asetIds as $asetId) {
            $aset = Aset::findOrFail($asetId);

            if ($aset->jenis_aset === 'Barang Habis Pakai' || in_array(strtolower($aset->jenis_aset ?? ''), ['barang habis pakai', 'habis-pakai', 'habis pakai'])) {
                continue;
            }

            $currentJumlah = (int) ($aset->jumlah ?? 1);
            $requestedJumlah = isset($quantities[$asetId]) ? (int) $quantities[$asetId] : $currentJumlah;
            $jumlahMutasi = max(1, min($requestedJumlah, $currentJumlah));

            $isPartial = ($currentJumlah > 1 && $jumlahMutasi < $currentJumlah);

            if ($isPartial) {
                // Kurangi jumlah aset di ruangan asal
                $aset->jumlah = $currentJumlah - $jumlahMutasi;
                $aset->nilai_perolehan = $aset->jumlah * ($aset->harga_satuan_perolehan ?? 0);
                $aset->save();

                // Buat aset baru untuk unit yang dimutasi
                $targetAset = $aset->replicate();
                $targetAset->nomor_register = null;
                $targetAset->kode_aset = null;
                $targetAset->qr_code = null;
                $targetAset->jumlah = $jumlahMutasi;
                $targetAset->nilai_perolehan = $jumlahMutasi * ($aset->harga_satuan_perolehan ?? 0);
                if ($isAutoApproved) {
                    $targetAset->ruangan_id = $request->ke_ruangan_id;
                    $targetAset->program_keahlian_id = $request->ke_program_keahlian_id ?? $aset->program_keahlian_id;
                    $targetAset->penanggung_jawab = $request->penanggung_jawab_baru;
                }
                $targetAset->save();
                $finalAsetId = $targetAset->id;
            } else {
                $finalAsetId = $aset->id;
                if ($isAutoApproved) {
                    $aset->update([
                        'ruangan_id' => $request->ke_ruangan_id,
                        'program_keahlian_id' => $request->ke_program_keahlian_id ?? $aset->program_keahlian_id,
                        'penanggung_jawab' => $request->penanggung_jawab_baru,
                    ]);
                }
            }

            MutasiAset::create([
                'kode_mutasi' => $kodeMutasi,
                'aset_id' => $finalAsetId,
                'jumlah' => $jumlahMutasi,
                'dari_ruangan_id' => $aset->ruangan_id,
                'ke_ruangan_id' => $request->ke_ruangan_id,
                'dari_program_keahlian_id' => $aset->program_keahlian_id,
                'ke_program_keahlian_id' => $request->ke_program_keahlian_id,
                'penanggung_jawab_sebelumnya' => $aset->penanggung_jawab,
                'penanggung_jawab_baru' => $request->penanggung_jawab_baru,
                'ttd_penanggung_jawab_sebelumnya' => $request->ttd_penanggung_jawab_sebelumnya ?: null,
                'ttd_penanggung_jawab_baru' => $request->ttd_penanggung_jawab_baru ?: null,
                'diajukan_oleh' => $user->id,
                'disetujui_oleh' => $disetujuiOleh,
                'status' => $status,
                'tanggal_mutasi' => $request->tanggal_mutasi,
                'alasan' => $request->alasan,
                'catatan' => $request->catatan,
            ]);

            $savedCount++;
        }

        if ($isAutoApproved) {
            $wakaIds = User::where('role', 'waka')->pluck('id')->toArray();
            NotifikasiService::kirimMassal(
                $wakaIds,
                'Mutasi Aset Berhasil',
                "Sebanyak {$savedCount} aset telah dimutasi ke ruangan tujuan. Penanggung jawab baru: {$request->penanggung_jawab_baru}.",
                '/mutasi',
                'info'
            );
            $msg = "Berhasil memutasi {$savedCount} aset dan lokasi fisik telah diperbarui.";
        } else {
            // Notifikasi ke Waka Sarpras bahwa ada pengajuan mutasi baru menunggu persetujuan
            $wakaIds = User::whereIn('role', ['waka', 'admin'])->pluck('id')->toArray();
            NotifikasiService::kirimMassal(
                $wakaIds,
                'Pengajuan Mutasi Aset Baru',
                "Pengajuan mutasi {$savedCount} unit aset diajukan oleh {$user->name}. Menunggu persetujuan Waka Sarpras.",
                '/mutasi',
                'warning'
            );
            $msg = "Pengajuan mutasi {$savedCount} aset berhasil diajukan dan sedang menunggu persetujuan Waka Sarpras.";
        }

        return redirect()->route('mutasi.index')->with('success', $msg);
    }

    public function show($id)
    {
        $first = MutasiAset::with([
            'dariRuangan',
            'keRuangan',
            'dariProgramKeahlian',
            'keProgramKeahlian',
            'pengaju',
            'penyetuju'
        ])->findOrFail($id);

        // Ambil seluruh aset yang dimutasi dalam 1 transaksi (kode_mutasi sama)
        $group = MutasiAset::with([
            'aset.ruangan',
            'aset.programKeahlian',
            'dariRuangan',
            'keRuangan',
            'dariProgramKeahlian',
            'keProgramKeahlian',
            'pengaju',
            'penyetuju'
        ])->where('kode_mutasi', $first->kode_mutasi)->get();

        $user = auth()->user();
        $canApprove = in_array($user->role, ['waka', 'admin', 'sarpras']) && $first->status === 'menunggu';

        $items = $group->map(function($m) {
            return [
                'id' => $m->id,
                'aset_id' => $m->aset ? $m->aset->id : null,
                'nama_aset' => $m->aset ? $m->aset->nama_aset : '-',
                'kode_aset' => $m->aset ? ($m->aset->kode_aset ?? '-') : '-',
                'kode_barang' => $m->aset ? ($m->aset->kode_barang ?? '-') : '-',
                'nomor_register' => $m->aset ? ($m->aset->nomor_register ?? '-') : '-',
                'merek_tipe' => $m->aset ? ($m->aset->merek_tipe ?? '-') : '-',
                'kondisi_barang' => $m->aset ? ($m->aset->kondisi_barang ?? 'Baik') : 'Baik',
                'kategori' => $m->aset ? ($m->aset->kategori ?? '-') : '-',
                'spesifikasi' => $m->aset ? ($m->aset->spesifikasi ?? '-') : '-',
                'foto' => $m->aset ? $m->aset->foto : null,
                'jumlah' => (int) ($m->jumlah ?? ($m->aset ? $m->aset->jumlah : 1)),
                'satuan' => $m->aset ? ($m->aset->satuan ?? 'Unit') : 'Unit',
                'dari_ruangan' => $m->dariRuangan ? $m->dariRuangan->nama_ruangan : '-',
                'penanggung_jawab_sebelumnya' => $m->penanggung_jawab_sebelumnya ?? '-',
            ];
        })->values();

        return Inertia::render('Mutasi/Detail', [
            'mutasi' => [
                'id' => $first->id,
                'kode_mutasi' => $first->kode_mutasi,
                'status' => $first->status ?? 'selesai',
                'can_approve' => $canApprove,
                'total_items' => $group->count(),
                'items' => $items,
                'tanggal_mutasi' => $first->tanggal_mutasi ? $first->tanggal_mutasi->format('d/m/Y') : '-',
                'tanggal_mutasi_formatted' => $first->tanggal_mutasi ? $first->tanggal_mutasi->translatedFormat('d F Y') : '-',
                'tanggal_mutasi_raw' => $first->tanggal_mutasi ? $first->tanggal_mutasi->format('Y-m-d') : null,
                'alasan' => $first->alasan,
                'catatan' => $first->catatan,
                'penanggung_jawab_sebelumnya' => $first->penanggung_jawab_sebelumnya ?? '-',
                'penanggung_jawab_baru' => $first->penanggung_jawab_baru ?? '-',
                'pj_sebelumnya' => $first->penanggung_jawab_sebelumnya ?? '-',
                'pj_baru' => $first->penanggung_jawab_baru ?? '-',
                'ttd_penanggung_jawab_sebelumnya' => $first->ttd_penanggung_jawab_sebelumnya,
                'ttd_penanggung_jawab_baru' => $first->ttd_penanggung_jawab_baru,
                'has_ttd_sebelumnya' => !empty($first->ttd_penanggung_jawab_sebelumnya),
                'has_ttd_baru' => !empty($first->ttd_penanggung_jawab_baru),
                'created_at' => $first->created_at ? $first->created_at->translatedFormat('d F Y H:i') : '-',
                'pengaju' => $first->pengaju ? [
                    'name' => $first->pengaju->name,
                    'email' => $first->pengaju->email,
                    'role' => $first->pengaju->role,
                ] : null,
                'penyetuju' => $first->penyetuju ? [
                    'name' => $first->penyetuju->name,
                    'role' => $first->penyetuju->role,
                ] : null,
                'dari_ruangan' => $first->dariRuangan ? [
                    'id' => $first->dariRuangan->id,
                    'nama_ruangan' => $first->dariRuangan->nama_ruangan,
                    'kode_ruangan' => $first->dariRuangan->kode_ruangan ?? '-',
                    'penanggung_jawab' => $first->dariRuangan->penanggung_jawab ?? null,
                ] : null,
                'ke_ruangan' => $first->keRuangan ? [
                    'id' => $first->keRuangan->id,
                    'nama_ruangan' => $first->keRuangan->nama_ruangan,
                    'kode_ruangan' => $first->keRuangan->kode_ruangan ?? '-',
                    'penanggung_jawab' => $first->keRuangan->penanggung_jawab ?? null,
                ] : null,
                'dari_program_keahlian' => $first->dariProgramKeahlian ? ($first->dariProgramKeahlian->nama_program_keahlian ?? $first->dariProgramKeahlian->nama_program) : null,
                'ke_program_keahlian' => $first->keProgramKeahlian ? ($first->keProgramKeahlian->nama_program_keahlian ?? $first->keProgramKeahlian->nama_program) : null,
                'aset' => $items->first() ? [
                    'id' => $items->first()['aset_id'],
                    'nama_aset' => $items->first()['nama_aset'],
                    'kode_aset' => $items->first()['kode_aset'],
                    'kode_barang' => $items->first()['kode_barang'],
                    'nomor_register' => $items->first()['nomor_register'],
                    'merek_tipe' => $items->first()['merek_tipe'],
                    'kondisi_barang' => $items->first()['kondisi_barang'],
                    'kategori' => $items->first()['kategori'],
                    'spesifikasi' => $items->first()['spesifikasi'],
                    'foto' => $items->first()['foto'],
                ] : null,
            ]
        ]);
    }

    public function approve($id)
    {
        $user = auth()->user();
        if (!in_array($user->role, ['waka', 'admin', 'sarpras'])) {
            abort(403, 'Akses ditolak: Anda tidak memiliki hak akses untuk menyetujui mutasi.');
        }

        $first = MutasiAset::findOrFail($id);
        $group = MutasiAset::with('aset')->where('kode_mutasi', $first->kode_mutasi)->get();

        foreach ($group as $m) {
            $m->update([
                'status' => 'selesai',
                'disetujui_oleh' => $user->id,
            ]);

            if ($m->aset) {
                $m->aset->update([
                    'ruangan_id' => $m->ke_ruangan_id,
                    'program_keahlian_id' => $m->ke_program_keahlian_id ?? $m->aset->program_keahlian_id,
                    'penanggung_jawab' => $m->penanggung_jawab_baru,
                ]);
            }
        }

        if ($first->diajukan_oleh) {
            NotifikasiService::kirim(
                $first->diajukan_oleh,
                'Mutasi Disetujui',
                "Pengajuan mutasi {$first->kode_mutasi} telah disetujui oleh {$user->name}. Aset telah resmi berpindah ruangan.",
                "/mutasi/{$first->id}",
                'success'
            );
        }

        return redirect()->route('mutasi.show', $first->id)->with('success', 'Mutasi aset berhasil disetujui dan lokasi fisik telah diperbarui.');
    }

    public function reject(Request $request, $id)
    {
        $user = auth()->user();
        if (!in_array($user->role, ['waka', 'admin', 'sarpras'])) {
            abort(403, 'Akses ditolak: Anda tidak memiliki hak akses untuk menolak mutasi.');
        }

        $first = MutasiAset::findOrFail($id);
        $group = MutasiAset::where('kode_mutasi', $first->kode_mutasi)->get();

        $catatan = $request->input('catatan', 'Pengajuan mutasi ditolak oleh Waka Sarpras.');
        foreach ($group as $m) {
            $m->update([
                'status' => 'ditolak',
                'disetujui_oleh' => $user->id,
                'catatan' => $m->catatan ? ($m->catatan . ' | Alasan Ditolak: ' . $catatan) : $catatan,
            ]);
        }

        if ($first->diajukan_oleh) {
            NotifikasiService::kirim(
                $first->diajukan_oleh,
                'Mutasi Ditolak',
                "Pengajuan mutasi {$first->kode_mutasi} ditolak. Alasan: {$catatan}",
                "/mutasi/{$first->id}",
                'danger'
            );
        }

        return redirect()->route('mutasi.show', $first->id)->with('info', 'Pengajuan mutasi berhasil ditolak.');
    }

    public function edit($id)
    {
        $mutasi = MutasiAset::with([
            'aset',
            'dariRuangan',
            'keRuangan',
            'dariProgramKeahlian',
            'keProgramKeahlian'
        ])->findOrFail($id);

        $group = MutasiAset::with(['aset', 'dariRuangan'])->where('kode_mutasi', $mutasi->kode_mutasi)->get();
        $items = $group->map(function($m) {
            return [
                'id' => $m->id,
                'nama_aset' => $m->aset ? $m->aset->nama_aset : '-',
                'kode_aset' => $m->aset ? ($m->aset->kode_aset ?? '-') : '-',
                'nomor_register' => $m->aset ? ($m->aset->nomor_register ?? '-') : '-',
                'merek_tipe' => $m->aset ? ($m->aset->merek_tipe ?? '-') : '-',
                'kondisi_barang' => $m->aset ? ($m->aset->kondisi_barang ?? 'Baik') : 'Baik',
            ];
        });

        $ruangans = Ruangan::all()->map(function($r) {
            return [
                'id' => $r->id,
                'nama_ruangan' => $r->nama_ruangan,
            ];
        });
        
        $programKeahlians = ProgramKeahlian::all()->map(function($p) {
            return [
                'id' => $p->id,
                'nama' => $p->nama_program_keahlian ?? $p->nama_program,
            ];
        });

        $gurus = \App\Models\Guru::orderBy('nama', 'asc')->get();

        return Inertia::render('Mutasi/Edit', [
            'mutasi' => [
                'id' => $mutasi->id,
                'kode_mutasi' => $mutasi->kode_mutasi,
                'aset_id' => $mutasi->aset_id,
                'ke_ruangan_id' => $mutasi->ke_ruangan_id,
                'ke_program_keahlian_id' => $mutasi->ke_program_keahlian_id,
                'penanggung_jawab_baru' => $mutasi->penanggung_jawab_baru,
                'penanggung_jawab_sebelumnya' => $mutasi->penanggung_jawab_sebelumnya,
                'tanggal_mutasi' => $mutasi->tanggal_mutasi ? $mutasi->tanggal_mutasi->format('Y-m-d') : '',
                'alasan' => $mutasi->alasan,
                'catatan' => $mutasi->catatan,
                'dari_ruangan_nama' => $mutasi->dariRuangan ? $mutasi->dariRuangan->nama_ruangan : '-',
                'total_items' => $group->count(),
                'items' => $items,
                'aset' => $mutasi->aset ? [
                    'id' => $mutasi->aset->id,
                    'kode_aset' => $mutasi->aset->kode_aset ?? '-',
                    'kode_barang' => $mutasi->aset->kode_barang ?? ($mutasi->aset->kode_aset ? preg_replace('/\.\d{4}$/', '', $mutasi->aset->kode_aset) : '-'),
                    'nomor_register' => $mutasi->aset->nomor_register ?? ($mutasi->aset->kode_aset ? substr(strrchr($mutasi->aset->kode_aset, '.'), 1) : '-'),
                    'nama_aset' => $mutasi->aset->nama_aset,
                    'merek_tipe' => $mutasi->aset->merek_tipe ?? '-',
                    'kondisi_barang' => $mutasi->aset->kondisi_barang ?? 'Baik',
                ] : null,
            ],
            'ruangans' => $ruangans,
            'programKeahlians' => $programKeahlians,
            'gurus' => $gurus,
        ]);
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'ke_ruangan_id' => 'required|exists:ruangan,id',
            'ke_program_keahlian_id' => 'nullable|exists:program_keahlian,id',
            'penanggung_jawab_baru' => 'required|string|max:255',
            'tanggal_mutasi' => 'required|date',
            'alasan' => 'required|string',
        ]);

        $mutasi = MutasiAset::findOrFail($id);
        
        // Update semua record dengan kode_mutasi sama
        $group = MutasiAset::where('kode_mutasi', $mutasi->kode_mutasi)->get();
        foreach ($group as $m) {
            $m->update([
                'ke_ruangan_id' => $request->ke_ruangan_id,
                'ke_program_keahlian_id' => $request->ke_program_keahlian_id,
                'penanggung_jawab_baru' => $request->penanggung_jawab_baru,
                'tanggal_mutasi' => $request->tanggal_mutasi,
                'alasan' => $request->alasan,
                'catatan' => $request->catatan,
            ]);

            // Jika statusnya sudah selesai, sinkronkan juga ke master aset
            if ($m->status === 'selesai' && $m->aset) {
                $m->aset->update([
                    'ruangan_id' => $request->ke_ruangan_id,
                    'program_keahlian_id' => $request->ke_program_keahlian_id ?? $m->aset->program_keahlian_id,
                    'penanggung_jawab' => $request->penanggung_jawab_baru,
                ]);
            }
        }

        return redirect()->route('mutasi.index')->with('success', 'Data mutasi aset berhasil diperbarui.');
    }

    public function exportPdf(Request $request)
    {
        $user = auth()->user();
        $query = MutasiAset::with([
            'aset.ruangan',
            'dariRuangan',
            'keRuangan',
            'dariProgramKeahlian',
            'keProgramKeahlian',
            'pengaju'
        ])->whereHas('aset', function($q) {
            $q->where(function ($sub) {
                $sub->where('jenis_aset', 'Modal')
                    ->orWhereNull('jenis_aset');
            })
            ->whereNotIn('jenis_aset', ['Barang Habis Pakai', 'habis-pakai', 'Habis Pakai']);
        });

        if ($user && $user->role === 'kaprog' && $user->program_keahlian_id) {
            $query->whereHas('aset', function($q) use ($user) {
                $q->where('program_keahlian_id', $user->program_keahlian_id);
            });
        }

        $mutasi = $query->orderBy('tanggal_mutasi', 'desc')->latest()->get();

        $pdf = Pdf::loadView('exports.mutasi-pdf', compact('mutasi'))
            ->setPaper('a4', 'landscape');

        $filename = 'Laporan-Mutasi-Aset-' . date('Ymd_His') . '.pdf';
        return $pdf->download($filename);
    }

    /**
     * Tampilkan Print Preview langsung di peramban untuk Berita Acara Serah Terima (BAST) Mutasi Aset.
     */
    public function printBast($id)
    {
        $baseMutasi = MutasiAset::with(['aset', 'dariRuangan', 'keRuangan', 'pengaju', 'penyetuju'])->findOrFail($id);

        $mutasiList = MutasiAset::with(['aset', 'dariRuangan', 'keRuangan', 'pengaju', 'penyetuju'])
            ->where('kode_mutasi', $baseMutasi->kode_mutasi)
            ->get();

        $verificationUrl = url("/verifikasi-mutasi/{$baseMutasi->kode_mutasi}");

        // QR Code Digital PJ Sebelumnya (HANYA jika sudah ditandatangani)
        $qrCodePjSebelumnya = null;
        if (!empty($baseMutasi->ttd_penanggung_jawab_sebelumnya)) {
            try {
                $qrCodePjSebelumnya = QrCodeService::generateWithLogo($verificationUrl . '?signer=pj_sebelumnya', 120, 'smk');
            } catch (\Throwable $e) {
                $qrCodePjSebelumnya = null;
            }
        }

        // QR Code Digital PJ Baru (HANYA jika sudah ditandatangani)
        $qrCodePjBaru = null;
        if (!empty($baseMutasi->ttd_penanggung_jawab_baru)) {
            try {
                $qrCodePjBaru = QrCodeService::generateWithLogo($verificationUrl . '?signer=pj_baru', 120, 'smk');
            } catch (\Throwable $e) {
                $qrCodePjBaru = null;
            }
        }

        // TTD Digital Waka Sarpras (HANYA jika mutasi SUDAH DISETUJUI / SELESAI)
        $qrCodeWaka = null;
        if ($baseMutasi->status === 'selesai') {
            try {
                $qrCodeWaka = QrCodeService::generateWakaQrHtml('mutasi', $baseMutasi->kode_mutasi, 44);
            } catch (\Throwable $e) {
                $qrCodeWaka = null;
            }
        }

        return view('exports.mutasi-bast-print', compact(
            'baseMutasi',
            'mutasiList',
            'verificationUrl',
            'qrCodePjSebelumnya',
            'qrCodePjBaru',
            'qrCodeWaka'
        ));
    }

    /**
     * Unduh berkas PDF Berita Acara Serah Terima (BAST) Mutasi Aset.
     */
    public function exportBastPdf($id)
    {
        $baseMutasi = MutasiAset::with(['aset', 'dariRuangan', 'keRuangan', 'pengaju', 'penyetuju'])->findOrFail($id);

        $mutasiList = MutasiAset::with(['aset', 'dariRuangan', 'keRuangan', 'pengaju', 'penyetuju'])
            ->where('kode_mutasi', $baseMutasi->kode_mutasi)
            ->get();

        $verificationUrl = url("/verifikasi-mutasi/{$baseMutasi->kode_mutasi}");

        // QR Code Digital PJ Sebelumnya (HANYA jika sudah ditandatangani)
        $qrCodePjSebelumnya = null;
        if (!empty($baseMutasi->ttd_penanggung_jawab_sebelumnya)) {
            try {
                $qrSvg = QrCodeService::generateWithLogo($verificationUrl . '?signer=pj_sebelumnya', 120, 'smk');
                $qrCodePjSebelumnya = '<img src="data:image/svg+xml;base64,' . base64_encode($qrSvg) . '" width="44" height="44" style="width: 44px; height: 44px; display: inline-block; vertical-align: middle;" alt="QR PJ Asal" />';
            } catch (\Throwable $e) {
                $qrCodePjSebelumnya = null;
            }
        }

        // QR Code Digital PJ Baru (HANYA jika sudah ditandatangani)
        $qrCodePjBaru = null;
        if (!empty($baseMutasi->ttd_penanggung_jawab_baru)) {
            try {
                $qrSvg = QrCodeService::generateWithLogo($verificationUrl . '?signer=pj_baru', 120, 'smk');
                $qrCodePjBaru = '<img src="data:image/svg+xml;base64,' . base64_encode($qrSvg) . '" width="44" height="44" style="width: 44px; height: 44px; display: inline-block; vertical-align: middle;" alt="QR PJ Baru" />';
            } catch (\Throwable $e) {
                $qrCodePjBaru = null;
            }
        }

        // TTD Digital Waka Sarpras (HANYA jika mutasi SUDAH DISETUJUI / SELESAI)
        $qrCodeWaka = null;
        if ($baseMutasi->status === 'selesai') {
            try {
                $qrCodeWaka = QrCodeService::generateWakaQrHtml('mutasi', $baseMutasi->kode_mutasi, 44);
            } catch (\Throwable $e) {
                $qrCodeWaka = null;
            }
        }

        $pdf = Pdf::loadView('exports.mutasi-bast-pdf', compact(
            'baseMutasi',
            'mutasiList',
            'verificationUrl',
            'qrCodePjSebelumnya',
            'qrCodePjBaru',
            'qrCodeWaka'
        ))->setPaper('a4', 'portrait');

        $cleanKode = preg_replace('/[^A-Za-z0-9_\-]/', '_', $baseMutasi->kode_mutasi);
        $filename = 'BAST-Mutasi-' . $cleanKode . '.pdf';

        return $pdf->download($filename);
    }

    /**
     * Simpan / Perbarui Tanda Tangan Digital Penanggung Jawab Mutasi Aset.
     */
    public function simpanTtd(Request $request, $id)
    {
        $request->validate([
            'tipe' => 'required|in:sebelumnya,baru',
            'ttd'  => 'nullable|string',
        ]);

        $base = MutasiAset::findOrFail($id);
        $field = $request->tipe === 'sebelumnya' ? 'ttd_penanggung_jawab_sebelumnya' : 'ttd_penanggung_jawab_baru';

        MutasiAset::where('kode_mutasi', $base->kode_mutasi)
            ->update([
                $field => $request->ttd,
            ]);

        $signerName = $request->tipe === 'sebelumnya' 
            ? ($base->penanggung_jawab_sebelumnya ?: 'Penanggung Jawab Asal') 
            : ($base->penanggung_jawab_baru ?: 'Penanggung Jawab Baru');

        return back()->with('success', "Tanda tangan digital {$signerName} berhasil disimpan.");
    }

    /**
     * Halaman Verifikasi Tanda Tangan Digital BAST Mutasi Aset (Akses Publik via Scan QR).
     */
    public function verifikasiTtd($kode)
    {
        $baseMutasi = MutasiAset::with(['aset', 'dariRuangan', 'keRuangan', 'pengaju', 'penyetuju'])
            ->where('kode_mutasi', $kode)
            ->first();

        if (!$baseMutasi && is_numeric($kode)) {
            $baseMutasi = MutasiAset::with(['aset', 'dariRuangan', 'keRuangan', 'pengaju', 'penyetuju'])->find((int)$kode);
        }

        if (!$baseMutasi) {
            abort(404, 'Data Berita Acara atau mutasi aset tidak ditemukan.');
        }

        $mutasiList = MutasiAset::with(['aset', 'dariRuangan', 'keRuangan', 'pengaju', 'penyetuju'])
            ->where('kode_mutasi', $baseMutasi->kode_mutasi)
            ->get();

        $appSetting = Pengaturan::first();

        return view('verifikasi.mutasi-ttd-digital', compact('baseMutasi', 'mutasiList', 'appSetting'));
    }

    public function destroy($id)
    {
        $mutasi = MutasiAset::findOrFail($id);
        MutasiAset::where('kode_mutasi', $mutasi->kode_mutasi)->delete();
        return redirect()->route('mutasi.index')->with('success', 'Riwayat mutasi berhasil dihapus.');
    }
}
