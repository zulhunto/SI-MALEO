<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Buku Catatan Pengeluaran Barang Habis Pakai</title>
    <style>
        @page {
            size: a4 landscape;
            margin: 1.5cm 1.2cm 1.5cm 1.2cm;
        }
        * {
            box-sizing: border-box;
        }
        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            font-size: 11px;
            color: #1e293b;
            line-height: 1.3;
            margin: 0;
            padding: 0;
        }
        .header-container {
            text-align: center;
            border-bottom: 2px solid #0f172a;
            padding-bottom: 10px;
            margin-bottom: 16px;
        }
        .header-title {
            font-size: 16px;
            font-weight: bold;
            color: #0f172a;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            margin: 0 0 4px 0;
        }
        .header-subtitle {
            font-size: 12px;
            font-weight: 600;
            color: #475569;
            margin: 0 0 4px 0;
        }
        .header-meta {
            font-size: 10px;
            color: #64748b;
            margin: 0;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
            page-break-inside: auto;
        }
        tr {
            page-break-inside: avoid;
            page-break-after: auto;
        }
        th, td {
            border: 1px solid #64748b;
            padding: 7px 8px;
            vertical-align: middle;
        }
        th {
            background-color: #f1f5f9;
            color: #0f172a;
            font-size: 10.5px;
            font-weight: bold;
            text-align: center;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }
        td.text-center {
            text-align: center;
        }
        td.text-right {
            text-align: right;
        }
        .ttd-box {
            height: 38px;
            text-align: center;
            vertical-align: bottom;
            font-size: 9px;
            color: #94a3b8;
            border-bottom: 1px dotted #cbd5e1;
        }
        .footer-summary {
            margin-top: 12px;
            font-size: 10.5px;
            color: #334155;
        }
        .ttd-table td {
            border: none !important;
            padding: 4px;
        }
    </style>
</head>
<body>
    @include('partials.kop-surat', ['landscape' => true])

    @php
        $namaBulan = $bulan ? \Carbon\Carbon::create()->month((int)$bulan)->translatedFormat('F') : null;
    @endphp

    <div class="header-container">
        <h1 class="header-title">BUKU CATATAN PENGELUARAN BARANG HABIS PAKAI (BHP)</h1>
        <div class="header-subtitle">
            @if($namaBulan)
                Periode: Bulan {{ $namaBulan }} Tahun {{ $tahun }}
            @else
                Periode: Tahun {{ $tahun }}
            @endif
        </div>
        <div class="header-meta">
            {{ $appSetting->nama_sistem ?? 'Sistem Inventaris & Sarana Prasarana' }} &bull; Tanggal Cetak: {{ \Carbon\Carbon::now()->translatedFormat('d F Y') }}
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width: 5%;">NO</th>
                <th style="width: 12%;">TGL KELUAR</th>
                <th style="width: 25%;">NAMA & KODE BARANG</th>
                <th style="width: 11%;">JUMLAH</th>
                <th style="width: 17%;">PENERIMA</th>
                <th style="width: 14%;">TTD PENERIMA</th>
                <th style="width: 16%;">KETERANGAN</th>
            </tr>
        </thead>
        <tbody>
            @forelse($pengeluaran as $index => $item)
                @php
                    $tgl = \Carbon\Carbon::parse($item->tanggal_keluar)->translatedFormat('d/m/Y');
                    $namaBarang = $item->aset->nama_aset ?? '-';
                    $kodeBarang = $item->aset->kode_barang ?? $item->aset->kode_aset ?? null;
                    $satuan = $item->satuan ?? ($item->aset->satuan ?? 'Pcs');
                @endphp
                <tr>
                    <td class="text-center" style="font-weight: bold;">{{ $item->no_urut ?? ($index + 1) }}</td>
                    <td class="text-center">{{ $tgl }}</td>
                    <td>
                        <strong style="color: #0f172a;">{{ $namaBarang }}</strong>
                        @if($kodeBarang)
                            <br><span style="font-size: 9.5px; color: #64748b;">Kode: {{ $kodeBarang }}</span>
                        @endif
                    </td>
                    <td class="text-center" style="font-weight: 600;">
                        {{ $item->jumlah }} {{ $satuan }}
                    </td>
                    <td>
                        <strong>{{ $item->penerima }}</strong>
                    </td>
                    <td class="text-center" style="vertical-align: middle;">
                        @if(!empty($item->ttd_penerima))
                            <img src="{{ $item->ttd_penerima }}" style="max-height: 30px; max-width: 70px; object-fit: contain;" alt="TTD" />
                        @else
                            <div class="ttd-box">
                                ( ................................... )
                            </div>
                        @endif
                    </td>
                    <td style="font-size: 10px; color: #475569;">
                        {{ $item->keterangan ?: '-' }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="text-center" style="padding: 24px; color: #64748b; font-style: italic;">
                        Tidak ada catatan pengeluaran barang habis pakai pada periode ini.
                    </td>
                </tr>
            @endforelse
        </tbody>
        @if($pengeluaran->count() > 0)
            <tfoot>
                <tr style="background-color: #f8fafc; font-weight: bold;">
                    <td colspan="3" class="text-right" style="padding: 8px;">TOTAL PENGELUARAN TERCATAT:</td>
                    <td class="text-center" style="padding: 8px; color: #15803d;">
                        {{ $pengeluaran->sum('jumlah') }} Unit/Pcs
                    </td>
                    <td colspan="3" style="padding: 8px; font-size: 10px; color: #64748b;">
                        {{ $pengeluaran->count() }} transaksi pengeluaran
                    </td>
                </tr>
            </tfoot>
        @endif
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
                        {!! \App\Services\QrCodeService::generateWakaQrHtml('pengeluaran-bhp') !!}
                    </div>
                    <strong><u>Sendy Trias Nugraha, S.Kom</u></strong><br>
                    NIP. 198301042015021001
                </td>
            </tr>
        </table>
    </div>
</body>
</html>
