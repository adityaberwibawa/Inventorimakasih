<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\HandlesFotoBarang;
use App\Http\Controllers\Concerns\ReadsBarangFilters;
use App\Http\Requests\BarangRequest;
use App\Models\Barang;
use App\Models\Kategori;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class BarangController extends Controller
{
    use HandlesFotoBarang;
    use ReadsBarangFilters;

    public function index(Request $request): View
    {
        $filters = $this->barangFilters($request);

        $barang = Barang::with('kategori')
            ->filter($filters)
            ->paginate(Barang::PER_PAGE)
            ->withQueryString();

        return view('barang.index', [
            'barang' => $barang,
            'filters' => $filters,
            'kategori' => Kategori::orderBy('nama')->get(),
            'stats' => $this->stats(),
            'lowStockThreshold' => Barang::STOK_MENIPIS,
        ]);
    }

    public function create(): View
    {
        return view('barang.create', [
            'barang' => new Barang(['stok' => 0, 'harga' => 0]),
            'kategori' => Kategori::orderBy('nama')->get(),
        ]);
    }

    public function store(BarangRequest $request): RedirectResponse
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

        return $this->afterSave($barang, 'ditambahkan');
    }

    public function edit(Barang $barang): View
    {
        return view('barang.edit', [
            'barang' => $barang,
            'kategori' => Kategori::orderBy('nama')->get(),
        ]);
    }

    public function update(BarangRequest $request, Barang $barang): RedirectResponse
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

        return $this->afterSave($barang, 'diperbarui');
    }

    public function destroy(Barang $barang): RedirectResponse
    {
        $nama = $barang->nama;
        $barang->delete();

        return redirect()
            ->route('barang.index')
            ->with('success', 'Barang "'.$nama.'" berhasil dihapus.');
    }

    public function export(Request $request): StreamedResponse
    {
        $filters = $this->barangFilters($request);
        $filename = 'barang-'.date('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($filters) {
            $output = fopen('php://output', 'wb');

            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, ['ID', 'Kode', 'Nama', 'Kategori', 'Stok', 'Harga', 'Nilai', 'Deskripsi', 'Dibuat'], ';', '"', '\\');

            Barang::with('kategori')->filter($filters)->chunk(500, function ($rows) use ($output) {
                foreach ($rows as $row) {
                    fputcsv($output, [
                        $row->id,
                        $row->kode,
                        $this->csvValue($row->nama),
                        $this->csvValue($row->kategori->nama),
                        $row->stok,
                        (float) $row->harga,
                        $row->stok * (float) $row->harga,
                        $this->csvValue($row->deskripsi ?? ''),
                        (string) $row->created_at,
                    ], ';', '"', '\\');
                }
            });

            fclose($output);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function afterSave(Barang $barang, string $verb): RedirectResponse
    {
        $redirect = redirect()
            ->route('barang.index')
            ->with('success', 'Barang "'.$barang->nama.'" berhasil '.$verb.'.');

        if ($barang->stok === 0) {
            $redirect->with('warning', 'Stok barang "'.$barang->nama.'" habis. Segera lakukan restock.');
        } elseif ($barang->stok <= Barang::STOK_MENIPIS) {
            $redirect->with('warning', 'Stok barang "'.$barang->nama.'" menipis ('.$barang->stok.'). Pertimbangkan untuk restock.');
        }

        return $redirect;
    }

    private function stats(): array
    {
        return [
            'total_barang' => Barang::count(),
            'total_kategori' => Kategori::count(),
            'nilai_stok' => (float) Barang::selectRaw('COALESCE(SUM(stok * harga), 0) as total')->value('total'),
            'perlu_restock' => Barang::where('stok', '<=', Barang::STOK_MENIPIS)->count(),
        ];
    }

    private function csvValue(mixed $value): string
    {
        $text = (string) $value;

        return preg_match('/^[=+\-@]/', $text) === 1 ? "'".$text : $text;
    }
}
