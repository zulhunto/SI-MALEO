<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    @php
        $tahunAnggaran = is_object($periode) ? ($periode->tahun_anggaran ?? '-') : (is_array($periode) ? ($periode['tahun_anggaran'] ?? '-') : $periode);
        $namaPeriode = is_object($periode) ? ($periode->nama_periode ?? '-') : (is_array($periode) ? ($periode['nama_periode'] ?? '-') : '-');
    @endphp
    <title>Kertas Kerja RKA TA {{ $tahunAnggaran }}</title>
    <style>
        @page {
            margin: 1.5cm 1.2cm;
            size: a4 landscape;
        }

        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 10px;
            color: #000000;
            line-height: 1.2;
            margin: 0;
        }

        .header {
            text-align: center;
            margin-bottom: 12px;
        }

        .meta-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
            font-size: 10px;
        }

        .meta-table td {
            padding: 2px 0;
            vertical-align: top;
        }

        .meta-label {
            width: 130px;
            font-weight: bold;
        }

        .meta-colon {
            width: 10px;
        }

        table.data-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 8px;
            margin-bottom: 16px;
            font-size: 9.5px;
        }

        table.data-table th,
        table.data-table td {
            border: 1px solid #444444;
            padding: 5px 6px;
            vertical-align: middle;
        }

        table.data-table th {
            background-color: #f1f5f9;
            font-weight: bold;
            text-transform: uppercase;
            text-align: center;
            font-size: 9px;
            color: #1e293b;
        }

        .program-row {
            background-color: #f8fafc;
            font-weight: bold;
        }

        .total-row {
            background-color: #e2e8f0;
            font-weight: bold;
        }

        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .text-left { text-align: left; }
        .font-mono { font-family: Courier, monospace; }
    </style>
</head>
<body>
    @include('partials.kop-surat', ['landscape' => true])

    <div style="text-align: center; margin-bottom: 14px;">
        <h2 style="font-size: 13px; font-weight: bold; margin: 0; text-transform: uppercase;">
            LEMBAR KERTAS KERJA RENCANA KERJA DAN ANGGARAN (RKA)
        </h2>
        <p style="font-size: 10px; margin: 3px 0 0; color: #475569;">
            Rincian Anggaran Belanja Langsung Berdasarkan Program dan Kegiatan | Tahun Anggaran {{ $tahunAnggaran }}
        </p>
    </div>

    <!-- Informasi Meta -->
    <table class="meta-table">
        <tr>
            <td class="meta-label">UNIT KERJA</td>
            <td class="meta-colon">:</td>
            <td style="width: 45%; font-weight: bold;">{{ $unitName }}</td>

            <td class="meta-label">SISTEM</td>
            <td class="meta-colon">:</td>
            <td style="font-weight: bold;">SI MALEO</td>
        </tr>
        <tr>
            <td class="meta-label">PERIODE RKA</td>
            <td class="meta-colon">:</td>
            <td>{{ $namaPeriode }}</td>

            <td class="meta-label">TAHUN ANGGARAN</td>
            <td class="meta-colon">:</td>
            <td>{{ $tahunAnggaran }}</td>
        </tr>
    </table>

    <!-- Tabel Data Kertas Kerja -->
    <table class="data-table">
        <thead>
            <tr>
                <th rowspan="2" style="width: 60px;">Kode Rekening</th>
                <th colspan="3" style="width: 90px;">Kodefikasi</th>
                <th rowspan="2">Uraian & Spesifikasi</th>
                <th rowspan="2" style="width: 100px;">Lokasi Kegiatan</th>
                <th rowspan="2" style="width: 70px;">Target Kinerja</th>
                <th colspan="2" style="width: 160px; background-color: #e2e8f0;">Disetujui Waka</th>
                <th colspan="3" style="width: 240px;">Jumlah Tahun {{ $tahunAnggaran }} (Rp)</th>
            </tr>
            <tr>
                <th style="width: 30px;">Prog</th>
                <th style="width: 30px;">Sub</th>
                <th style="width: 30px;">Keg</th>
                <th style="width: 80px; background-color: #e2e8f0;">Harga Satuan</th>
                <th style="width: 80px; background-color: #e2e8f0;">Total Usulan</th>
                <th style="width: 80px;">Barang & Jasa</th>
                <th style="width: 80px;">Modal</th>
                <th style="width: 80px;">Jumlah</th>
            </tr>
            <tr style="background-color: #f8fafc; font-size: 8px; color: #64748b;">
                <th>0</th>
                <th>1</th>
                <th>2</th>
                <th>3</th>
                <th>4</th>
                <th>5</th>
                <th>6</th>
                <th style="background-color: #e2e8f0;">7</th>
                <th style="background-color: #e2e8f0;">8 = 6 x 7</th>
                <th>9</th>
                <th>10</th>
                <th>11 = 9 + 10</th>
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

                    $ew = $program->estimasi_waktu;
                    if (is_string($ew)) {
                        $ew = json_decode($ew, true) ?: [];
                    }
                    $sem = $ew['semester'] ?? (isset($ew[0]['semester']) ? $ew[0]['semester'] : '');
                    $due = $ew['due_date'] ?? (isset($ew[0]['due_date']) ? $ew[0]['due_date'] : '');
                    $dueFormatted = '';
                    if ($due) {
                        try {
                            $parts = explode('-', $due);
                            if (count($parts) === 2) {
                                $dueCarbon = \Carbon\Carbon::createFromDate((int)$parts[0], (int)$parts[1], 1);
                                $dueFormatted = $dueCarbon ? $dueCarbon->translatedFormat('F Y') : $due;
                            } else {
                                $dueFormatted = $due;
                            }
                        } catch (\Throwable $e) {
                            $dueFormatted = $due;
                        }
                    }
                @endphp

                <!-- Baris Program -->
                <tr class="program-row">
                    <td class="text-center font-mono">5.1.02</td>
                    <td class="text-center font-mono">{{ str_pad($pIndex + 1, 2, '0', STR_PAD_LEFT) }}.</td>
                    <td></td>
                    <td></td>
                    <td colspan="3" style="font-weight: bold;">
                        PROGRAM: {{ $program->kategori_label ?? '' }} - {{ $program->nama_program }}
                        @if($sem || $dueFormatted)
                            <br><span style="font-weight: normal; font-size: 8px; color: #475569;">
                                {{ (!empty($ew['final_by_operator']) || !empty($submission->finalisasi_operator_at)) ? 'Realisasi Final ARKAS:' : 'Usulan Rencana Realisasi:' }} {{ $sem }} @if($dueFormatted) (Target: {{ $dueFormatted }}) @endif
                            </span>
                        @endif
                    </td>
                    <td class="text-right font-mono" style="background-color: #f1f5f9;"></td>
                    <td class="text-right font-mono" style="background-color: #f1f5f9; font-weight: bold;">
                        {{ number_format($progTotalWaka, 0, ',', '.') }}
                    </td>
                    <td class="text-right font-mono" style="font-weight: bold;">
                        {{ number_format($progBarangJasa, 0, ',', '.') }}
                    </td>
                    <td class="text-right font-mono" style="font-weight: bold;">
                        {{ number_format($progModal, 0, ',', '.') }}
                    </td>
                    <td class="text-right font-mono" style="font-weight: bold;">
                        {{ number_format($progJumlah, 0, ',', '.') }}
                    </td>
                </tr>

                <!-- Baris Item -->
                @foreach($program->items as $item)
                    @php
                        $itemJumlah = ($item->anggaran_barang_jasa ?? 0) + ($item->anggaran_modal ?? 0);
                    @endphp
                    <tr>
                        <td class="text-center font-mono">{{ $item->kode_rekening ?: '5.1.02' }}</td>
                        <td class="text-center font-mono">{{ $item->kode_prog ?: '' }}</td>
                        <td class="text-center font-mono">{{ $item->kode_sub_prog ?: '' }}</td>
                        <td class="text-center font-mono">{{ $item->kode_kegiatan ?: '' }}</td>
                        <td>
                            <strong>{{ $item->kebutuhan }}</strong>
                            @if($item->spesifikasi)
                                <br><span style="font-size: 8.5px; color: #555; font-style: italic;">{{ $item->spesifikasi }}</span>
                            @endif
                        </td>
                        <td class="text-left">{{ $item->lokasi_kegiatan ?: 'SMK NEGERI 1 GORONTALO' }}</td>
                        <td class="text-center">{{ $item->volume }} {{ $item->satuan }}</td>
                        <td class="text-right font-mono" style="background-color: #f8fafc;">
                            {{ number_format($item->harga_satuan, 0, ',', '.') }}
                        </td>
                        <td class="text-right font-mono" style="background-color: #f8fafc; font-weight: bold;">
                            {{ number_format($item->total_harga, 0, ',', '.') }}
                        </td>
                        <td class="text-right font-mono">
                            {{ number_format($item->anggaran_barang_jasa ?? 0, 0, ',', '.') }}
                        </td>
                        <td class="text-right font-mono">
                            {{ number_format($item->anggaran_modal ?? 0, 0, ',', '.') }}
                        </td>
                        <td class="text-right font-mono" style="font-weight: bold;">
                            {{ number_format($itemJumlah, 0, ',', '.') }}
                        </td>
                    </tr>
                @endforeach
            @endforeach
        </tbody>
        <tfoot>
            <tr class="total-row">
                <td colspan="7" class="text-right" style="font-weight: bold; letter-spacing: 0.5px;">
                    JUMLAH TOTAL KESELURUHAN:
                </td>
                <td class="text-right font-mono" style="background-color: #cbd5e1;"></td>
                <td class="text-right font-mono" style="background-color: #cbd5e1; font-weight: bold;">
                    {{ number_format($grandTotalWaka, 0, ',', '.') }}
                </td>
                <td class="text-right font-mono" style="font-weight: bold;">
                    {{ number_format($grandTotalBarangJasa, 0, ',', '.') }}
                </td>
                <td class="text-right font-mono" style="font-weight: bold;">
                    {{ number_format($grandTotalModal, 0, ',', '.') }}
                </td>
                <td class="text-right font-mono" style="font-weight: bold;">
                    {{ number_format($grandTotalJumlah, 0, ',', '.') }}
                </td>
            </tr>
        </tfoot>
    </table>
</body>
</html>
