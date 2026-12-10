<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\Kategori;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModelTest extends TestCase
{
    use RefreshDatabase;

    private function filters(array $overrides = []): array
    {
        return array_merge([
            'q' => '',
            'kategori' => null,
            'status' => '',
            'sort' => 'created_at',
            'dir' => 'DESC',
        ], $overrides);
    }

    public function test_barang_belongs_to_kategori_and_has_kode(): void
    {
        $kategori = Kategori::factory()->create(['nama' => 'Elektronik']);
        $barang = Barang::factory()->create(['kategori_id' => $kategori->id, 'nama' => 'Laptop']);

        $this->assertTrue($barang->kategori->is($kategori));
        $this->assertSame('BRG-0001', $barang->kode);
    }

    public function test_kategori_cannot_be_deleted_while_it_has_barang(): void
    {
        $kategori = Kategori::factory()->create();
        Barang::factory()->create(['kategori_id' => $kategori->id]);

        $this->expectException(QueryException::class);

        $kategori->delete();
    }

    public function test_filter_status_restock_returns_items_with_stock_at_or_below_five(): void
    {
        $kategori = Kategori::factory()->create();
        Barang::factory()->create(['kategori_id' => $kategori->id, 'stok' => 0]);
        Barang::factory()->create(['kategori_id' => $kategori->id, 'stok' => 5]);
        Barang::factory()->create(['kategori_id' => $kategori->id, 'stok' => 6]);

        $stok = Barang::filter($this->filters(['status' => 'restock']))->pluck('stok')->sort()->values()->all();

        $this->assertSame([0, 5], $stok);
    }

    public function test_filter_search_escapes_like_wildcards(): void
    {
        $kategori = Kategori::factory()->create();
        Barang::factory()->create(['kategori_id' => $kategori->id, 'nama' => 'Laptop']);
        Barang::factory()->create(['kategori_id' => $kategori->id, 'nama' => 'Mouse']);

        $this->assertSame(0, Barang::filter($this->filters(['q' => '%']))->count());
    }
}
