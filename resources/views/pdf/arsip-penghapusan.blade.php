<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Laporan Arsip Penghapusan Aset</title>
    <style>
        @page {
            size: a4 landscape;
            margin: 1.5cm 1.2cm;
        }
        body { 
            font-family: sans-serif; 
            font-size: 11px; 
            color: #111; 
            line-height: 1.25; 
        }
        table { 
            width: 100%; 
            border-collapse: collapse; 
            margin-top: 15px; 
        }
        th, td { 
            border: 1px solid #333; 
            padding: 6px 7px; 
            text-align: left; 
            vertical-align: middle; 
        }
        th { 
            background-color: #f1f5f9; 
            font-size: 10px; 
            font-weight: bold; 
            text-align: center; 
        }
        .header { 
            text-align: center; 
            margin-bottom: 18px; 
        }
        .ttd-table td { 
            border: none !important; 
            padding: 4px; 
        }
    </style>
</head>
<body>
    @include('partials.kop-surat', ['landscape' => true])

    <div class="header">
        <h2 style="margin: 0; font-size: 14px; text-transform: uppercase; letter-spacing: 0.5px;">
            Laporan Arsip Penghapusan Aset
        </h2>
        <p style="margin: 4px 0 0; color: #475569; font-size: 11px;">
            Sistem Informasi Manajemen Aset SI MALEO &bull; Tanggal Cetak: {{ \Carbon\Carbon::now()->translatedFormat('d F Y H:i') }} WITA
        </p>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width: 28px;">No</th>
                <th style="width: 120px;">Kode Aset</th>
                <th>Nama Barang &amp; Merk/Tipe</th>
                <th style="width: 85px;">Kategori</th>
                <th style="width: 115px;">Ruangan Terakhir</th>
                <th style="width: 95px; text-align: right;">Nilai Aset</th>
                <th style="width: 80px; text-align: center;">Tgl Dihapus</th>
                <th>Alasan Penghapusan</th>
                <th style="width: 110px;">Diproses Oleh</th>
            </tr>
        </thead>
        <tbody>
            @forelse($arsip as $index => $item)
            @php
                $aset = $item->aset;
                $nilaiAset = (float)($aset?->nilai_perolehan ?: ($aset?->harga_satuan_perolehan ?: ($aset?->harga_perolehan ?: 0)));
            @endphp
            <tr>
                <td style="text-align: center;">{{ $index + 1 }}</td>
                <td style="font-family: monospace; font-weight: bold; font-size: 10.5px;">{{ $aset?->kode_aset ?? '-' }}</td>
                <td>
                    <strong>{{ $aset?->nama_aset ?? '(Aset Dihapus)' }}</strong>
                    @if($aset?->merek_tipe && $aset?->merek_tipe !== '-')
                        <div style="font-size: 10px; color: #475569;">{{ $aset->merek_tipe }}</div>
                    @endif
                </td>
                <td>{{ $aset?->kategori ?? '-' }}</td>
                <td>{{ $aset?->ruangan?->nama_ruangan ?? 'Gudang / Tidak ada' }}</td>
                <td style="text-align: right; font-family: monospace; font-size: 10.5px;">
                    {{ $nilaiAset > 0 ? 'Rp ' . number_format($nilaiAset, 0, ',', '.') : '-' }}
                </td>
                <td style="text-align: center; font-size: 10px;">
                    {{ $item->tanggal_persetujuan ? \Carbon\Carbon::parse($item->tanggal_persetujuan)->format('d/m/Y') : ($item->created_at ? $item->created_at->format('d/m/Y') : '-') }}
                </td>
                <td>
                    <div style="font-size: 10.5px;">{{ $item->alasan }}</div>
                    @if($item->keterangan_waka && !in_array($item->keterangan_waka, ['Disetujui', 'Penghapusan diproses langsung oleh Waka Sarpras.']))
                        <div style="font-size: 9.5px; color: #64748b; font-style: italic;">Catatan: {{ $item->keterangan_waka }}</div>
                    @endif
                </td>
                <td>
                    <strong>{{ $item->waka->name ?? 'Waka Sarpras' }}</strong>
                    @if($item->user && $item->user->id !== $item->waka_id)
                        <div style="font-size: 9.5px; color: #64748b;">Pengusul: {{ $item->user->name }}</div>
                    @endif
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="9" style="text-align: center; padding: 25px; color: #64748b;">
                    Belum ada data arsip penghapusan aset.
                </td>
            </tr>
            @endforelse
        </tbody>
        @if(count($arsip) > 0)
        <tfoot>
            <tr style="background-color: #f8fafc; font-weight: bold;">
                <td colspan="5" style="text-align: right; padding: 7px 10px; font-size: 10.5px;">
                    TOTAL NILAI ASET DIHAPUSKAN:
                </td>
                <td style="text-align: right; padding: 7px 8px; font-family: monospace; font-size: 10.5px;">
                    Rp {{ number_format($totalNilai ?? 0, 0, ',', '.') }}
                </td>
                <td colspan="3" style="text-align: center; font-size: 10px;">
                    {{ count($arsip) }} Unit Aset Dihapuskan
                </td>
            </tr>
        </tfoot>
        @endif
    </table>

    {{-- ===== BLOK TANDA TANGAN RESMI WAKA SARPRAS ===== --}}
    <div style="margin-top: 25px; page-break-inside: avoid;">
        <table class="ttd-table" style="width: 100%;">
            <tr>
                <td style="width: 60%;"></td>
                <td style="width: 40%; text-align: center;">
                    Gorontalo, {{ \Carbon\Carbon::now()->translatedFormat('d F Y') }}<br>
                    <strong>Mengetahui &amp; Menyetujui,<br>Wakil Kepala Sekolah Bidang Sarana &amp; Prasarana</strong>
                    <div style="height: 48px; margin: 4px auto; text-align: center;">
                        {!! \App\Services\QrCodeService::generateWakaQrHtml('penghapusan') !!}
                    </div>
                    <strong><u>Sendy Trias Nugraha, S.Kom</u></strong><br>
                    NIP. 198301042015021001
                </td>
            </tr>
        </table>
    </div>
</body>
</html>
