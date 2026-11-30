<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Rekapitulasi Barang Habis Pakai</title>
    <style>
        @page {
            size: a4 landscape;
            margin: 1.2cm 1.0cm 1.2cm 1.0cm;
        }
        * {
            box-sizing: border-box;
        }
        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            font-size: 10px;
            color: #1e293b;
            line-height: 1.35;
            margin: 0;
            padding: 0;
        }
        .header-container {
            text-align: center;
            border-bottom: 2px solid #0f172a;
            padding-bottom: 8px;
            margin-bottom: 12px;
        }
        .header-title {
            font-size: 14px;
            font-weight: bold;
            color: #0f172a;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            margin: 0 0 3px 0;
        }
        .header-subtitle {
            font-size: 11px;
            font-weight: 600;
            color: #475569;
            margin: 0 0 3px 0;
        }
        .header-meta {
            font-size: 9px;
            color: #64748b;
            margin: 0;
        }
        table {
            width: 100%;
            table-layout: fixed;
            border-collapse: collapse;
            margin-top: 8px;
            page-break-inside: auto;
        }
        tr {
            page-break-inside: avoid;
            page-break-after: auto;
        }
        th, td {
            border: 1px solid #64748b;
            padding: 5px 6px;
            vertical-align: top;
            word-wrap: break-word;
        }
        th {
            background-color: #f1f5f9;
            color: #0f172a;
            font-size: 9px;
            font-weight: bold;
            text-align: center;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            vertical-align: middle;
        }
        td.text-center {
            text-align: center;
        }
        td.text-right {
            text-align: right;
        }
        .ttd-table td {
            border: none !important;
            padding: 4px;
        }
        .riwayat-entry {
            font-size: 8.5px;
            line-height: 1.35;
            padding: 1px 0;
            border-bottom: 1px dotted #e2e8f0;
        }
        .riwayat-entry:last-child {
            border-bottom: none;
        }
    </style>
</head>
<body>
    @include('partials.kop-surat', ['landscape' => true])

    @php
        $namaBulan = $bulan ? \Carbon\Carbon::create()->month((int)$bulan)->translatedFormat('F') : null;
        $totalUnit = $rekapBarang ? $rekapBarang->sum('total_kuantitas') : 0;
        $totalNilai = $rekapBarang ? $rekapBarang->sum('total_nilai') : 0;
    @endphp

    <div class="header-container">
        <h1 class="header-title">LAPORAN REKAPITULASI BARANG HABIS PAKAI</h1>
        <div class="header-subtitle">
            @if($namaBulan)
                Periode: Bulan {{ $namaBulan }} Tahun {{ $tahun ?: date('Y') }}
            @elseif($tahun)
                Periode: Tahun {{ $tahun }}
            @else
                Periode: Seluruh Riwayat Laporan
            @endif
        </div>
        <div class="header-meta">
            {{ $appSetting->nama_sistem ?? 'Sistem Informasi Manajemen Aset, Layanan, dan Evaluasi Operasional (SI MALEO)' }} &bull; Tanggal Cetak: {{ \Carbon\Carbon::now()->translatedFormat('d F Y') }}
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width: 4%;">NO</th>
                <th style="width: 20%; text-align: left;">NAMA BARANG PERSEDIAAN</th>
                <th style="width: 10%;">KATEGORI</th>
                <th style="width: 7%;">SATUAN</th>
                <th style="width: 12%;">KEMASAN PENGADAAN</th>
                <th style="width: 22%; text-align: left;">RINCIAN TGL &amp; JUMLAH MASUK</th>
                <th style="width: 9%; text-align: right;">TOTAL MASUK</th>
                <th style="width: 9%; text-align: right;">TOTAL NILAI</th>
                <th style="width: 7%; text-align: right;">SISA STOK SAAT INI</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rekapBarang as $index => $item)
                <tr>
                    <td class="text-center" style="font-weight: bold; vertical-align: middle;">{{ $index + 1 }}</td>
                    <td>
                        <strong style="color: #0f172a; font-size: 10px;">{{ $item['nama_barang'] }}</strong>
                    </td>
                    <td class="text-center">{{ $item['kategori'] }}</td>
                    <td class="text-center">{{ $item['satuan'] }}</td>
                    <td class="text-center">
                        @if($item['satuan_kemasan'] && $item['isi_per_kemasan'] > 1)
                            {{ $item['satuan_kemasan'] }} <br><span style="font-size: 8px; color: #64748b;">(@ {{ $item['isi_per_kemasan'] }} {{ $item['satuan'] }})</span>
                        @else
                            {{ $item['satuan'] }}
                        @endif
                    </td>
                    <td>
                        @if(!empty($item['riwayat_masuk']) && count($item['riwayat_masuk']) > 0)
                            @foreach($item['riwayat_masuk'] as $rw)
                                <div class="riwayat-entry">
                                    <span style="color: #475569; font-weight: 600;">{{ $rw['tanggal'] }}:</span>
                                    <strong style="color: #15803d;">+{{ number_format((int)($rw['jumlah'] ?? 0), 0, ',', '.') }} {{ $rw['satuan'] }}</strong>
                                    @if(!empty($rw['kemasan']))
                                        <span style="color: #64748b; font-size: 8px;">({{ $rw['kemasan'] }})</span>
                                    @endif
                                </div>
                            @endforeach
                        @else
                            <span style="color: #94a3b8; font-style: italic;">-</span>
                        @endif
                    </td>
                    <td class="text-right" style="font-weight: bold; color: #15803d; vertical-align: middle;">
                        +{{ number_format((int)($item['total_kuantitas'] ?? 0), 0, ',', '.') }} {{ $item['satuan'] }}
                    </td>
                    <td class="text-right" style="font-weight: bold; vertical-align: middle;">
                        Rp {{ number_format((float)($item['total_nilai'] ?? 0), 0, ',', '.') }}
                    </td>
                    <td class="text-right" style="font-weight: bold; color: #0284c7; vertical-align: middle;">
                        {{ number_format((int)($item['stok_sekarang'] ?? 0), 0, ',', '.') }} {{ $item['satuan'] }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" class="text-center" style="padding: 20px; color: #64748b; font-style: italic;">
                        Tidak ada data penerimaan persediaan barang habis pakai pada periode ini.
                    </td>
                </tr>
            @endforelse
        </tbody>
        @if($rekapBarang && $rekapBarang->count() > 0)
            <tfoot>
                <tr style="background-color: #f8fafc; font-weight: bold;">
                    <td colspan="6" class="text-right" style="padding: 6px;">TOTAL KESELURUHAN ({{ $rekapBarang->count() }} JENIS BARANG):</td>
                    <td class="text-right" style="padding: 6px; color: #15803d;">
                        +{{ number_format($totalUnit, 0, ',', '.') }} Unit
                    </td>
                    <td class="text-right" style="padding: 6px; color: #0f172a;">
                        Rp {{ number_format($totalNilai, 0, ',', '.') }}
                    </td>
                    <td class="text-center">-</td>
                </tr>
            </tfoot>
        @endif
    </table>

    {{-- ===== BLOK TANDA TANGAN RESMI ===== --}}
    <div style="margin-top: 24px; page-break-inside: avoid;">
        <table class="ttd-table" style="width: 100%;">
            <tr>
                <td style="width: 60%;"></td>
                <td style="width: 40%; text-align: center;">
                    Gorontalo, {{ \Carbon\Carbon::now()->translatedFormat('d F Y') }}<br>
                    <strong>Waka Sarana &amp; Prasarana</strong>
                    <div style="height: 48px; margin: 4px auto; text-align: center;">
                        {!! \App\Services\QrCodeService::generateWakaQrHtml('penerimaan-bhp') !!}
                    </div>
                    <strong><u>Sendy Trias Nugraha, S.Kom</u></strong><br>
                    NIP. 198301042015021001
                </td>
            </tr>
        </table>
    </div>
</body>
</html>
