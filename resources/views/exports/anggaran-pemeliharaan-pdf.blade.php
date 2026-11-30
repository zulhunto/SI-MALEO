<!DOCTYPE html>
<html>
<head>
    <title>Anggaran Pemeliharaan {{ $tahun }}</title>
    <style>
        @page {
            size: a4 portrait;
            margin: 2cm 1.5cm;
        }
        body { font-family: sans-serif; font-size: 11px; }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        th, td { border: 1px solid #000; padding: 6px; text-align: left; }
        th { background-color: #f2f2f2; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .font-bold { font-weight: bold; }
        .ttd-table td { border: none !important; padding: 4px; }
    </style>
</head>
<body>
    @include('partials.kop-surat')

    <div style="text-align: center; margin-bottom: 15px;">
        <h2 style="margin: 0; font-size: 14px; text-transform: uppercase;">Laporan Anggaran Pemeliharaan</h2>
        <p style="margin: 4px 0 0; font-size: 11px; color: #475569;">Tahun Anggaran {{ $tahun }} &bull; Dicetak pada: {{ \Carbon\Carbon::now()->translatedFormat('d F Y') }}</p>
    </div>
    
    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Jenis Kegiatan</th>
                <th>Detail Kegiatan</th>
                <th class="text-right">Anggaran (Rp)</th>
                <th class="text-right">Terpakai (Rp)</th>
                <th class="text-right">Belum Terpakai (Rp)</th>
            </tr>
        </thead>
        <tbody>
            @php 
                $no = 1; 
                $grandTotalAnggaran = 0;
                $grandTotalTerpakai = 0;
                $grandTotalBelumTerpakai = 0;
            @endphp
            @foreach($data as $anggaran)
                @php
                    $jenisKegiatan = $anggaran->jenis_kegiatan === 'Lainnya' ? $anggaran->nama_kegiatan_lainnya : $anggaran->jenis_kegiatan;
                    $rowspan = $anggaran->details->count();
                    $totalAnggaran = 0;
                    $totalTerpakai = 0;
                    $totalBelumTerpakai = 0;
                @endphp
                
                @foreach($anggaran->details as $index => $detail)
                    @php
                        $belumTerpakai = $detail->anggaran - $detail->anggaran_terpakai;
                        $totalAnggaran += $detail->anggaran;
                        $totalTerpakai += $detail->anggaran_terpakai;
                        $totalBelumTerpakai += $belumTerpakai;
                        
                        $grandTotalAnggaran += $detail->anggaran;
                        $grandTotalTerpakai += $detail->anggaran_terpakai;
                        $grandTotalBelumTerpakai += $belumTerpakai;
                    @endphp
                    <tr>
                        @if($index === 0)
                            <td rowspan="{{ $rowspan }}" class="text-center">{{ $no++ }}</td>
                            <td rowspan="{{ $rowspan }}">{{ $jenisKegiatan }}</td>
                        @endif
                        <td>{{ $detail->detail_kegiatan }}</td>
                        <td class="text-right">{{ number_format($detail->anggaran, 0, ',', '.') }}</td>
                        <td class="text-right">{{ number_format($detail->anggaran_terpakai, 0, ',', '.') }}</td>
                        <td class="text-right">{{ number_format($belumTerpakai, 0, ',', '.') }}</td>
                    </tr>
                @endforeach
                <!-- Subtotal -->
                <tr style="background-color: #f9f9f9;">
                    <td colspan="3" class="text-right font-bold">Subtotal {{ $jenisKegiatan }}:</td>
                    <td class="text-right font-bold">{{ number_format($totalAnggaran, 0, ',', '.') }}</td>
                    <td class="text-right font-bold">{{ number_format($totalTerpakai, 0, ',', '.') }}</td>
                    <td class="text-right font-bold">{{ number_format($totalBelumTerpakai, 0, ',', '.') }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr class="font-bold" style="background-color: #e6e6e6;">
                <td colspan="3" class="text-right">GRAND TOTAL:</td>
                <td class="text-right">{{ number_format($grandTotalAnggaran, 0, ',', '.') }}</td>
                <td class="text-right">{{ number_format($grandTotalTerpakai, 0, ',', '.') }}</td>
                <td class="text-right">{{ number_format($grandTotalBelumTerpakai, 0, ',', '.') }}</td>
            </tr>
        </tfoot>
    </table>

    {{-- ===== BLOK TANDA TANGAN RESMI ===== --}}
    <div style="margin-top: 25px; page-break-inside: avoid;">
        <table class="ttd-table" style="width: 100%;">
            <tr>
                <td style="width: 55%;"></td>
                <td style="width: 45%; text-align: center;">
                    Gorontalo, {{ \Carbon\Carbon::now()->translatedFormat('d F Y') }}<br>
                    <strong>Waka Sarana &amp; Prasarana</strong>
                    <div style="height: 48px; margin: 4px auto; text-align: center;">
                        {!! \App\Services\QrCodeService::generateWakaQrHtml('anggaran-pemeliharaan') !!}
                    </div>
                    <strong><u>Sendy Trias Nugraha, S.Kom</u></strong><br>
                    NIP. 198301042015021001
                </td>
            </tr>
        </table>
    </div>
</body>
</html>
