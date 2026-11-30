<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
</head>
<body>
    @php
        $tahunAnggaran = is_object($periode) ? ($periode->tahun_anggaran ?? '-') : (is_array($periode) ? ($periode['tahun_anggaran'] ?? '-') : $periode);
        $namaPeriode = is_object($periode) ? ($periode->nama_periode ?? '-') : (is_array($periode) ? ($periode['nama_periode'] ?? '-') : '-');
    @endphp
    <table>
        <thead>
            <tr>
                <th colspan="12" style="font-weight: bold; font-size: 14pt; text-align: center;">
                    LEMBAR KERTAS KERJA RENCANA KERJA DAN ANGGARAN (RKA)
                </th>
            </tr>
            <tr>
                <th colspan="12" style="font-size: 11pt; text-align: center;">
                    Rincian Anggaran Belanja Langsung Berdasarkan Program dan Kegiatan - Tahun Anggaran {{ $tahunAnggaran }}
                </th>
            </tr>
            <tr>
                <th colspan="12"></th>
            </tr>
            <tr>
                <th colspan="2" style="font-weight: bold;">UNIT KERJA:</th>
                <th colspan="4">{{ $unitName }}</th>
                <th colspan="2" style="font-weight: bold;">SISTEM:</th>
                <th colspan="4">SI MALEO</th>
            </tr>
            <tr>
                <th colspan="2" style="font-weight: bold;">PERIODE:</th>
                <th colspan="4">{{ $namaPeriode }}</th>
                <th colspan="2" style="font-weight: bold;">TAHUN ANGGARAN:</th>
                <th colspan="4">{{ $tahunAnggaran }}</th>
            </tr>
            <tr>
                <th colspan="12"></th>
            </tr>
            <tr style="background-color: #f1f5f9; font-weight: bold; text-align: center;">
                <th rowspan="2" style="border: 1px solid #000; text-align: center; vertical-align: middle;">Kode Rekening</th>
                <th colspan="3" style="border: 1px solid #000; text-align: center; vertical-align: middle;">Kodefikasi</th>
                <th rowspan="2" style="border: 1px solid #000; text-align: center; vertical-align: middle;">Uraian &amp; Spesifikasi</th>
                <th rowspan="2" style="border: 1px solid #000; text-align: center; vertical-align: middle;">Lokasi Kegiatan</th>
                <th rowspan="2" style="border: 1px solid #000; text-align: center; vertical-align: middle;">Target Kinerja</th>
                <th colspan="2" style="border: 1px solid #000; text-align: center; vertical-align: middle; background-color: #e2e8f0;">Disetujui Waka</th>
                <th colspan="3" style="border: 1px solid #000; text-align: center; vertical-align: middle;">Jumlah Tahun {{ $tahunAnggaran }} (Rp)</th>
            </tr>
            <tr style="background-color: #f1f5f9; font-weight: bold; text-align: center;">
                <th style="border: 1px solid #000; text-align: center;">Prog</th>
                <th style="border: 1px solid #000; text-align: center;">Sub</th>
                <th style="border: 1px solid #000; text-align: center;">Keg</th>
                <th style="border: 1px solid #000; text-align: center; background-color: #e2e8f0;">Harga Satuan</th>
                <th style="border: 1px solid #000; text-align: center; background-color: #e2e8f0;">Total Usulan</th>
                <th style="border: 1px solid #000; text-align: center;">Barang &amp; Jasa</th>
                <th style="border: 1px solid #000; text-align: center;">Modal</th>
                <th style="border: 1px solid #000; text-align: center;">Jumlah</th>
            </tr>
            <tr style="background-color: #f8fafc; font-size: 9pt; text-align: center;">
                <th style="border: 1px solid #000; text-align: center;">0</th>
                <th style="border: 1px solid #000; text-align: center;">1</th>
                <th style="border: 1px solid #000; text-align: center;">2</th>
                <th style="border: 1px solid #000; text-align: center;">3</th>
                <th style="border: 1px solid #000; text-align: center;">4</th>
                <th style="border: 1px solid #000; text-align: center;">5</th>
                <th style="border: 1px solid #000; text-align: center;">6</th>
                <th style="border: 1px solid #000; text-align: center; background-color: #e2e8f0;">7</th>
                <th style="border: 1px solid #000; text-align: center; background-color: #e2e8f0;">8 = 6 x 7</th>
                <th style="border: 1px solid #000; text-align: center;">9</th>
                <th style="border: 1px solid #000; text-align: center;">10</th>
                <th style="border: 1px solid #000; text-align: center;">11 = 9 + 10</th>
            </tr>
        </thead>
        <tbody>
            @php
                $grandTotalWaka = 0;
                $grandTotalBarangJasa = 0;
                $grandTotalModal = 0;
                $grandTotalJumlah = 0;
            @endphp

            @foreach($programs as $pIndex => $program)
                @php
                    $progTotalWaka = $program->items->sum('total_harga');
                    $progBarangJasa = $program->items->sum('anggaran_barang_jasa');
                    $progModal = $program->items->sum('anggaran_modal');
                    $progJumlah = $progBarangJasa + $progModal;

                    $grandTotalWaka += $progTotalWaka;
                    $grandTotalBarangJasa += $progBarangJasa;
                    $grandTotalModal += $progModal;
                    $grandTotalJumlah += $progJumlah;
                @endphp

                <!-- Baris Program -->
                <tr style="background-color: #f8fafc; font-weight: bold;">
                    <td style="border: 1px solid #000; text-align: center;">5.1.02</td>
                    <td style="border: 1px solid #000; text-align: center;">{{ str_pad($pIndex + 1, 2, '0', STR_PAD_LEFT) }}.</td>
                    <td style="border: 1px solid #000;"></td>
                    <td style="border: 1px solid #000;"></td>
                    <td colspan="3" style="border: 1px solid #000; font-weight: bold;">
                        PROGRAM: {{ $program->kategori_label ?? '' }} - {{ $program->nama_program }}
                    </td>
                    <td style="border: 1px solid #000; background-color: #f1f5f9;"></td>
                    <td style="border: 1px solid #000; text-align: right; background-color: #f1f5f9; font-weight: bold;">
                        {{ $progTotalWaka }}
                    </td>
                    <td style="border: 1px solid #000; text-align: right; font-weight: bold;">
                        {{ $progBarangJasa }}
                    </td>
                    <td style="border: 1px solid #000; text-align: right; font-weight: bold;">
                        {{ $progModal }}
                    </td>
                    <td style="border: 1px solid #000; text-align: right; font-weight: bold;">
                        {{ $progJumlah }}
                    </td>
                </tr>

                <!-- Baris Item -->
                @foreach($program->items as $item)
                    @php
                        $itemJumlah = ($item->anggaran_barang_jasa ?? 0) + ($item->anggaran_modal ?? 0);
                    @endphp
                    <tr>
                        <td style="border: 1px solid #000; text-align: center;">{{ $item->kode_rekening ?: '5.1.02' }}</td>
                        <td style="border: 1px solid #000; text-align: center;">{{ $item->kode_prog ?: '' }}</td>
                        <td style="border: 1px solid #000; text-align: center;">{{ $item->kode_sub_prog ?: '' }}</td>
                        <td style="border: 1px solid #000; text-align: center;">{{ $item->kode_kegiatan ?: '' }}</td>
                        <td style="border: 1px solid #000;">
                            {{ $item->kebutuhan }}
                            @if($item->spesifikasi)
                                ({{ $item->spesifikasi }})
                            @endif
                        </td>
                        <td style="border: 1px solid #000;">{{ $item->lokasi_kegiatan ?: 'SMK NEGERI 1 GORONTALO' }}</td>
                        <td style="border: 1px solid #000; text-align: center;">{{ $item->volume }} {{ $item->satuan }}</td>
                        <td style="border: 1px solid #000; text-align: right; background-color: #f8fafc;">
                            {{ $item->harga_satuan }}
                        </td>
                        <td style="border: 1px solid #000; text-align: right; background-color: #f8fafc; font-weight: bold;">
                            {{ $item->total_harga }}
                        </td>
                        <td style="border: 1px solid #000; text-align: right;">
                            {{ $item->anggaran_barang_jasa ?? 0 }}
                        </td>
                        <td style="border: 1px solid #000; text-align: right;">
                            {{ $item->anggaran_modal ?? 0 }}
                        </td>
                        <td style="border: 1px solid #000; text-align: right; font-weight: bold;">
                            {{ $itemJumlah }}
                        </td>
                    </tr>
                @endforeach
            @endforeach
        </tbody>
        <tfoot>
            <tr style="background-color: #e2e8f0; font-weight: bold;">
                <td colspan="7" style="border: 1px solid #000; text-align: right; font-weight: bold;">
                    JUMLAH TOTAL KESELURUHAN:
                </td>
                <td style="border: 1px solid #000; background-color: #cbd5e1;"></td>
                <td style="border: 1px solid #000; text-align: right; background-color: #cbd5e1; font-weight: bold;">
                    {{ $grandTotalWaka }}
                </td>
                <td style="border: 1px solid #000; text-align: right; font-weight: bold;">
                    {{ $grandTotalBarangJasa }}
                </td>
                <td style="border: 1px solid #000; text-align: right; font-weight: bold;">
                    {{ $grandTotalModal }}
                </td>
                <td style="border: 1px solid #000; text-align: right; font-weight: bold;">
                    {{ $grandTotalJumlah }}
                </td>
            </tr>
        </tfoot>
    </table>
</body>
</html>
