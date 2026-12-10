<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Barang;
use Illuminate\Http\Request;

trait HandlesFotoBarang
{
    protected function simpanFotoBaru(Request $request): ?string
    {
        return $request->file('gambar')?->store('barang', 'public');
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function perbaruiFoto(Request $request, Barang $barang, array $data): array
    {
        if ($request->hasFile('gambar')) {
            $data['gambar'] = $request->file('gambar')->store('barang', 'public');
        } elseif ($request->boolean('hapus_gambar')) {
            $data['gambar'] = null;
        }

        return $data;
    }
}
