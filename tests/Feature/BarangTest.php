<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\Kategori;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\AuthenticatesJwt;
use Tests\TestCase;

class BarangTest extends TestCase
{
    use AuthenticatesJwt;
    use RefreshDatabase;

    public function test_barang_index_shows_stats_and_filters(): void
    {
        $kategori = Kategori::factory()->create(['nama' => 'Elektronik']);
        Barang::factory()->create([
            'kategori_id' => $kategori->id,
            'nama' => 'Laptop',
            'stok' => 3,
            'harga' => 15000000,
        ]);

        $this->webLogin()
            ->get('/barang')
            ->assertOk()
            ->assertSee('Daftar Barang')
            ->assertSee('Laptop')
            ->assertSee('Elektronik')
            ->assertSee('Total Barang')
            ->assertSee('Perlu Restock');
    }

    public function test_barang_can_be_created(): void
    {
        $kategori = Kategori::factory()->create();

        $this->webLogin()
            ->post('/barang', [
                'nama' => 'Mouse',
                'kategori_id' => $kategori->id,
                'stok' => 7,
                'harga' => '125000',
                'deskripsi' => 'Mouse wireless.',
            ])
            ->assertRedirect('/barang')
            ->assertSessionHas('success');

        $this->assertDatabaseHas('barang', [
            'nama' => 'Mouse',
            'kategori_id' => $kategori->id,
            'stok' => 7,
        ]);
    }

    public function test_stok_negative_is_rejected(): void
    {
        $kategori = Kategori::factory()->create();

        $this->webLogin()
            ->post('/barang', [
                'nama' => 'Mouse',
                'kategori_id' => $kategori->id,
                'stok' => -1,
                'harga' => '1000',
            ])
            ->assertSessionHasErrors('stok');

        $this->assertDatabaseCount('barang', 0);
    }

    public function test_harga_with_comma_is_stored_as_decimal(): void
    {
        $kategori = Kategori::factory()->create();

        $this->webLogin()
            ->post('/barang', [
                'nama' => 'Kabel',
                'kategori_id' => $kategori->id,
                'stok' => 2,
                'harga' => '15,5',
            ])
            ->assertRedirect('/barang');

        $this->assertEquals(15.5, (float) Barang::first()->harga);
    }

    public function test_barang_can_be_updated(): void
    {
        $barang = Barang::factory()->create(['nama' => 'Lama']);

        $this->webLogin()
            ->put('/barang/'.$barang->id, [
                'nama' => 'Baru',
                'kategori_id' => $barang->kategori_id,
                'stok' => 9,
                'harga' => '5000',
                'deskripsi' => '',
            ])
            ->assertRedirect('/barang');

        $this->assertDatabaseHas('barang', ['id' => $barang->id, 'nama' => 'Baru', 'stok' => 9]);
    }

    public function test_barang_can_be_deleted(): void
    {
        $barang = Barang::factory()->create();

        $this->webLogin()
            ->delete('/barang/'.$barang->id)
            ->assertRedirect('/barang')
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('barang', ['id' => $barang->id]);
    }

    public function test_export_returns_csv_with_active_filter(): void
    {
        $kategori = Kategori::factory()->create();
        Barang::factory()->create(['kategori_id' => $kategori->id, 'nama' => 'Barang Habis', 'stok' => 0]);
        Barang::factory()->create(['kategori_id' => $kategori->id, 'nama' => 'Barang Aman', 'stok' => 20]);

        $response = $this->webLogin()->get('/barang/export?status=habis');

        $response->assertOk();
        $response->assertDownload('barang-'.date('Y-m-d').'.csv');

        $content = $response->streamedContent();

        $this->assertStringStartsWith("\xEF\xBB\xBF", $content);
        $this->assertStringContainsString('Barang Habis', $content);
        $this->assertStringNotContainsString('Barang Aman', $content);
    }

    public function test_export_neutralizes_formula_cells(): void
    {
        $kategori = Kategori::factory()->create();
        Barang::factory()->create([
            'kategori_id' => $kategori->id,
            'nama' => '=SUM(A1:A2)',
            'stok' => 1,
        ]);

        $content = $this->webLogin()
            ->get('/barang/export')
            ->streamedContent();

        $this->assertStringContainsString("'=SUM(A1:A2)", $content);
    }

    public function test_barang_api_crud_with_jwt(): void
    {
        $token = $this->apiLogin();
        $kategori = Kategori::factory()->create();

        $this->getJson('/api/barang')->assertUnauthorized();

        $created = $this->apiAs($token)
            ->postJson('/api/barang', [
                'nama' => 'Monitor',
                'kategori_id' => $kategori->id,
                'stok' => 4,
                'harga' => '2500000',
                'deskripsi' => 'Monitor 24 inci.',
            ])
            ->assertCreated()
            ->assertJsonPath('nama', 'Monitor');

        $id = $created->json('id');

        $this->apiAs($token)
            ->getJson('/api/barang')
            ->assertOk()
            ->assertJsonStructure(['data', 'meta' => ['total', 'per_page', 'current_page', 'last_page']])
            ->assertJsonCount(1, 'data');

        $this->apiAs($token)->getJson('/api/barang/'.$id)->assertOk()->assertJsonPath('nama', 'Monitor');
        $this->apiAs($token)->putJson('/api/barang/'.$id, [
            'nama' => 'Monitor Baru',
            'kategori_id' => $kategori->id,
            'stok' => 5,
            'harga' => '3000000',
        ])->assertOk();
        $this->apiAs($token)->deleteJson('/api/barang/'.$id)->assertNoContent();

        $this->assertDatabaseCount('barang', 0);
    }
}
