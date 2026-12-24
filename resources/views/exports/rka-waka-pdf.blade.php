<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <title>Laporan RKA Waka TA {{ $submission->tahun_anggaran }}</title>
    <style>
        @page {
            margin: 2.5cm;
        }

        /* Standar format laporan */
        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 11px;
            color: #000000;
            line-height: 1.15;
            margin: 0;
        }

        /* Bagian Header/Kop Laporan */
        .header {
            text-align: center;
            border-bottom: 3px solid #000000;
            padding-bottom: 10px;
            margin-bottom: 20px;
        }

        .header h1 {
            margin: 0;
            font-size: 14px;
            text-transform: uppercase;
            font-weight: bold;
        }

        .header h2 {
            margin: 5px 0 0;
            font-size: 13px;
            font-weight: bold;
            text-transform: uppercase;
        }

        .header p {
            margin: 5px 0 0;
            font-size: 10px;
        }

        /* Informasi/Meta Data Pengajuan */
        .meta-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
        }

        .meta-table td {
            padding: 1px 0;
            vertical-align: top;
            font-size: 11px;
        }

        .meta-label {
            width: 150px;
            font-weight: bold;
        }

        .meta-colon {
            width: 10px;
        }

        /* Tabel Data RKA */
        table.data-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
            margin-bottom: 20px;
        }

        table.data-table th,
        table.data-table td {
            border: 1px solid #000000;
            padding: 6px 8px;
            text-align: left;
            vertical-align: top;
        }

        table.data-table th {
            background-color: #f2f2f2;
            font-weight: bold;
            text-transform: uppercase;
            text-align: center;
            font-size: 10px;
        }

        .program-row {
            background-color: #e9e9e9;
            font-weight: bold;
        }

        /* Bagian Tanda Tangan */
        .signature-section {
            width: 100%;
            margin-top: 40px;
        }

        .signature-table {
            width: 100%;
            border-collapse: collapse;
        }

        .signature-table td {
            border: none;
            vertical-align: top;
        }

        .signature-box {
            width: 35%;
            float: right;
            text-align: center;
            font-size: 11px;
        }
    </style>
</head>

<body>
    @include('partials.kop-surat')

    <!-- Wrapper untuk mensejajarkan isi dokumen dengan garis kop surat -->
    <div>
    <div style="text-align: center; margin-bottom: 20px;">
        <h2 style="font-size: 14px; font-weight: bold; margin: 0; text-transform: uppercase;">LAPORAN PENINJAUAN & ESTIMASI ANGGARAN USULAN RKA (WAKA SARPRAS)</h2>
        <p style="font-size: 11px; margin: 5px 0 0;">Tahun Anggaran {{ $submission->tahun_anggaran }} | Dicetak pada
            {{ \Carbon\Carbon::now()->translatedFormat('d F Y, H:i') }} WITA
        </p>
    </div>

    <!-- Informasi Pengaju -->
    <table class="meta-table">
        <tr>
            <td class="meta-label">Nama Pengaju</td>
            <td class="meta-colon">:</td>
            <td style="width: 40%;">{{ $submission->user?->name ?? '-' }}
                ({{ ucfirst($submission->user?->role ?? '') }})</td>

            <td class="meta-label">Tahun Anggaran</td>
            <td class="meta-colon">:</td>
            <td>{{ $submission->tahun_anggaran }}</td>
        </tr>
        <tr>
            <td class="meta-label">Unit / Program / Mapel</td>
            <td class="meta-colon">:</td>
            <td>
                {{ $submission->unit_name }}
            </td>

            <td class="meta-label">Status Pengajuan</td>
            <td class="meta-colon">:</td>
            <td><strong>{{ strtoupper($submission->status) }}</strong></td>
        </tr>
    </table>

    <!-- Rincian Item RKA -->
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 4%;">No</th>
                <th style="width: 26%;">Kebutuhan & Spesifikasi</th>
                <th style="width: 5%;">Vol</th>
                <th style="width: 5%;">Sat</th>
                <th style="width: 14%;">Keputusan</th>
                <th style="width: 18%;">Catatan</th>
                <th style="width: 14%;">Harga Satuan (Rp)</th>
                <th style="width: 14%;">Total Harga (Rp)</th>
            </tr>
        </thead>
        <tbody>
            @php 
                $no = 1;
                $grandTotal = 0;
            @endphp
            @forelse($submission->programs as $program)
                <tr class="program-row">
                    <td colspan="8">
                        Kegiatan / Program: {{ $program->nama_program }}
                        @if($program->kategori_label && $program->kategori_label !== '-')
                            <span style="font-weight: normal; margin-left: 5px;">
                                [Kategori: {{ $program->kategori_label }}]
                            </span>
                        @endif
                        @if(!empty($program->estimasi_waktu))
                            @php
                                $waktu = null;
                                if (is_array($program->estimasi_waktu)) {
                                    $sem = $program->estimasi_waktu['semester'] ?? '';
                                    $due = $program->estimasi_waktu['due_date'] ?? '';
                                    if ($sem || $due) {
                                        $dueFormatted = $due ? \Carbon\Carbon::parse($due)->translatedFormat('F Y') : '';
                                        if ($sem && $dueFormatted) {
                                            $waktu = $sem . ' (Due Date: ' . $dueFormatted . ')';
                                        } elseif ($sem) {
                                            $waktu = $sem;
                                        } else {
                                            $waktu = 'Due Date: ' . $dueFormatted;
                                        }
                                    } elseif (!empty($program->estimasi_waktu['waktu'])) {
                                        $waktu = $program->estimasi_waktu['waktu'];
                                    }
                                } elseif (is_string($program->estimasi_waktu)) {
                                    $waktu = $program->estimasi_waktu;
                                }
                            @endphp
                            @if(!empty($waktu))
                                <div style="font-size: 8.5px; font-weight: normal; color: #475569; margin-top: 2px;">
                                    Est. Waktu Pelaksanaan: <strong>{{ $waktu }}</strong>
                                </div>
                            @endif
                        @endif
                    </td>
                </tr>
                @foreach($program->items as $item)
                    @php
                        if (in_array($item->keputusan, ['disetujui', 'disetujui_dengan_catatan']) && $item->total_harga) {
                            $grandTotal += $item->total_harga;
                        }
                    @endphp
                    <tr>
                        <td style="text-align: center;">{{ $no++ }}</td>
                        <td>
                            <strong>{{ $item->kebutuhan }}</strong>
                            @if($item->spesifikasi)
                                <br><span style="font-size:9.5px; color:#475569;">Spesifikasi: {{ $item->spesifikasi }}</span>
                            @endif
                            @if($item->analisis_penggunaan)
                                <br><span style="font-size:9px; color:#334155; font-style: italic;">Analisis: {{ $item->analisis_penggunaan }}</span>
                            @endif
                            @if($item->link_referensi)
                                <br><span style="font-size:9.5px; color:#475569;">Ref: {{ $item->link_referensi }}</span>
                            @endif
                        </td>
                        <td style="text-align: center;">
                            <strong>{{ $item->volume }}</strong>
                            @if($item->volume_usulan !== null && ($item->volume_usulan != $item->volume || $item->satuan_usulan != $item->satuan))
                                <br><span style="font-size: 8px; color: #64748b;">(Usulan: {{ $item->volume_usulan }})</span>
                            @endif
                        </td>
                        <td style="text-align: center;">
                            {{ $item->satuan }}
                            @if($item->volume_usulan !== null && ($item->volume_usulan != $item->volume || $item->satuan_usulan != $item->satuan))
                                <br><span style="font-size: 8px; color: #64748b;">({{ $item->satuan_usulan }})</span>
                            @endif
                        </td>
                        <td style="text-align: center; font-size: 9.5px;">
                            @if($item->keputusan === 'disetujui')
                                <span style="font-weight: bold; color: #000000;">Disetujui</span>
                            @elseif($item->keputusan === 'disetujui_dengan_catatan')
                                <span style="font-weight: bold; color: #000000;">Disetujui dg Catatan</span>
                            @elseif($item->keputusan === 'belum_disetujui' || $item->keputusan === 'ditolak')
                                <span style="color: #64748b;">Belum Disetujui</span>
                            @else
                                <span style="color: #94a3b8;">-</span>
                            @endif
                        </td>
                        <td>
                            {{ $item->catatan ?: ($item->catatan_penolakan ?: '-') }}
                        </td>
                        <td style="text-align: right;">
                            {{ $item->harga_satuan ? number_format($item->harga_satuan, 0, ',', '.') : '-' }}
                        </td>
                        <td style="text-align: right; font-weight: bold;">
                            {{ $item->total_harga ? number_format($item->total_harga, 0, ',', '.') : '-' }}
                        </td>
                    </tr>
                @endforeach
            @empty
                <tr>
                    <td colspan="8" style="text-align:center; padding: 20px;">Belum ada rincian kegiatan RKA.</td>
                </tr>
            @endforelse
        </tbody>
        <!-- Total Keseluruhan (dipindah ke dalam tabel agar lebih rapi) -->
        <tfoot>
            <tr>
                <td colspan="7" style="text-align: right; font-weight: bold; background-color: #f2f2f2;">
                    TOTAL ESTIMASI ANGGARAN DISETUJUI (DIPRIORITASKAN)
                </td>
                <td style="text-align: right; font-weight: bold; background-color: #f2f2f2;">
                    Rp {{ number_format($grandTotal, 0, ',', '.') }}
                </td>
            </tr>
        </tfoot>
    </table>

    <!-- Tanda Tangan -->
    <div class="signature-section">
        <div class="signature-box">
            Gorontalo,
            {{ $submission->tanggal_selesai ? $submission->tanggal_selesai->translatedFormat('d F Y') : \Carbon\Carbon::now()->translatedFormat('d F Y') }}<br>
            <strong>Waka Bidang Sarana &amp; Prasarana</strong>
            <div style="height: 48px; margin: 4px auto; text-align: center;">
                {!! \App\Services\QrCodeService::generateWakaQrHtml('rka-waka', $submission->id ?? null) !!}
            </div>
            <strong><u>Sendy Trias Nugraha, S.Kom</u></strong><br>
            NIP. 198301042015021001
        </div>
        <div style="clear: both;"></div>
    </div>
    </div>
</body>

</html>