<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
</head>

<body>
    @php
        $tglCetak = \Carbon\Carbon::now()->translatedFormat('d F Y');
        $namaUser = auth()->user()?->name ?? 'Pengurus Barang Sarpras';
        $namaBulan = $bulan ? \Carbon\Carbon::create()->month((int) $bulan)->translatedFormat('F') : null;
        $totalJumlah = $pengeluaran->sum('jumlah');
    @endphp

    <table>
        <thead>
            <tr>
                <th colspan="9" style="font-size: 14pt; font-weight: bold; text-align: center;">
                    BUKU CATATAN PENGELUARAN BARANG HABIS PAKAI (BHP)
                </th>
            </tr>
            <tr>
                <th colspan="9" style="font-size: 11pt; font-weight: bold; text-align: center;">
                    SMK NEGERI 1 GORONTALO
                </th>
            </tr>
            <tr>
                <th colspan="9" style="font-size: 10pt; font-weight: bold; text-align: center; color: #475569;">
                    @if($namaBulan)
                        Periode: Bulan {{ $namaBulan }} Tahun {{ $tahun }}
                    @else
                        Periode: Tahun {{ $tahun }}
                    @endif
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
                <th style="border: 1px solid #000; text-align: center; width: 35px;">NO</th>
                <th style="border: 1px solid #000; text-align: center;">TGL KELUAR</th>
                <th style="border: 1px solid #000; text-align: center;">KODE BARANG</th>
                <th style="border: 1px solid #000; text-align: left;">NAMA BARANG</th>
                <th style="border: 1px solid #000; text-align: center;">JUMLAH</th>
                <th style="border: 1px solid #000; text-align: center;">SATUAN</th>
                <th style="border: 1px solid #000; text-align: left;">PENERIMA</th>
                <th style="border: 1px solid #000; text-align: center;">TTD PENERIMA</th>
                <th style="border: 1px solid #000; text-align: left;">KETERANGAN</th>
            </tr>
        </thead>
        <tbody>
            @forelse($pengeluaran as $index => $item)
                @php
                    $tgl = $item->tanggal_keluar ? \Carbon\Carbon::parse($item->tanggal_keluar)->format('d/m/Y') : '-';
                    $namaBarang = $item->aset->nama_aset ?? '-';
                    $kodeBarang = $item->aset->kode_barang ?? ($item->aset->kode_aset ?? '-');
                    $satuan = $item->satuan ?? ($item->aset->satuan ?? 'Pcs');
                @endphp
                <tr>
                    <td style="border: 1px solid #000; text-align: center; font-weight: bold;">
                        {{ $item->no_urut ?? ($index + 1) }}</td>
                    <td style="border: 1px solid #000; text-align: center;">{{ $tgl }}</td>
                    <td style="border: 1px solid #000; text-align: center; font-family: monospace;">{{ $kodeBarang }}</td>
                    <td style="border: 1px solid #000; font-weight: bold;">{{ $namaBarang }}</td>
                    <td style="border: 1px solid #000; text-align: center; font-weight: bold;">{{ $item->jumlah }}</td>
                    <td style="border: 1px solid #000; text-align: center;">{{ $satuan }}</td>
                    <td style="border: 1px solid #000; font-weight: bold;">{{ $item->penerima }}</td>
                    <td style="border: 1px solid #000; text-align: center; color: #475569;">
                        {{ !empty($item->ttd_penerima) ? '[Sudah Paraf]' : '( .................... )' }}
                    </td>
                    <td style="border: 1px solid #000;">{{ $item->keterangan ?: '-' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="9"
                        style="border: 1px solid #000; text-align: center; padding: 16px; color: #64748b; font-style: italic;">
                        Tidak ada catatan pengeluaran barang habis pakai pada periode ini.
                    </td>
                </tr>
            @endforelse

            <!-- Baris Total Persis PDF -->
            <tr style="background-color: #f8fafc; font-weight: bold;">
                <td colspan="4" style="border: 1px solid #000; text-align: right; padding: 6px;">TOTAL PENGELUARAN
                    TERCATAT:</td>
                <td style="border: 1px solid #000; text-align: center;">{{ $totalJumlah }}</td>
                <td style="border: 1px solid #000; text-align: center;">Unit/Pcs</td>
                <td colspan="3" style="border: 1px solid #000; font-size: 9pt; color: #475569;">
                    {{ $pengeluaran->count() }} transaksi pengeluaran
                </td>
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