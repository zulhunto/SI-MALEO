<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePeminjamanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // atau cek permission di sini, misal $this->user()->can('create', Peminjaman::class)
    }

    public function rules(): array
    {
        return [
            'tipe' => 'required|in:aset,ruangan',
            'aset_id' => [
                'required_if:tipe,aset',
                'nullable',
                Rule::exists('aset', 'id')->where('status', 'tersedia'),
            ],
            'ruangan_id' => 'required_if:tipe,ruangan|nullable|exists:ruangan,id',
            'jumlah' => 'required|integer|min:1',
            'keperluan' => 'required|string',
            'tanggal_pinjam' => 'required|date',
            'tanggal_kembali_rencana' => 'required|date|after_or_equal:tanggal_pinjam',
        ];
    }

    public function messages(): array
    {
        return [
            'aset_id.exists' => 'Aset yang dipilih tidak ditemukan atau sedang tidak tersedia untuk dipinjam.',
        ];
    }
}