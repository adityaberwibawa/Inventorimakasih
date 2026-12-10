<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Concerns\HandlesFotoBarang;
use App\Http\Controllers\Concerns\ReadsBarangFilters;
use App\Http\Controllers\Controller;
use App\Http\Requests\BarangRequest;
use App\Models\Barang;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Throwable;

class BarangController extends Controller
{
    use HandlesFotoBarang;
    use ReadsBarangFilters;

    public function index(Request $request): JsonResponse
    {
        $perPage = min(100, max(1, $request->integer('per_page', Barang::PER_PAGE)));

        $barang = Barang::with('kategori')
            ->filter($this->barangFilters($request))
            ->paginate($perPage);

        return response()->json([
            'data' => $barang->items(),
            'meta' => [
                'total' => $barang->total(),
                'per_page' => $barang->perPage(),
                'current_page' => $barang->currentPage(),
                'last_page' => $barang->lastPage(),
            ],
        ]);
    }

    public function store(BarangRequest $request): JsonResponse
    {
        $data = $request->safe()->except(['gambar', 'hapus_gambar']);
        $path = $this->simpanFotoBaru($request);

        try {
            $barang = Barang::create(['gambar' => $path] + $data);
        } catch (Throwable $exception) {
            if ($path !== null) {
                Storage::disk('public')->delete($path);
            }

            throw $exception;
        }

        return response()->json($barang->load('kategori'), 201);
    }

    public function show(Barang $barang): JsonResponse
    {
        return response()->json($barang->load('kategori'));
    }

    public function update(BarangRequest $request, Barang $barang): JsonResponse
    {
        $lama = $barang->gambar;
        $data = $this->perbaruiFoto($request, $barang, $request->safe()->except(['gambar', 'hapus_gambar']));
        $baru = $data['gambar'] ?? $lama;

        try {
            $barang->update($data);
        } catch (Throwable $exception) {
            if ($baru !== $lama && filled($baru)) {
                Storage::disk('public')->delete($baru);
            }

            throw $exception;
        }

        if ($lama !== $barang->gambar && filled($lama)) {
            Storage::disk('public')->delete($lama);
        }

        return response()->json($barang->load('kategori'));
    }

    public function destroy(Barang $barang): Response
    {
        $barang->delete();

        return response()->noContent();
    }
}
