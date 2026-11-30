<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ $judul }}</title>
    <style>
        @page {
            size: a4 landscape;
            margin: 1.2cm 1.2cm;
        }
        body {
            font-family: Calibri, 'DejaVu Sans', Arial, sans-serif;
            font-size: 9.5px;
            line-height: 1.35;
            color: #000;
        }
        table.data-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 12px;
        }
        table.data-table th, table.data-table td {
            border: 1px solid #333;
            padding: 5px 6px;
            text-align: left;
            vertical-align: top;
            font-weight: normal;
        }
        table.data-table th {
            background-color: #f1f5f9;
            color: #000;
            font-size: 9px;
            font-weight: bold;
            letter-spacing: 0.3px;
            text-transform: uppercase;
            text-align: left;
            border: 1px solid #333;
        }
        .header {
            text-align: center;
            margin-bottom: 12px;
        }
        .ttd-table td {
            border: none !important;
            padding: 4px;
        }
    </style>
</head>
<body>
    @include('partials.kop-surat', ['landscape' => true])

    <div class="header">
        <h2 style="margin: 0; font-size: 13px; text-transform: uppercase;">{{ $judul }}</h2>
        <p style="margin: 3px 0 0; color: #475569; font-size: 9.5px;">
            Sistem Informasi Manajemen Aset, Layanan, dan Evaluasi Operasional (SI MALEO) &bull; Tanggal Cetak: {{ \Carbon\Carbon::now()->translatedFormat('d F Y H:i') }} WITA
        </p>
    </div>
    
    <table class="data-table">
        <thead>
            @if($tipe === 'booking')
                {{-- TABEL JADWAL BOOKING / RESERVASI --}}
                <tr>
                    <th style="width: 25px; text-align: center;">No</th>
                    <th style="width: 100px; text-align: center;">Kode</th>
                    <th style="width: 145px;">Peminjam</th>
                    <th style="width: 200px;">Jadwal Pemakaian</th>
                    <th style="width: 200px;">Aset Ruangan</th>
                    <th>Keperluan</th>
                </tr>
            @elseif($tipe === 'aktif')
                {{-- TABEL PEMINJAMAN AKTIF --}}
                <tr>
                    <th style="width: 25px; text-align: center;">No</th>
                    <th style="width: 95px; text-align: center;">Kode</th>
                    <th style="width: 135px;">Peminjam</th>
                    <th style="width: 180px;">Jadwal Pemakaian</th>
                    <th style="width: 180px;">Aset Ruangan</th>
                    <th>Keperluan</th>
                    <th style="width: 85px; text-align: center;">Status</th>
                </tr>
            @elseif($tipe === 'pengembalian')
                {{-- TABEL HISTORI PEMINJAMAN & KONDISI FISIK --}}
                <tr>
                    <th style="width: 25px; text-align: center;">No</th>
                    <th style="width: 95px; text-align: center;">Kode</th>
                    <th style="width: 130px;">Peminjam</th>
                    <th style="width: 165px;">Jadwal Pemakaian</th>
                    <th style="width: 165px;">Aset Ruangan</th>
                    <th>Keperluan</th>
                    <th style="width: 95px; text-align: center;">Kondisi Fisik</th>
                    <th style="width: 85px;">Penerima</th>
                </tr>
            @else
                {{-- LAPORAN TERPADU / SEMUA --}}
                <tr>
                    <th style="width: 20px; text-align: center;">No</th>
                    <th style="width: 90px; text-align: center;">Kode</th>
                    <th style="width: 125px;">Peminjam</th>
                    <th style="width: 155px;">Jadwal Pemakaian</th>
                    <th style="width: 155px;">Aset Ruangan</th>
                    <th>Keperluan</th>
                    <th style="width: 75px; text-align: center;">Status</th>
                    <th style="width: 80px; text-align: center;">Kondisi Fisik</th>
                </tr>
            @endif
        </thead>
        <tbody>
            @forelse($items as $index => $item)
                @php
                    $isArr = is_array($item);
                    $kodeVal = $isArr ? ($item['kode'] ?? '-') : ($item->kode_peminjaman ?? '-');
                    $peminjamVal = $isArr ? ($item['peminjam'] ?? '-') : ($item->nama_peminjam ?: ($item->peminjam->name ?? '-'));
                    $instansiVal = $isArr ? ($item['instansi'] ?? ($item['kategori_peminjam'] ?? null)) : ($item->instansi_nama ?? null);
                    $jadwalPemakaianVal = $isArr ? ($item['jadwal_pemakaian'] ?? '-') : (($item->tanggal_pinjam ? \Carbon\Carbon::parse($item->tanggal_pinjam)->translatedFormat('d M Y') : '-') . ($item->tanggal_kembali_rencana && $item->tanggal_kembali_rencana != $item->tanggal_pinjam ? ' s/d ' . \Carbon\Carbon::parse($item->tanggal_kembali_rencana)->translatedFormat('d M Y') : ''));
                    $waktuVal = $isArr ? ($item['waktu'] ?? ($item['waktu_rentang'] ?? null)) : (($item->jam_mulai && $item->jam_selesai) ? (substr($item->jam_mulai, 0, 5) . ' - ' . substr($item->jam_selesai, 0, 5) . ' WITA') : null);
                    $sesiList = $isArr ? ($item['sesi_list'] ?? []) : [];
                    $itemsList = $isArr ? ($item['items_list'] ?? []) : [
                        [
                            'nama' => $item->tipe === 'aset' ? ($item->aset->nama_aset ?? '-') : ($item->ruangan->nama_ruangan ?? '-'),
                            'kode' => $item->tipe === 'aset' ? ($item->aset->kode_aset ?? '-') : ($item->ruangan->kode_ruangan ?? '-'),
                            'tipe' => $item->tipe
                        ]
                    ];
                    $keperluanVal = $isArr ? ($item['keperluan'] ?? '-') : ($item->keperluan ?? '-');
                    $statusVal = $isArr ? ($item['status'] ?? '-') : ($item->status ?? '-');
                    $tipeVal = $isArr ? ($item['tipe'] ?? null) : ($item->tipe ?? null);
                    
                    // Cek apakah item yang dipinjam adalah ruangan
                    $isRuangan = ($tipeVal === 'ruangan') || (isset($itemsList[0]['tipe']) && $itemsList[0]['tipe'] === 'ruangan');
                    
                    $kondisiKembaliVal = $isArr ? ($item['kondisi_kembali'] ?? 'Baik') : ($item->kondisi_kembali ?: 'Baik');
                    $catatanPengembalianVal = $isArr ? ($item['catatan_pengembalian'] ?? null) : ($item->catatan_pengembalian ?? null);
                    
                    // Filter catatan agar tidak memuat pesan sistem otomatis
                    $cleanCatatan = null;
                    if (!empty($catatanPengembalianVal) && $catatanPengembalianVal !== '-') {
                        $cLow = strtolower($catatanPengembalianVal);
                        if (!str_contains($cLow, 'otomatis') && !str_contains($cLow, 'multi-hari')) {
                            $cleanCatatan = $catatanPengembalianVal;
                        }
                    }

                    $diterimaOlehVal = $isRuangan ? '-' : ($isArr ? ($item['diterima_oleh'] ?? '-') : ($item->diterimaOleh->name ?? '-'));
                    $tglKembaliAktual = $isArr ? ($item['tanggal_kembali_aktual'] ?? null) : ($item->tanggal_kembali_aktual ? \Carbon\Carbon::parse($item->tanggal_kembali_aktual)->format('d/m/Y') : null);
                @endphp

                @if($tipe === 'booking')
                    {{-- ROW TIPE JADWAL BOOKING --}}
                    <tr>
                        <td style="text-align: center;">{{ $index + 1 }}</td>
                        <td style="text-align: center;">{{ $kodeVal }}</td>
                        <td>
                            {{ $peminjamVal }}
                            @if(!empty($instansiVal))
                                <br><small style="color: #555;">{{ $instansiVal }}</small>
                            @endif
                        </td>
                        <td>
                            @if(count($sesiList) > 1)
                                <div>{{ $jadwalPemakaianVal }}</div>
                                <div style="font-size: 8.5px; color: #444; margin-top: 2px;">
                                    @foreach($sesiList as $sesi)
                                        <div>{{ $sesi['tanggal'] }}@if(!empty($sesi['jam'])) ({{ $sesi['jam'] }})@endif</div>
                                    @endforeach
                                </div>
                            @else
                                <div>{{ $jadwalPemakaianVal }}</div>
                                @if(!empty($waktuVal))
                                    <div style="font-size: 8.5px; color: #444;">{{ $waktuVal }}</div>
                                @endif
                            @endif
                        </td>
                        <td>
                            @if(count($itemsList) > 1)
                                <ol style="margin: 0; padding-left: 14px; line-height: 1.35; font-size: 9px;">
                                    @foreach($itemsList as $it)
                                        <li>
                                            {{ $it['nama'] }}
                                            @if(!empty($it['kode']) && $it['kode'] !== '-')
                                                <span style="color: #555; font-size: 8px;">({{ $it['kode'] }})</span>
                                            @endif
                                        </li>
                                    @endforeach
                                </ol>
                            @else
                                {{ $itemsList[0]['nama'] ?? '-' }}
                                @if(!empty($itemsList[0]['kode']) && $itemsList[0]['kode'] !== '-')
                                    <br><small style="color: #555; font-size: 8.5px;">{{ $itemsList[0]['kode'] }}</small>
                                @endif
                            @endif
                        </td>
                        <td>{{ $keperluanVal }}</td>
                    </tr>

                @elseif($tipe === 'aktif')
                    {{-- ROW TIPE PEMINJAMAN AKTIF --}}
                    <tr>
                        <td style="text-align: center;">{{ $index + 1 }}</td>
                        <td style="text-align: center;">{{ $kodeVal }}</td>
                        <td>
                            {{ $peminjamVal }}
                            @if(!empty($instansiVal))
                                <br><small style="color: #555;">{{ $instansiVal }}</small>
                            @endif
                        </td>
                        <td>
                            @if(count($sesiList) > 1)
                                <div>{{ $jadwalPemakaianVal }}</div>
                                <div style="font-size: 8.5px; color: #444; margin-top: 2px;">
                                    @foreach($sesiList as $sesi)
                                        <div>{{ $sesi['tanggal'] }}@if(!empty($sesi['jam'])) ({{ $sesi['jam'] }})@endif</div>
                                    @endforeach
                                </div>
                            @else
                                <div>{{ $jadwalPemakaianVal }}</div>
                                @if(!empty($waktuVal))
                                    <div style="font-size: 8.5px; color: #444;">{{ $waktuVal }}</div>
                                @endif
                            @endif
                        </td>
                        <td>
                            @if(count($itemsList) > 1)
                                <ol style="margin: 0; padding-left: 14px; line-height: 1.35; font-size: 9px;">
                                    @foreach($itemsList as $it)
                                        <li>
                                            {{ $it['nama'] }}
                                            @if(!empty($it['kode']) && $it['kode'] !== '-')
                                                <span style="color: #555; font-size: 8px;">({{ $it['kode'] }})</span>
                                            @endif
                                        </li>
                                    @endforeach
                                </ol>
                            @else
                                {{ $itemsList[0]['nama'] ?? '-' }}
                                @if(!empty($itemsList[0]['kode']) && $itemsList[0]['kode'] !== '-')
                                    <br><small style="color: #555; font-size: 8.5px;">{{ $itemsList[0]['kode'] }}</small>
                                @endif
                            @endif
                        </td>
                        <td>{{ $keperluanVal }}</td>
                        <td style="text-align: center;">
                            {{ $statusVal }}
                        </td>
                    </tr>

                @elseif($tipe === 'pengembalian')
                    {{-- ROW TIPE HISTORI PEMINJAMAN --}}
                    <tr>
                        <td style="text-align: center;">{{ $index + 1 }}</td>
                        <td style="text-align: center;">{{ $kodeVal }}</td>
                        <td>
                            {{ $peminjamVal }}
                            @if(!empty($instansiVal))
                                <br><small style="color: #555;">{{ $instansiVal }}</small>
                            @endif
                        </td>
                        <td>
                            @if(count($sesiList) > 1)
                                <div>{{ $jadwalPemakaianVal }}</div>
                                <div style="font-size: 8.5px; color: #444; margin-top: 2px;">
                                    @foreach($sesiList as $sesi)
                                        <div>{{ $sesi['tanggal'] }}@if(!empty($sesi['jam'])) ({{ $sesi['jam'] }})@endif</div>
                                    @endforeach
                                </div>
                            @else
                                <div>{{ $jadwalPemakaianVal }}</div>
                                @if(!empty($waktuVal))
                                    <div style="font-size: 8.5px; color: #444;">{{ $waktuVal }}</div>
                                @endif
                            @endif

                            @if(!empty($tglKembaliAktual) && $tglKembaliAktual !== '-')
                                <div style="margin-top: 2px; font-size: 8.5px; color: #555;">
                                    Kembali: {{ $tglKembaliAktual }}
                                </div>
                            @endif
                        </td>
                        <td>
                            @if(count($itemsList) > 1)
                                <ol style="margin: 0; padding-left: 14px; line-height: 1.35; font-size: 9px;">
                                    @foreach($itemsList as $it)
                                        <li>
                                            {{ $it['nama'] }}
                                            @if(!empty($it['kode']) && $it['kode'] !== '-')
                                                <span style="color: #555; font-size: 8px;">({{ $it['kode'] }})</span>
                                            @endif
                                        </li>
                                    @endforeach
                                </ol>
                            @else
                                {{ $itemsList[0]['nama'] ?? '-' }}
                                @if(!empty($itemsList[0]['kode']) && $itemsList[0]['kode'] !== '-')
                                    <br><small style="color: #555; font-size: 8.5px;">{{ $itemsList[0]['kode'] }}</small>
                                @endif
                            @endif
                        </td>
                        <td>{{ $keperluanVal }}</td>
                        <td style="text-align: center;">
                            @if($isRuangan)
                                -
                            @else
                                {{ $kondisiKembaliVal }}
                                @if(!empty($cleanCatatan))
                                    <br><small style="color: #555; font-size: 8px;">Catatan: {{ $cleanCatatan }}</small>
                                @endif
                            @endif
                        </td>
                        <td style="{{ ($isRuangan || empty($diterimaOlehVal) || $diterimaOlehVal === '-') ? 'text-align: center;' : '' }}">
                            @if($isRuangan || empty($diterimaOlehVal) || $diterimaOlehVal === '-')
                                -
                            @else
                                {{ $diterimaOlehVal }}
                                <br><small style="color: #555; font-size: 8.5px;">Petugas</small>
                            @endif
                        </td>
                    </tr>

                @else
                    {{-- ROW LAPORAN TERPADU / SEMUA --}}
                    <tr>
                        <td style="text-align: center;">{{ $index + 1 }}</td>
                        <td style="text-align: center;">{{ $kodeVal }}</td>
                        <td>
                            {{ $peminjamVal }}
                            @if(!empty($instansiVal))
                                <br><small style="color: #555;">{{ $instansiVal }}</small>
                            @endif
                        </td>
                        <td>
                            @if(count($sesiList) > 1)
                                <div>{{ $jadwalPemakaianVal }}</div>
                                <div style="font-size: 8.5px; color: #444; margin-top: 2px;">
                                    @foreach($sesiList as $sesi)
                                        <div>{{ $sesi['tanggal'] }}@if(!empty($sesi['jam'])) ({{ $sesi['jam'] }})@endif</div>
                                    @endforeach
                                </div>
                            @else
                                <div>{{ $jadwalPemakaianVal }}</div>
                                @if(!empty($waktuVal))
                                    <div style="font-size: 8.5px; color: #444;">{{ $waktuVal }}</div>
                                @endif
                            @endif
                        </td>
                        <td>
                            @if(count($itemsList) > 1)
                                <ol style="margin: 0; padding-left: 14px; line-height: 1.35; font-size: 9px;">
                                    @foreach($itemsList as $it)
                                        <li>
                                            {{ $it['nama'] }}
                                            @if(!empty($it['kode']) && $it['kode'] !== '-')
                                                <span style="color: #555; font-size: 8px;">({{ $it['kode'] }})</span>
                                            @endif
                                        </li>
                                    @endforeach
                                </ol>
                            @else
                                {{ $itemsList[0]['nama'] ?? '-' }}
                                @if(!empty($itemsList[0]['kode']) && $itemsList[0]['kode'] !== '-')
                                    <br><small style="color: #555; font-size: 8.5px;">{{ $itemsList[0]['kode'] }}</small>
                                @endif
                            @endif
                        </td>
                        <td>{{ $keperluanVal }}</td>
                        <td style="text-align: center;">
                            {{ $statusVal }}
                        </td>
                        <td style="text-align: center;">
                            @if($isRuangan)
                                -
                            @else
                                {{ $kondisiKembaliVal }}
                                @if(!empty($cleanCatatan))
                                    <br><small style="color: #555; font-size: 8px;">Catatan: {{ $cleanCatatan }}</small>
                                @endif
                            @endif
                        </td>
                    </tr>
                @endif

            @empty
                <tr>
                    <td colspan="8" style="text-align: center; padding: 18px; color: #64748b;">
                        Tidak ada catatan data peminjaman yang sesuai.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    {{-- ===== BLOK TANDA TANGAN RESMI WAKA SARPRAS ===== --}}
    <div style="margin-top: 25px; page-break-inside: avoid;">
        <table class="ttd-table" style="width: 100%;">
            <tr>
                <td style="width: 60%;"></td>
                <td style="width: 40%; text-align: center;">
                    Gorontalo, {{ \Carbon\Carbon::now()->translatedFormat('d F Y') }}<br>
                    <strong>Waka Sarana &amp; Prasarana</strong>
                    <div style="height: 48px; margin: 4px auto; text-align: center;">
                        {!! \App\Services\QrCodeService::generateWakaQrHtml('peminjaman') !!}
                    </div>
                    <strong><u>Sendy Trias Nugraha, S.Kom</u></strong><br>
                    NIP. 198301042015021001
                </td>
            </tr>
        </table>
    </div>
</body>
</html>
