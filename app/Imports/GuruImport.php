<?php

namespace App\Imports;

use App\Models\Guru;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithValidation;
use Illuminate\Database\Eloquent\Model;

class GuruImport implements ToModel, WithHeadingRow, WithValidation
{
    public function model(array $row): Model|array|null
    {
        return new Guru([
            'nama'       => $row['nama'] ?? $row['nama_guru'] ?? null,
        ]);
    }

    public function rules(): array
    {
        return [
            '*.nama' => 'required|string|max:255',
        ];
    }

    public function customValidationMessages()
    {
        return [
            '*.nama.required' => 'Kolom nama guru tidak boleh kosong pada baris tertentu.',
        ];
    }
}
