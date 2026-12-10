<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Http\Request;

trait ReadsBarangFilters
{
    /**
     * @return array{q: string, kategori: int|null, status: string, sort: string, dir: string}
     */
    protected function barangFilters(Request $request): array
    {
        $q = $request->query('q');
        $status = $request->query('status');
        $sort = $request->query('sort');
        $dir = $request->query('dir');

        $kategori = filter_var($request->query('kategori'), FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]);

        return [
            'q' => is_string($q) ? trim($q) : '',
            'kategori' => $kategori === false ? null : $kategori,
            'status' => is_string($status) && in_array($status, ['habis', 'menipis', 'aman', 'restock'], true) ? $status : '',
            'sort' => is_string($sort) && in_array($sort, ['created_at', 'nama', 'stok', 'harga'], true) ? $sort : 'created_at',
            'dir' => is_string($dir) && strtoupper($dir) === 'ASC' ? 'ASC' : 'DESC',
        ];
    }
}
