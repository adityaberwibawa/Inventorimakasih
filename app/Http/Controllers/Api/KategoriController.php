<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\KategoriRequest;
use App\Models\Kategori;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class KategoriController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(
            Kategori::withCount('barang')->orderBy('nama')->get()
        );
    }

    public function store(KategoriRequest $request): JsonResponse
    {
        return response()->json(Kategori::create($request->validated()), 201);
    }

    public function show(Kategori $kategori): JsonResponse
    {
        return response()->json($kategori->loadCount('barang'));
    }

    public function update(KategoriRequest $request, Kategori $kategori): JsonResponse
    {
        $kategori->update($request->validated());

        return response()->json($kategori);
    }

    public function destroy(Kategori $kategori): JsonResponse|Response
    {
        try {
            $kategori->delete();
        } catch (QueryException $exception) {
            if ((string) $exception->getCode() !== '23000') {
                throw $exception;
            }

            return response()->json([
                'message' => 'Kategori "'.$kategori->nama.'" tidak dapat dihapus karena masih memiliki barang.',
            ], 422);
        }

        return response()->noContent();
    }
}
