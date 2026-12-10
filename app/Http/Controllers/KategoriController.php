<?php

namespace App\Http\Controllers;

use App\Http\Requests\KategoriRequest;
use App\Models\Kategori;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class KategoriController extends Controller
{
    public function index(): View
    {
        return view('kategori.index', [
            'kategori' => Kategori::withCount('barang')->orderBy('nama')->get(),
        ]);
    }

    public function create(): View
    {
        return view('kategori.create', ['kategori' => new Kategori()]);
    }

    public function store(KategoriRequest $request): RedirectResponse
    {
        $kategori = Kategori::create($request->validated());

        return redirect()
            ->route('kategori.index')
            ->with('success', 'Kategori "'.$kategori->nama.'" berhasil ditambahkan.');
    }

    public function edit(Kategori $kategori): View
    {
        return view('kategori.edit', ['kategori' => $kategori]);
    }

    public function update(KategoriRequest $request, Kategori $kategori): RedirectResponse
    {
        $kategori->update($request->validated());

        return redirect()
            ->route('kategori.index')
            ->with('success', 'Kategori "'.$kategori->nama.'" berhasil diperbarui.');
    }

    public function destroy(Kategori $kategori): RedirectResponse
    {
        try {
            $kategori->delete();
            $message = ['success', 'Kategori "'.$kategori->nama.'" berhasil dihapus.'];
        } catch (QueryException $exception) {
            if ((string) $exception->getCode() !== '23000') {
                throw $exception;
            }

            $message = ['error', 'Kategori "'.$kategori->nama.'" tidak dapat dihapus karena masih memiliki barang.'];
        }

        return redirect()->route('kategori.index')->with($message[0], $message[1]);
    }
}
