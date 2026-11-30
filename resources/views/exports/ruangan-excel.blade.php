<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
</head>
<body>
    @php
        $tglCetak = \Carbon\Carbon::now()->translatedFormat('d F Y');
        $namaUser = auth()->user()?->name ?? 'Pengurus Barang Sarpras';
        $totalKapasitas = $ruangans->sum('kapasitas');
        $totalAset = $ruangans->sum('asets_count');
    @endphp

    <table>
        <thead>
            <tr>
                <th colspan="8" style="font-size: 14pt; font-weight: bold; text-align: center;">
                    LAPORAN DATA RUANGAN &amp; LABORATORIUM
                </th>
            </tr>
            <tr>
                <th colspan="8" style="font-size: 11pt; font-weight: bold; text-align: center;">
                    SMK NEGERI 1 GORONTALO
                </th>
            </tr>
            <tr>
                <th colspan="8" style="font-size: 9pt; color: #475569; text-align: center;">
                    Sistem Informasi Manajemen Aset, Layanan, dan Evaluasi Operasional (MALEO)
                </th>
            </tr>
            <tr>
                <th colspan="8" style="font-size: 8pt; color: #64748b; text-align: center;">
                    Dicetak Tanggal: {{ $tglCetak }} | Oleh: {{ $namaUser }}
                </th>
            </tr>
            <tr>
                <th colspan="8"></th>
            </tr>

            <!-- Header Tabel Persis PDF -->
            <tr style="background-color: #f1f5f9; font-weight: bold; text-align: center;">
                <th style="border: 1px solid #000; text-align: center; width: 35px;">No</th>
                <th style="border: 1px solid #000; text-align: center;">Kode Ruangan</th>
                <th style="border: 1px solid #000; text-align: left;">Nama Ruangan / Lab</th>
                <th style="border: 1px solid #000; text-align: center;">Letak / Lantai</th>
                <th style="border: 1px solid #000; text-align: center;">Kapasitas (Orang)</th>
                <th style="border: 1px solid #000; text-align: center;">Status</th>
                <th style="border: 1px solid #000; text-align: center;">Jumlah Aset</th>
                <th style="border: 1px solid #000; text-align: left;">Program Keahlian</th>
            </tr>
        </thead>
        <tbody>
            @foreach($ruangans as $index => $ruangan)
            <tr>
                <td style="border: 1px solid #000; text-align: center;">{{ $index + 1 }}</td>
                <td style="border: 1px solid #000; text-align: center; font-family: monospace;">{{ $ruangan->kode_ruangan }}</td>
                <td style="border: 1px solid #000; font-weight: bold;">{{ $ruangan->nama_ruangan }}</td>
                <td style="border: 1px solid #000; text-align: center;">{{ $ruangan->lantai ?? '-' }}</td>
                <td style="border: 1px solid #000; text-align: center;">{{ $ruangan->kapasitas ?: 0 }}</td>
                <td style="border: 1px solid #000; text-align: center;">{{ $ruangan->status === 'aktif' ? 'Tersedia' : 'Nonaktif' }}</td>
                <td style="border: 1px solid #000; text-align: center; font-weight: bold;">{{ $ruangan->asets_count ?? 0 }}</td>
                <td style="border: 1px solid #000;">{{ $ruangan->programKeahlian->nama_program_keahlian ?? '-' }}</td>
            </tr>
            @endforeach

            <!-- Baris Total -->
            <tr style="background-color: #f8fafc; font-weight: bold;">
                <td colspan="4" style="border: 1px solid #000; text-align: right; padding: 6px;">TOTAL KESELURUHAN:</td>
                <td style="border: 1px solid #000; text-align: center;">{{ $totalKapasitas }}</td>
                <td style="border: 1px solid #000; text-align: center;">-</td>
                <td style="border: 1px solid #000; text-align: center;">{{ $totalAset }}</td>
                <td style="border: 1px solid #000;"></td>
            </tr>
            <tr>
                <td colspan="8"></td>
            </tr>
            <tr>
                <td colspan="8"></td>
            </tr>

            <!-- Blok Tanda Tangan Resmi Persis PDF -->
            <tr>
                <td colspan="5"></td>
                <td colspan="3" style="text-align: center;">Gorontalo, {{ $tglCetak }}</td>
            </tr>
            <tr>
                <td colspan="5"></td>
                <td colspan="3" style="text-align: center; font-weight: bold;">Waka Sarana &amp; Prasarana</td>
            </tr>
            <tr>
                <td colspan="5"></td>
                <td colspan="3" style="text-align: center; height: 55px; vertical-align: middle;">
                    <img src="{{ public_path('ttd waka sarpras/ttd sendy trias nugraha_wakasarpras.png') }}" width="110" height="50" />
                </td>
            </tr>
            <tr>
                <td colspan="5"></td>
                <td colspan="3" style="text-align: center; font-weight: bold; text-decoration: underline;">
                    Sendy Trias Nugraha, S.Kom
                </td>
            </tr>
            <tr>
                <td colspan="5"></td>
                <td colspan="3" style="text-align: center;">NIP. 198301042015021001</td>
            </tr>
        </tbody>
    </table>
</body>
</html>
