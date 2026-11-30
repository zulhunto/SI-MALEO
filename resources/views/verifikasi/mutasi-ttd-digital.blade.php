<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi Berita Acara Mutasi Aset - {{ $baseMutasi->kode_mutasi ?? 'SI MALEO' }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background-color: #f8fafc;
            color: #0f172a;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 24px 16px;
        }

        .verification-container {
            width: 100%;
            max-width: 800px;
            background: #ffffff;
            border-radius: 20px;
            box-shadow: 0 10px 30px -5px rgba(0, 0, 0, 0.05), 0 4px 12px -2px rgba(0, 0, 0, 0.02);
            border: 1px solid #e2e8f0;
            overflow: hidden;
            transition: all 0.2s ease;
        }

        .card-header {
            background: #ffffff;
            padding: 24px 28px 18px;
            text-align: center;
            border-bottom: 1px solid #f1f5f9;
        }

        .logo-wrapper {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 10px;
        }

        .logo-img {
            height: 64px;
            width: auto;
            object-fit: contain;
            filter: drop-shadow(0 4px 8px rgba(0, 0, 0, 0.06));
        }

        .system-title {
            font-size: 19px;
            font-weight: 800;
            color: #1e293b;
            letter-spacing: -0.3px;
        }

        .system-subtitle {
            font-size: 13px;
            color: #64748b;
            margin-top: 3px;
            font-weight: 500;
        }

        .verified-text {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            color: #15803d;
            font-size: 14px;
            font-weight: 800;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            margin-top: 14px;
        }

        .verified-text svg {
            width: 20px;
            height: 20px;
            fill: #15803d;
        }

        .card-body {
            padding: 24px 28px;
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .grid-two-cols {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
        }

        @media (max-width: 640px) {
            .grid-two-cols {
                grid-template-columns: 1fr;
            }
        }

        .signer-box {
            background: #f8fafc;
            border-radius: 16px;
            padding: 16px;
            border: 1px solid #e2e8f0;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .signer-label {
            font-size: 11px;
            font-weight: 700;
            color: #64748b;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .signer-name {
            font-size: 14.5px;
            font-weight: 800;
            color: #0f172a;
        }

        .signer-role {
            font-size: 12px;
            color: #475569;
            margin-top: 2px;
        }

        .signature-preview {
            background: #ffffff;
            border-radius: 12px;
            border: 1px dashed #cbd5e1;
            padding: 10px;
            min-height: 70px;
            display: flex;
            align-items: center;
            justify-content: center;
            text-align: center;
        }

        .signature-preview img {
            max-height: 60px;
            max-width: 100%;
            object-fit: contain;
        }

        .signature-status-text {
            display: flex;
            align-items: center;
            gap: 5px;
            color: #16a34a;
            font-size: 12px;
            font-weight: 700;
        }

        .doc-section-wrapper {
            display: flex;
            flex-direction: column;
        }

        .doc-section-title {
            font-size: 12.5px;
            font-weight: 700;
            color: #334155;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .doc-info-list {
            background: #f8fafc;
            border-radius: 16px;
            padding: 14px 16px;
            border: 1px solid #f1f5f9;
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: space-around;
        }

        .doc-info-row {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            padding: 6px 0;
            font-size: 12.5px;
            border-bottom: 1px solid #edf2f7;
        }

        .doc-info-row:last-child {
            border-bottom: none;
            padding-bottom: 0;
        }
        .doc-info-row:first-child {
            padding-top: 0;
        }

        .info-label {
            color: #64748b;
            font-weight: 500;
            min-width: 115px;
        }

        .info-val {
            color: #0f172a;
            font-weight: 600;
            text-align: right;
            word-break: break-word;
        }

        .items-table-wrapper {
            border: 1px solid #cbd5e1;
            border-radius: 12px;
            overflow: hidden;
            margin-top: 8px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.03);
            background: #ffffff;
        }

        .items-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 12px;
            margin: 0;
        }

        .items-table th {
            background-color: #f1f5f9;
            color: #334155;
            font-weight: 700;
            text-align: left;
            padding: 9px 12px;
            border-bottom: 2px solid #cbd5e1;
            border-right: 1px solid #e2e8f0;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .items-table th:last-child {
            border-right: none;
        }

        .items-table td {
            padding: 9px 12px;
            border-bottom: 1px solid #e2e8f0;
            border-right: 1px solid #e2e8f0;
            color: #1e293b;
            background-color: #ffffff;
            vertical-align: middle;
        }

        .items-table td:last-child {
            border-right: none;
        }

        .items-table tbody tr:nth-child(even) td {
            background-color: #f8fafc;
        }

        .card-footer {
            background: #fafafa;
            border-top: 1px solid #f1f5f9;
            padding: 14px 24px;
            text-align: center;
            font-size: 12px;
            color: #64748b;
            line-height: 1.4;
        }
    </style>
</head>
<body>
    @php
        $appLogo = asset('logo aplikasi/maleo_logo_icon.png');
        $appName = ($appSetting && $appSetting->nama_sistem) ? $appSetting->nama_sistem : 'SI MALEO';
        $appDesc = ($appSetting && $appSetting->deskripsi) ? $appSetting->deskripsi : 'SMK Negeri 1 Gorontalo';
        $tanggalFormat = $baseMutasi->tanggal_mutasi 
            ? \Carbon\Carbon::parse($baseMutasi->tanggal_mutasi)->locale('id')->translatedFormat('l, d F Y') 
            : '-';
        $tahun = $baseMutasi->tanggal_mutasi ? date('Y', strtotime($baseMutasi->tanggal_mutasi)) : date('Y');
        $nomorBast = "BA-MUT/{$tahun}/" . ($baseMutasi->kode_mutasi ?? $baseMutasi->id);
    @endphp

    <div class="verification-container">
        <!-- Header -->
        <div class="card-header">
            <div class="logo-wrapper">
                <img src="{{ $appLogo }}" alt="{{ $appName }}" class="logo-img">
            </div>
            <h1 class="system-title">{{ $appName }}</h1>
            <p class="system-subtitle">{{ $appDesc }}</p>

            <div class="verified-text">
                <svg viewBox="0 0 24 24">
                    <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 15l-5-5 1.41-1.41L10 14.17l7.59-7.59L19 8l-9 9z"/>
                </svg>
                DOKUMEN BERITA ACARA MUTASI TERVERIFIKASI RESMI
            </div>
        </div>

        <!-- Body -->
        <div class="card-body">
            <!-- 2 Kolom Penandatangan (PJ Asal & PJ Baru) -->
            <div class="grid-two-cols">
                <!-- PJ Sebelumnya -->
                <div class="signer-box">
                    <div>
                        <div class="signer-label">Yang Menyerahkan (PJ Ruangan Asal)</div>
                        <div class="signer-name">{{ $baseMutasi->penanggung_jawab_sebelumnya ?: '-' }}</div>
                        <div class="signer-role">{{ $baseMutasi->dariRuangan->nama_ruangan ?? 'Ruangan Asal' }}</div>
                    </div>

                    <div class="signature-preview">
                        @if(!empty($baseMutasi->ttd_penanggung_jawab_sebelumnya))
                            <img src="{{ $baseMutasi->ttd_penanggung_jawab_sebelumnya }}" alt="TTD {{ $baseMutasi->penanggung_jawab_sebelumnya }}">
                        @else
                            <span style="font-size: 11.5px; color: #94a3b8; font-style: italic;">
                                (Tanda tangan digital belum dibubuhkan di sistem)
                            </span>
                        @endif
                    </div>

                    @if(!empty($baseMutasi->ttd_penanggung_jawab_sebelumnya))
                        <div class="signature-status-text">
                            <svg style="width: 15px; height: 15px; fill: currentColor;" viewBox="0 0 24 24">
                                <path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z"/>
                            </svg>
                            Telah Ditandatangani Secara Sah
                        </div>
                    @else
                        <div class="signature-status-text" style="color: #b45309;">
                            <svg style="width: 15px; height: 15px; fill: currentColor;" viewBox="0 0 24 24">
                                <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/>
                            </svg>
                            Menunggu Tanda Tangan
                        </div>
                    @endif
                </div>

                <!-- PJ Baru -->
                <div class="signer-box">
                    <div>
                        <div class="signer-label">Yang Menerima (PJ Ruangan Baru)</div>
                        <div class="signer-name">{{ $baseMutasi->penanggung_jawab_baru ?: '-' }}</div>
                        <div class="signer-role">{{ $baseMutasi->keRuangan->nama_ruangan ?? 'Ruangan Baru' }}</div>
                    </div>

                    <div class="signature-preview">
                        @if(!empty($baseMutasi->ttd_penanggung_jawab_baru))
                            <img src="{{ $baseMutasi->ttd_penanggung_jawab_baru }}" alt="TTD {{ $baseMutasi->penanggung_jawab_baru }}">
                        @else
                            <span style="font-size: 11.5px; color: #94a3b8; font-style: italic;">
                                (Tanda tangan digital belum dibubuhkan di sistem)
                            </span>
                        @endif
                    </div>

                    @if(!empty($baseMutasi->ttd_penanggung_jawab_baru))
                        <div class="signature-status-text">
                            <svg style="width: 15px; height: 15px; fill: currentColor;" viewBox="0 0 24 24">
                                <path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z"/>
                            </svg>
                            Telah Ditandatangani Secara Sah
                        </div>
                    @else
                        <div class="signature-status-text" style="color: #b45309;">
                            <svg style="width: 15px; height: 15px; fill: currentColor;" viewBox="0 0 24 24">
                                <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/>
                            </svg>
                            Menunggu Tanda Tangan
                        </div>
                    @endif
                </div>
            </div>

            <!-- Detail Dokumen & Pengesahan Waka -->
            <div class="doc-section-wrapper">
                <div class="doc-section-title">
                    <svg style="width: 15px; height: 15px; fill: #475569;" viewBox="0 0 24 24">
                        <path d="M14 2H6c-1.1 0-1.99.9-1.99 2L4 20c0 1.1.89 2 1.99 2H18c1.1 0 2-.9 2-2V8l-6-6zm2 16H8v-2h8v2zm0-4H8v-2h8v2zm-3-5V3.5L18.5 9H13z"/>
                    </svg>
                    Informasi Dokumen &amp; Pengesahan Waka Sarpras
                </div>

                <div class="doc-info-list">
                    <div class="doc-info-row">
                        <span class="info-label">Nomor Dokumen</span>
                        <span class="info-val">{{ $nomorBast }}</span>
                    </div>
                    <div class="doc-info-row">
                        <span class="info-label">Kode Mutasi</span>
                        <span class="info-val">{{ $baseMutasi->kode_mutasi ?? '-' }}</span>
                    </div>
                    <div class="doc-info-row">
                        <span class="info-label">Tanggal Pelaksanaan</span>
                        <span class="info-val">{{ $tanggalFormat }}</span>
                    </div>
                    <div class="doc-info-row">
                        <span class="info-label">Ruangan Asal &rarr; Tujuan</span>
                        <span class="info-val">{{ $baseMutasi->dariRuangan?->nama_ruangan ?? '-' }} &rarr; {{ $baseMutasi->keRuangan?->nama_ruangan ?? '-' }}</span>
                    </div>
                    <div class="doc-info-row">
                        <span class="info-label">Disetujui Oleh</span>
                        <span class="info-val">Sendy Trias Nugraha, S.Kom (Waka Sarpras)</span>
                    </div>
                    <div class="doc-info-row">
                        <span class="info-label">Status Mutasi</span>
                        <span class="info-val" style="color: #15803d; font-weight: 700;">&#10003; Resmi Selesai &amp; Lokasi Diperbarui</span>
                    </div>
                    @if($baseMutasi->alasan)
                    <div class="doc-info-row">
                        <span class="info-label">Alasan Mutasi</span>
                        <span class="info-val">{{ $baseMutasi->alasan }}</span>
                    </div>
                    @endif
                </div>
            </div>

            <!-- Daftar Rincian Barang -->
            <div>
                <div class="doc-section-title">
                    <svg style="width: 15px; height: 15px; fill: #475569;" viewBox="0 0 24 24">
                        <path d="M20 2H4c-1 0-2 .9-2 2v3.01c0 .72.43 1.34 1 1.69V20c0 1.1 1.1 2 2 2h14c.9 0 2-.9 2-2V8.7c.57-.35 1-.97 1-1.69V4c0-1.1-1-2-2-2zm-1 18H5V9h14v11zm1-13H4V4h16v3z"/>
                    </svg>
                    Aset yang Dimutasi ({{ count($mutasiList) }} Macam Barang)
                </div>

                <div class="items-table-wrapper">
                    <table class="items-table">
                        <thead>
                            <tr>
                                <th style="width: 8%; text-align: center;">No</th>
                                <th style="width: 25%;">Kode Aset</th>
                                <th style="width: 37%;">Nama Barang</th>
                                <th style="width: 15%; text-align: center;">Kondisi</th>
                                <th style="width: 15%; text-align: right;">Jumlah</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($mutasiList as $idx => $item)
                                <tr>
                                    <td style="text-align: center; font-weight: 600; color: #64748b;">{{ $idx + 1 }}</td>
                                    <td style="font-family: monospace; font-size: 11px; color: #475569; font-weight: 600;">
                                        {{ $item->aset?->kode_aset ?? $item->aset?->kode_barang ?? '-' }}
                                    </td>
                                    <td>
                                        <strong style="color: #0f172a;">{{ $item->aset?->nama_aset ?? '(Aset Dihapus)' }}</strong>
                                        @if($item->aset?->merek_tipe && $item->aset?->merek_tipe !== '-')
                                            <div style="font-size: 11px; color: #64748b;">{{ $item->aset->merek_tipe }}</div>
                                        @endif
                                    </td>
                                    <td style="text-align: center;">
                                        <span style="font-size: 11px; padding: 2.5px 8px; border-radius: 4px; background: #ecfdf5; color: #047857; font-weight: 700;">
                                            {{ $item->aset?->kondisi_barang ?? $item->aset?->kondisi ?? 'Baik' }}
                                        </span>
                                    </td>
                                    <td style="text-align: right; font-weight: 800; color: #1e6b0e; font-size: 12px;">
                                        {{ $item->jumlah ?? 1 }} Unit
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Footer -->
        <div class="card-footer">
            Keabsahan dokumen dan tanda tangan elektronik Berita Acara Mutasi ini terdaftar resmi pada basis data sistem <strong>{{ $appName }}</strong>.
        </div>
    </div>
</body>
</html>

