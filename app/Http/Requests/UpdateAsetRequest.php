<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAsetRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $asetId = $this->route('id') ?? $this->route('aset');
        $isHabisPakai = ($this->input('jenis') === 'Barang Habis Pakai');

        return [
            'nama_aset'              => 'required|string|max:255',
            'kode_barang'            => 'nullable|string|max:100',
            'nomor_register'         => 'nullable|string|max:100',
            'spesifikasi'            => 'nullable|string',
            'merek_tipe'             => 'nullable|string|max:255',
            'jumlah'                 => $isHabisPakai ? 'nullable|integer|min:0' : 'required|integer|min:1',
            'jumlah_kemasan'         => 'nullable|integer|min:0',
            'satuan_kemasan'         => 'nullable|string|max:100',
            'isi_per_kemasan'        => 'nullable|integer|min:1',
            'satuan'                 => 'required|string|max:100',
            'harga_satuan_perolehan' => 'nullable|numeric|min:0',
            'harga_kemasan'          => 'nullable|numeric|min:0',
            'cara_perolehan'         => 'nullable|string|max:255',
            'tanggal_perolehan'      => 'nullable|date',
            'tahun_pengadaan'        => 'nullable|string|max:4',
            'penanggung_jawab'       => 'nullable|string|max:255',
            'ba'                     => 'nullable|string|max:255',
            'kondisi_barang'         => $isHabisPakai ? 'nullable|string' : 'required|in:Baik,Rusak Ringan,Rusak Berat',
            'catatan_lapangan'       => 'nullable|string|max:255',
            'keterangan'             => 'nullable|string',
            'ruangan_id'             => 'nullable',
            'nama_ruangan_manual'    => 'nullable|string|max:255',
            'program_keahlian_id'    => 'nullable|exists:program_keahlian,id',
            'status'                 => 'nullable|string',
            'kategori'               => 'required|string|max:255',
            'jenis'                  => 'nullable|string|max:255',
            'dokumentasi'            => $this->hasFile('dokumentasi') ? 'nullable|file|mimes:jpg,jpeg,png,webp|max:10240' : 'nullable',
            'tanggal_kadaluarsa'     => 'nullable|date',
            'batas_stok_minimum'     => 'nullable|integer|min:0',
        ];
    }

    /**
     * Custom attribute names for validation messages.
     */
    public function attributes(): array
    {
        return [
            'nama_aset'              => 'Nama Aset',
            'kode_barang'            => 'Kode Barang',
            'nomor_register'         => 'Nomor Register',
            'merek_tipe'             => 'Merek / Tipe',
            'spesifikasi'            => 'Spesifikasi',
            'harga_satuan_perolehan' => 'Harga Satuan Perolehan',
            'cara_perolehan'         => 'Cara Perolehan',
            'tanggal_perolehan'      => 'Tanggal Perolehan',
            'tahun_pengadaan'        => 'Tahun Pengadaan',
            'penanggung_jawab'       => 'Penanggung Jawab',
            'ba'                     => 'Berita Acara (BA)',
            'kondisi_barang'         => 'Kondisi Barang',
            'catatan_lapangan'       => 'Catatan Lapangan',
            'keterangan'             => 'Keterangan',
            'ruangan_id'             => 'Lokasi / Ruangan',
            'dokumentasi'            => 'Dokumentasi',
        ];
    }
}
