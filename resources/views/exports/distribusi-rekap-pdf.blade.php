<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Laporan Riwayat Distribusi Aset</title>
    <style>
        @page {
            size: a4 landscape;
            margin: 1.5cm 1.2cm;
        }
        body { font-family: sans-serif; font-size: 11px; color: #111; }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        th, td { border: 1px solid #333; padding: 6px; text-align: left; }
        th { background-color: #f1f5f9; font-size: 10.5px; }
        .header { text-align: center; margin-bottom: 20px; }
        .ttd-table td { border: none !important; padding: 4px; }
    </style>
</head>
<body>
    @include('partials.kop-surat', ['landscape' => true])

    <div class="header">
        <h2 style="margin: 0; font-size: 14px; text-transform: uppercase;">Laporan Riwayat Distribusi Aset</h2>
        <p style="margin: 4px 0 0; color: #475569;">Sistem Informasi Manajemen Aset SI MALEO &bull; Tanggal Cetak: {{ \Carbon\Carbon::now()->translatedFormat('d F Y H:i') }} WITA</p>
    </div>
    
    <table>
        <thead>
            <tr>
                <th style="width: 25px; text-align: center;">No</th>
                <th style="width: 120px;">Kode Distribusi</th>
                <th style="width: 75px;">Tanggal</th>
                <th>Nama Aset &amp; Kode</th>
                <th>Ruangan Tujuan</th>
                <th style="width: 55px; text-align: center;">Jumlah</th>
                <th>Penerima (Pihak Kedua)</th>
                <th>Dicatat Oleh</th>
            </tr>
        </thead>
        <tbody>
            @forelse($distribusiList as $index => $item)
            <tr>
                <td style="text-align: center;">{{ $index + 1 }}</td>
                <td style="font-family: monospace; font-weight: bold;">{{ $item->kode_distribusi }}</td>
                <td>{{ $item->tanggal_distribusi ? \Carbon\Carbon::parse($item->tanggal_distribusi)->format('d/m/Y') : '-' }}</td>
                <td>
                    <strong>{{ $item->aset->nama_aset ?? '(Aset Dihapus)' }}</strong><br>
                    <small style="color: #475569; font-family: monospace;">{{ $item->aset->kode_aset ?? '-' }}</small>
                </td>
                <td>
                    <strong>{{ $item->keRuangan->nama_ruangan ?? '-' }}</strong>
                </td>
                <td style="text-align: center; font-weight: bold;">{{ $item->jumlah }}</td>
                <td>
                    <strong>{{ $item->nama_pihak_kedua }}</strong><br>
                    <small style="color: #475569;">{{ $item->jabatan_pihak_kedua }}</small>
                </td>
                <td>
                    {{ $item->dicatatOleh->name ?? '-' }}
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="8" style="text-align: center; padding: 20px; color: #64748b;">
                    Tidak ada data riwayat distribusi aset.
                </td>
            </tr>
            @endforelse
        </tbody>
    </table>

    {{-- ===== BLOK TANDA TANGAN RESMI ===== --}}
    <div style="margin-top: 25px; page-break-inside: avoid;">
        <table class="ttd-table" style="width: 100%;">
            <tr>
                <td style="width: 60%;"></td>
                <td style="width: 40%; text-align: center;">
                    Gorontalo, {{ \Carbon\Carbon::now()->translatedFormat('d F Y') }}<br>
                    <strong>Waka Sarana &amp; Prasarana</strong>
                    <div style="height: 48px; margin: 4px auto; text-align: center;">
                        {!! \App\Services\QrCodeService::generateWakaQrHtml('rekap-distribusi') !!}
                    </div>
                    <strong><u>Sendy Trias Nugraha, S.Kom</u></strong><br>
                    NIP. 198301042015021001
                </td>
            </tr>
        </table>
    </div>
</body>
</html>

