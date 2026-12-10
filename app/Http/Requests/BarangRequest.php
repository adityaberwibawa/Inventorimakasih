<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class BarangRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->harga)) {
            $this->merge(['harga' => str_replace(',', '.', $this->harga)]);
        }

        if (is_string($this->deskripsi)) {
            $this->merge(['deskripsi' => trim($this->deskripsi) ?: null]);
        }
    }

    public function rules(): array
    {
        return [
            'nama' => ['required', 'string', 'max:150'],
            'kategori_id' => ['required', 'integer', 'exists:kategori,id'],
            'stok' => ['required', 'integer', 'min:0', 'max:1000000'],
            'harga' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
            'deskripsi' => ['nullable', 'string', 'max:5000'],
            'gambar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'hapus_gambar' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'nama.required' => 'Nama barang wajib diisi.',
            'nama.max' => 'Nama barang maksimal 150 karakter.',
            'kategori_id.required' => 'Pilih kategori yang valid.',
            'kategori_id.integer' => 'Pilih kategori yang valid.',
            'kategori_id.exists' => 'Pilih kategori yang valid.',
            'stok.required' => 'Stok harus bilangan bulat antara 0 dan 1.000.000.',
            'stok.integer' => 'Stok harus bilangan bulat antara 0 dan 1.000.000.',
            'stok.min' => 'Stok harus bilangan bulat antara 0 dan 1.000.000.',
            'stok.max' => 'Stok harus bilangan bulat antara 0 dan 1.000.000.',
            'harga.required' => 'Harga harus berupa angka 0 atau lebih.',
            'harga.numeric' => 'Harga harus berupa angka 0 atau lebih.',
            'harga.min' => 'Harga harus berupa angka 0 atau lebih.',
            'harga.max' => 'Harga maksimal Rp 9.999.999.999,99.',
            'deskripsi.max' => 'Deskripsi maksimal 5.000 karakter.',
            'gambar.image' => 'Foto harus berupa gambar JPG, PNG, atau WEBP maksimal 2 MB.',
            'gambar.mimes' => 'Foto harus berupa gambar JPG, PNG, atau WEBP maksimal 2 MB.',
            'gambar.max' => 'Foto harus berupa gambar JPG, PNG, atau WEBP maksimal 2 MB.',
        ];
    }
}
