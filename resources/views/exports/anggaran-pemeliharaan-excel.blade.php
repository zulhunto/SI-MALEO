<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
</head>
<body>
    <table>
        <thead>
            <tr>
                <th colspan="6" style="font-weight: bold; font-size: 14pt; text-align: center;">
                    LAPORAN ANGGARAN PEMELIHARAAN
                </th>
            </tr>
            <tr>
                <th colspan="6" style="font-size: 11pt; text-align: center;">
                    Tahun Anggaran {{ $tahun }} - SMK NEGERI 1 GORONTALO
                </th>
            </tr>
            <tr>
                <th colspan="6"></th>
            </tr>
            <tr style="background-color: #f1f5f9; font-weight: bold; text-align: center;">
                <th style="border: 1px solid #000; text-align: center; vertical-align: middle;">No</th>
                <th style="border: 1px solid #000; text-align: center; vertical-align: middle;">Jenis Kegiatan</th>
                <th style="border: 1px solid #000; text-align: center; vertical-align: middle;">Detail Kegiatan</th>
                <th style="border: 1px solid #000; text-align: center; vertical-align: middle;">Anggaran (Rp)</th>
                <th style="border: 1px solid #000; text-align: center; vertical-align: middle;">Terpakai (Rp)</th>
                <th style="border: 1px solid #000; text-align: center; vertical-align: middle;">Belum Terpakai (Rp)</th>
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
                @endphp
                @foreach($anggaran->details as $index => $detail)
                    @php
                        $belumTerpakai = $detail->anggaran - $detail->anggaran_terpakai;
                        $grandTotalAnggaran += $detail->anggaran;
                        $grandTotalTerpakai += $detail->anggaran_terpakai;
                        $grandTotalBelumTerpakai += $belumTerpakai;
                    @endphp
                    <tr>
                        <td style="border: 1px solid #000; text-align: center;">{{ $index === 0 ? $no++ : '' }}</td>
                        <td style="border: 1px solid #000;">{{ $index === 0 ? $jenisKegiatan : '' }}</td>
                        <td style="border: 1px solid #000;">{{ $detail->detail_kegiatan }}</td>
                        <td style="border: 1px solid #000; text-align: right;">{{ $detail->anggaran }}</td>
                        <td style="border: 1px solid #000; text-align: right;">{{ $detail->anggaran_terpakai }}</td>
                        <td style="border: 1px solid #000; text-align: right;">{{ $belumTerpakai }}</td>
                    </tr>
                @endforeach
            @endforeach
        </tbody>
        <tfoot>
            <tr style="background-color: #e2e8f0; font-weight: bold;">
                <td colspan="3" style="border: 1px solid #000; text-align: right; font-weight: bold;">
                    GRAND TOTAL:
                </td>
                <td style="border: 1px solid #000; text-align: right; font-weight: bold;">{{ $grandTotalAnggaran }}</td>
                <td style="border: 1px solid #000; text-align: right; font-weight: bold;">{{ $grandTotalTerpakai }}</td>
                <td style="border: 1px solid #000; text-align: right; font-weight: bold;">{{ $grandTotalBelumTerpakai }}</td>
            </tr>
            <tr>
                <td colspan="6"></td>
            </tr>
            <tr>
                <td colspan="6"></td>
            </tr>
            <!-- Blok Tanda Tangan Resmi -->
            <tr>
                <td colspan="3"></td>
                <td colspan="3" style="text-align: center;">Gorontalo, {{ \Carbon\Carbon::now()->translatedFormat('d F Y') }}</td>
            </tr>
            <tr>
                <td colspan="3"></td>
                <td colspan="3" style="text-align: center; font-weight: bold;">Waka Sarana &amp; Prasarana</td>
            </tr>
            <tr>
                <td colspan="3"></td>
                <td colspan="3" style="text-align: center; height: 55px; vertical-align: middle;">
                    <img src="{{ public_path('ttd waka sarpras/ttd sendy trias nugraha_wakasarpras.png') }}" width="110" height="50" />
                </td>
            </tr>
            <tr>
                <td colspan="3"></td>
                <td colspan="3" style="text-align: center; font-weight: bold; text-decoration: underline;">
                    Sendy Trias Nugraha, S.Kom
                </td>
            </tr>
            <tr>
                <td colspan="3"></td>
                <td colspan="3" style="text-align: center;">NIP. 198301042015021001</td>
            </tr>
        </tfoot>
    </table>
</body>
</html>
