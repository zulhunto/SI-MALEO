<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <title>Keputusan Pengajuan RKA TA {{ $submission->tahun_anggaran }}</title>
    <style>
        @page {
            margin: 2.5cm;
        }

        /* Desain Laporan Clean & Formal */
        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 11px;
            color: #000000;
            line-height: 1.15;
            margin: 0;
        }

        .header {
            text-align: center;
            border-bottom: 2px solid #000000;
            padding-bottom: 15px;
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
            font-size: 11px;
        }

        .meta-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }

        .meta-table td {
            padding: 1px 0;
            font-size: 11px;
            vertical-align: top;
            border: none;
        }

        .meta-label {
            width: 170px;
            font-weight: bold;
        }

        table.data-table {
            width: 100%;
            border-collapse: collapse;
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
            /* Warna abu-abu terang standar tabel */
            font-weight: bold;
            text-align: center;
            font-size: 11px;
        }

        .program-row td {
            background-color: #f9f9f9;
            font-weight: bold;
        }

        .text-muted {
            font-size: 10px;
            font-style: italic;
        }

        .signature-table {
            width: 100%;
            margin-top: 40px;
            border-collapse: collapse;
        }

        .signature-table td {
            border: none;
            vertical-align: top;
        }

        .signature-box {
            width: 300px;
            text-align: center;
            float: right;
        }
    </style>
</head>

<body>
    @include('partials.kop-surat')

    <!-- Wrapper untuk mensejajarkan isi dokumen dengan garis kop surat -->
    <div>
    <div style="text-align: center; margin-bottom: 20px;">
        <h2 style="font-size: 14px; font-weight: bold; margin: 0; text-transform: uppercase;">SURAT KEPUTUSAN HASIL PENINJAUAN RENCANA KEGIATAN &amp; ANGGARAN (RKA)</h2>
        <p style="font-size: 11px; margin: 5px 0 0;">Tahun Anggaran {{ $submission->tahun_anggaran }} | Dicetak pada
            {{ \Carbon\Carbon::now()->translatedFormat('d F Y, H:i') }} WITA
        </p>
    </div>

    <table class="meta-table">
        <tr>
            <td class="meta-label">Nama Pengaju</td>
            <td style="width: 10px;">:</td>
            <td>{{ $submission->user?->name ?? '-' }}</td>
            <td class="meta-label">Tahun Anggaran</td>
            <td style="width: 10px;">:</td>
            <td>{{ $submission->tahun_anggaran }}</td>
        </tr>
        <tr>
            <td class="meta-label">Unit / Program / Mapel</td>
            <td>:</td>
            <td>
                {{ $submission->unit_name }}
            </td>
            <td class="meta-label">Tanggal Selesai Ditinjau</td>
            <td>:</td>
            <td>{{ $submission->tanggal_selesai ? $submission->tanggal_selesai->translatedFormat('d F Y') : '-' }}</td>
        </tr>
    </table>

    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 30px;">No</th>
                <th style="width: 250px;">Kebutuhan &amp; Spesifikasi</th>
                <th style="width: 40px;">Vol</th>
                <th style="width: 60px;">Satuan</th>
                <th style="width: 140px;">Keputusan</th>
                <th>Catatan Waka</th>
            </tr>
        </thead>
        <tbody>
            @php $no = 1; @endphp
            @forelse($submission->programs as $program)
                <tr class="program-row">
                    <td colspan="6">
                        <strong>Kegiatan / Program: {{ $program->nama_program }}</strong>
                        @if($program->kategori_label && $program->kategori_label !== '-')
                            <span style="font-weight: normal; margin-left: 8px;">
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
                                    Usulan Rencana Pelaksanaan: <strong>{{ $waktu }}</strong>
                                </div>
                            @endif
                        @endif
                    </td>
                </tr>
                @foreach($program->items as $item)
                    <tr>
                        <td style="text-align: center;">{{ $no++ }}</td>
                        <td>
                            <strong>{{ $item->kebutuhan }}</strong>
                            @if($item->spesifikasi)
                                <br><span class="text-muted">Spesifikasi: {{ $item->spesifikasi }}</span>
                            @endif
                            @if($item->analisis_penggunaan)
                                <br><span style="color:#334155; font-size:8.5px; font-style: italic;">Analisis: {{ $item->analisis_penggunaan }}</span>
                            @endif
                            @if($item->link_referensi)
                                <br><span class="text-muted">Ref: {{ $item->link_referensi }}</span>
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
                    </tr>
                @endforeach
            @empty
                <tr>
                    <td colspan="6" style="text-align:center; padding: 20px; font-style:italic;">Belum ada data kegiatan RKA
                        yang tercatat.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <table class="signature-table">
        <tr>
            <!-- Kolom kiri dikosongkan agar tanda tangan Waka otomatis berada di kanan laporan -->
            <td></td>
            <td class="signature-box">
                Gorontalo,
                {{ $submission->tanggal_selesai ? $submission->tanggal_selesai->translatedFormat('d F Y') : \Carbon\Carbon::now()->translatedFormat('d F Y') }}<br>
                <strong>Waka Sarana &amp; Prasarana</strong>
                <div style="height: 48px; margin: 4px auto; text-align: center;">
                    {!! \App\Services\QrCodeService::generateWakaQrHtml('rka-keputusan', $submission->id ?? null) !!}
                </div>
                <strong><u>Sendy Trias Nugraha, S.Kom</u></strong><br>
                NIP. 198301042015021001
            </td>
        </tr>
    </table>
    </div>
</body>

</html>