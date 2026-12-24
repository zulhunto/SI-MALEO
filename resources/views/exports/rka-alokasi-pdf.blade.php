<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <title>Rekap Alokasi Anggaran RKA TA {{ $submission->tahun_anggaran }}</title>
    <style>
        @page {
            margin: 1.5cm 1.5cm;
            size: a4 landscape;
        }

        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 10px;
            color: #000000;
            line-height: 1.2;
            margin: 0;
        }

        .meta-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
            font-size: 10.5px;
        }

        .meta-table td {
            padding: 2px 0;
            vertical-align: top;
        }

        .meta-label {
            width: 170px;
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
            border: 1px solid #000000;
            padding: 5px 6px;
            vertical-align: middle;
        }

        table.data-table th {
            background-color: #f2f2f2;
            font-weight: bold;
            text-transform: uppercase;
            text-align: center;
            font-size: 9px;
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

        .signature-table {
            width: 100%;
            margin-top: 25px;
            border-collapse: collapse;
        }

        .signature-table td {
            border: none;
            vertical-align: top;
        }

        .signature-box {
            width: 280px;
            text-align: center;
        }
    </style>
</head>

<body>
    @include('partials.kop-surat', ['landscape' => true])

    <div style="text-align: center; margin-bottom: 14px;">
        <h2 style="font-size: 13px; font-weight: bold; margin: 0; text-transform: uppercase;">
            REKAP LAPORAN AKHIR ALOKASI ANGGARAN RKA (HASIL FINALISASI ARKAS)
        </h2>
        <p style="font-size: 10px; margin: 3px 0 0; color: #475569;">
            Rincian Alokasi Anggaran Belanja Langsung Resmi Berdasarkan Finalisasi Operator ARKAS | Tahun Anggaran {{ $submission->tahun_anggaran }}
        </p>
    </div>

    <table class="meta-table">
        <tr>
            <td class="meta-label">Nama Pengusul</td>
            <td class="meta-colon">:</td>
            <td>{{ $submission->user?->name ?? '-' }}</td>
            <td class="meta-label">Tahun Anggaran</td>
            <td class="meta-colon">:</td>
            <td>{{ $submission->tahun_anggaran }}</td>
        </tr>
        <tr>
            <td class="meta-label">Unit / Program / Mapel</td>
            <td class="meta-colon">:</td>
            <td>{{ $submission->unit_name }}</td>
            <td class="meta-label">Tanggal Finalisasi ARKAS</td>
            <td class="meta-colon">:</td>
            <td>
                @php
                    $finalDate = $submission->finalisasi_operator_at ?? $submission->periode?->finalisasi_operator_at;
                @endphp
                {{ $finalDate ? $finalDate->translatedFormat('d F Y') : '-' }}
            </td>
        </tr>
    </table>

    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 25px;">No</th>
                <th style="width: 220px;">Uraian Kegiatan & Kebutuhan</th>
                <th style="width: 75px;">Kode Rekening</th>
                <th style="width: 35px;">Vol</th>
                <th style="width: 45px;">Satuan</th>
                <th style="width: 95px;">Belanja Barang & Jasa (Rp)</th>
                <th style="width: 95px;">Belanja Modal (Rp)</th>
                <th style="width: 105px;">Total Alokasi (Rp)</th>
                <th style="width: 75px;">Status</th>
                <th>Catatan</th>
            </tr>
        </thead>
        <tbody>
            @php
                $no = 1;
                $grandBarangJasa = 0;
                $grandModal = 0;
                $grandTotal = 0;
            @endphp
            @forelse($submission->programs as $program)
                @php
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
                <tr class="program-row">
                    <td colspan="10" style="background:#f1f5f9; font-weight:bold; font-size:9.5px; padding: 5px 6px;">
                        <span style="float: left;">
                            Kegiatan: {{ $program->nama_program }}
                            @if($program->kategori_label && $program->kategori_label !== '-')
                                <span style="font-weight: normal; margin-left: 6px;">[{{ $program->kategori_label }}]</span>
                            @endif
                        </span>
                        @if($sem || $dueFormatted)
                            <span style="float: right; font-weight: normal; font-size: 8.5px; color: #1e293b;">
                                <strong>Realisasi Final ARKAS:</strong> {{ $sem }} @if($dueFormatted) &mdash; Target: {{ $dueFormatted }} @endif
                            </span>
                        @endif
                        <div style="clear: both;"></div>
                    </td>
                </tr>
                @foreach($program->items as $item)
                    @php
                        $isApproved = in_array($item->keputusan, ['disetujui', 'disetujui_dengan_catatan']);
                        $bj = $isApproved ? (float) ($item->anggaran_barang_jasa ?? 0) : 0;
                        $md = $isApproved ? (float) ($item->anggaran_modal ?? 0) : 0;
                        $tot = $isApproved ? (float) ($item->anggaran_jumlah ?? ($bj + $md)) : 0;

                        $grandBarangJasa += $bj;
                        $grandModal += $md;
                        $grandTotal += $tot;
                    @endphp
                    <tr>
                        <td class="text-center">{{ $no++ }}</td>
                        <td>
                            <strong>{{ $item->kebutuhan }}</strong>
                            @if($item->spesifikasi)
                                <br><span style="color:#64748b; font-size:8.5px;">Spesifikasi: {{ $item->spesifikasi }}</span>
                            @endif
                            @if($item->analisis_penggunaan)
                                <br><span style="color:#475569; font-size:8px; font-style:italic;">Analisis: {{ $item->analisis_penggunaan }}</span>
                            @endif
                        </td>
                        <td class="text-center font-mono">{{ $item->kode_rekening ?: '-' }}</td>
                        <td class="text-center font-mono">
                            {{ $item->volume }}
                            @if($item->volume_usulan !== null && ($item->volume_usulan != $item->volume || $item->satuan_usulan != $item->satuan))
                                <br><span style="font-size: 7.5px; color: #64748b;">(Usulan: {{ $item->volume_usulan }})</span>
                            @endif
                        </td>
                        <td class="text-center">
                            {{ $item->satuan }}
                            @if($item->volume_usulan !== null && ($item->volume_usulan != $item->volume || $item->satuan_usulan != $item->satuan))
                                <br><span style="font-size: 7.5px; color: #64748b;">({{ $item->satuan_usulan }})</span>
                            @endif
                        </td>
                        <td class="text-right font-mono">{{ $bj > 0 ? number_format($bj, 0, ',', '.') : '-' }}</td>
                        <td class="text-right font-mono">{{ $md > 0 ? number_format($md, 0, ',', '.') : '-' }}</td>
                        <td class="text-right font-mono" style="font-weight:bold; color:#0f172a;">
                            {{ $tot > 0 ? number_format($tot, 0, ',', '.') : '-' }}
                        </td>
                        <td class="text-center" style="font-size: 8.5px;">
                            @if($item->keputusan === 'disetujui')
                                <span style="font-weight:bold; color:#15803d;">Disetujui</span>
                            @elseif($item->keputusan === 'disetujui_dengan_catatan')
                                <span style="font-weight:bold; color:#0369a1;">Disetujui dg Catatan</span>
                            @else
                                <span style="color:#94a3b8;">Belum Disetujui</span>
                            @endif
                        </td>
                        <td style="font-size:8.5px;">
                            {{ $item->catatan ?: ($item->catatan_penolakan ?: '-') }}
                        </td>
                    </tr>
                @endforeach
            @empty
                <tr>
                    <td colspan="10" class="text-center" style="padding:15px; font-style:italic;">
                        Belum ada item kegiatan yang tercatat.
                    </td>
                </tr>
            @endforelse

            <tr class="total-row" style="background:#e2e8f0; font-weight:bold; font-size:10px;">
                <td colspan="5" class="text-right" style="text-transform:uppercase;">TOTAL ALOKASI ANGGARAN DITERIMA:</td>
                <td class="text-right font-mono">{{ number_format($grandBarangJasa, 0, ',', '.') }}</td>
                <td class="text-right font-mono">{{ number_format($grandModal, 0, ',', '.') }}</td>
                <td class="text-right font-mono" style="color:#15803d; font-size:10.5px;">
                    Rp {{ number_format($grandTotal, 0, ',', '.') }}
                </td>
                <td colspan="2"></td>
            </tr>
        </tbody>
    </table>

    <table class="signature-table">
        <tr>
            <!-- Kolom kiri dikosongkan agar tanda tangan Waka otomatis berada di kanan laporan -->
            <td></td>
            <td class="signature-box" style="text-align: center;">
                Gorontalo, {{ $finalDate ? $finalDate->translatedFormat('d F Y') : \Carbon\Carbon::now()->translatedFormat('d F Y') }}<br>
                <strong>Waka Sarana &amp; Prasarana</strong>
                <div style="height: 48px; margin: 4px auto; text-align: center;">
                    {!! \App\Services\QrCodeService::generateWakaQrHtml('rka-alokasi') !!}
                </div>
                <strong><u>Sendy Trias Nugraha, S.Kom</u></strong><br>
                NIP. 198301042015021001
            </td>
        </tr>
    </table>
</body>

</html>

