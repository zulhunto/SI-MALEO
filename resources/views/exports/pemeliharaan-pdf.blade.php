<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Laporan Pemeliharaan Aset</title>
    <style>
        @page {
            size: a4 landscape;
            margin: 1.5cm 1.2cm;
        }
        body { font-family: sans-serif; font-size: 11px; }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        th, td { border: 1px solid #333; padding: 6px; text-align: left; }
        th { background-color: #f1f5f9; }
        .header { text-align: center; margin-bottom: 20px; }
        .ttd-table td { border: none !important; padding: 4px; }
    </style>
</head>
<body>
    @include('partials.kop-surat', ['landscape' => true])

    <div class="header">
        <h2 style="margin: 0; font-size: 14px; text-transform: uppercase;">Laporan Pemeliharaan Aset</h2>
        <p style="margin: 4px 0 0; color: #475569;">Sistem Manajemen Aset MALEO &bull; Tanggal Cetak: {{ \Carbon\Carbon::now()->translatedFormat('d F Y H:i') }} WITA</p>
    </div>
    
    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Tanggal</th>
                <th>Kode Aset</th>
                <th>Nama Aset</th>
                <th>Kategori</th>
                <th>Jenis Pemeliharaan</th>
                <th>Teknisi</th>
                <th>Biaya (Rp)</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @php
                $statusMap = ['terjadwal' => 'Terjadwal', 'proses' => 'Proses', 'selesai' => 'Selesai'];
                $jenisMap = ['perbaikan' => 'Perbaikan', 'servis_rutin' => 'Servis Rutin', 'inspeksi' => 'Inspeksi'];
            @endphp
            @foreach($pemeliharaan as $index => $item)
            <tr>
                <td>{{ $index + 1 }}</td>
                <td>{{ $item->tanggal_mulai ? \Carbon\Carbon::parse($item->tanggal_mulai)->format('d/m/Y') : '-' }}</td>
                <td>{{ $item->target_tipe === 'ruangan' ? ($item->ruangan->kode_ruangan ?? '-') : ($item->aset->kode_aset ?? '-') }}</td>
                <td>{{ $item->target_tipe === 'ruangan' ? ($item->ruangan->nama_ruangan ?? '-') : ($item->aset->nama_aset ?? '-') }}</td>
                <td>{{ $item->target_tipe === 'ruangan' ? 'Ruangan' : ($item->aset->kategori ?? '-') }}</td>
                <td>{{ $jenisMap[$item->jenis_pemeliharaan] ?? $item->jenis_pemeliharaan }}</td>
                <td>{{ $item->teknisi ?? 'Teknisi Internal' }}</td>
                <td>{{ number_format($item->biaya ?? 0, 0, ',', '.') }}</td>
                <td>{{ $statusMap[$item->status] ?? 'Terjadwal' }}</td>
            </tr>
            @endforeach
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
                        {!! \App\Services\QrCodeService::generateWakaQrHtml('pemeliharaan') !!}
                    </div>
                    <strong><u>Sendy Trias Nugraha, S.Kom</u></strong><br>
                    NIP. 198301042015021001
                </td>
            </tr>
        </table>
    </div>
</body>
</html>
