<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
</head>

<body>
    @php
        $tglCetak = \Carbon\Carbon::now()->translatedFormat('d F Y');
        $namaUser = auth()->user()?->name ?? 'Pengurus Barang Sarpras';
        $totalBiaya = $pemeliharaan->sum('biaya');
        $statusMap = ['terjadwal' => 'Terjadwal', 'proses' => 'Proses', 'selesai' => 'Selesai'];
        $jenisMap = ['perbaikan' => 'Perbaikan', 'servis_rutin' => 'Servis Rutin', 'inspeksi' => 'Inspeksi'];
    @endphp

    <table>
        <thead>
            <tr>
                <th colspan="9" style="font-size: 14pt; font-weight: bold; text-align: center;">
                    LAPORAN PEMELIHARAAN &amp; PERBAIKAN ASET
                </th>
            </tr>
            <tr>
                <th colspan="9" style="font-size: 11pt; font-weight: bold; text-align: center;">
                    SMK NEGERI 1 GORONTALO
                </th>
            </tr>
            <tr>
                <th colspan="9" style="font-size: 9pt; color: #475569; text-align: center;">
                    Sistem Informasi Manajemen Aset, Layanan, dan Evaluasi Operasional (MALEO)
                </th>
            </tr>
            <tr>
                <th colspan="9" style="font-size: 8pt; color: #64748b; text-align: center;">
                    Dicetak Tanggal: {{ $tglCetak }} | Oleh: {{ $namaUser }}
                </th>
            </tr>
            <tr>
                <th colspan="9"></th>
            </tr>

            <!-- Header Tabel Persis PDF -->
            <tr style="background-color: #f1f5f9; font-weight: bold; text-align: center;">
                <th style="border: 1px solid #000; text-align: center; width: 35px;">No</th>
                <th style="border: 1px solid #000; text-align: center;">Tanggal</th>
                <th style="border: 1px solid #000; text-align: center;">Kode Aset</th>
                <th style="border: 1px solid #000; text-align: left;">Nama Aset</th>
                <th style="border: 1px solid #000; text-align: center;">Kategori</th>
                <th style="border: 1px solid #000; text-align: center;">Jenis Pemeliharaan</th>
                <th style="border: 1px solid #000; text-align: center;">Teknisi / Petugas</th>
                <th style="border: 1px solid #000; text-align: right;">Biaya (Rp)</th>
                <th style="border: 1px solid #000; text-align: center;">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($pemeliharaan as $index => $item)
                <tr>
                    <td style="border: 1px solid #000; text-align: center;">{{ $index + 1 }}</td>
                    <td style="border: 1px solid #000; text-align: center;">
                        {{ $item->tanggal_mulai ? \Carbon\Carbon::parse($item->tanggal_mulai)->format('d/m/Y') : '-' }}</td>
                    <td style="border: 1px solid #000; text-align: center; font-family: monospace;">
                        {{ $item->target_tipe === 'ruangan' ? ($item->ruangan->kode_ruangan ?? '-') : ($item->aset->kode_aset ?? '-') }}</td>
                    <td style="border: 1px solid #000; font-weight: bold;">{{ $item->target_tipe === 'ruangan' ? ($item->ruangan->nama_ruangan ?? '-') : ($item->aset->nama_aset ?? '-') }}</td>
                    <td style="border: 1px solid #000; text-align: center;">{{ $item->target_tipe === 'ruangan' ? 'Ruangan' : ($item->aset->kategori ?? '-') }}</td>
                    <td style="border: 1px solid #000; text-align: center;">
                        {{ $jenisMap[$item->jenis_pemeliharaan] ?? $item->jenis_pemeliharaan }}</td>
                    <td style="border: 1px solid #000; text-align: center;">
                        {{ $item->teknisi ?: ($item->petugas->name ?? 'Teknisi Internal') }}</td>
                    <td style="border: 1px solid #000; text-align: right;">{{ (float) ($item->biaya ?? 0) }}</td>
                    <td style="border: 1px solid #000; text-align: center; font-weight: bold;">
                        {{ $statusMap[$item->status] ?? ucfirst($item->status ?? 'Terjadwal') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="9"
                        style="border: 1px solid #000; text-align: center; padding: 16px; color: #64748b; font-style: italic;">
                        Tidak ada catatan pemeliharaan yang terdaftar.
                    </td>
                </tr>
            @endforelse

            <!-- Baris Total Persis PDF -->
            <tr style="background-color: #f8fafc; font-weight: bold;">
                <td colspan="7" style="border: 1px solid #000; text-align: right; padding: 6px;">TOTAL BIAYA
                    PEMELIHARAAN:</td>
                <td style="border: 1px solid #000; text-align: right;">{{ (float) $totalBiaya }}</td>
                <td style="border: 1px solid #000;"></td>
            </tr>
            <tr>
                <td colspan="9"></td>
            </tr>
            <tr>
                <td colspan="9"></td>
            </tr>

            <!-- Blok Tanda Tangan Resmi -->
            <tr>
                <td colspan="6"></td>
                <td colspan="3" style="text-align: center;">Gorontalo, {{ $tglCetak }}</td>
            </tr>
            <tr>
                <td colspan="6"></td>
                <td colspan="3" style="text-align: center; font-weight: bold;">Waka Sarana &amp; Prasarana</td>
            </tr>
            <tr>
                <td colspan="6"></td>
                <td colspan="3" style="text-align: center; height: 55px; vertical-align: middle;">
                    <img src="{{ public_path('ttd waka sarpras/ttd sendy trias nugraha_wakasarpras.png') }}" width="110" height="50" />
                </td>
            </tr>
            <tr>
                <td colspan="6"></td>
                <td colspan="3" style="text-align: center; font-weight: bold; text-decoration: underline;">
                    Sendy Trias Nugraha, S.Kom
                </td>
            </tr>
            <tr>
                <td colspan="6"></td>
                <td colspan="3" style="text-align: center;">NIP. 198301042015021001</td>
            </tr>
        </tbody>
    </table>
</body>

</html>