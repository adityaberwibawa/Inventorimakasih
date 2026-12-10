<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\Kategori;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\AuthenticatesJwt;
use Tests\TestCase;

class KategoriTest extends TestCase
{
    use AuthenticatesJwt;
    use RefreshDatabase;

    public function test_kategori_index_lists_items(): void
    {
        Kategori::factory()->create(['nama' => 'Elektronik']);

        $this->webLogin()
            ->get('/kategori')
            ->assertOk()
            ->assertSee('Elektronik');
    }

    public function test_kategori_can_be_created_with_valid_data(): void
    {
        $this->webLogin()
            ->post('/kategori', ['nama' => 'Furnitur', 'deskripsi' => 'Perabot ruangan.'])
            ->assertRedirect('/kategori')
            ->assertSessionHas('success');

        $this->assertDatabaseHas('kategori', ['nama' => 'Furnitur']);
    }

    public function test_kategori_name_is_required(): void
    {
        $this->webLogin()
            ->post('/kategori', ['nama' => '', 'deskripsi' => ''])
            ->assertSessionHasErrors('nama');

        $this->assertDatabaseCount('kategori', 0);
    }

    public function test_kategori_can_be_updated(): void
    {
        $kategori = Kategori::factory()->create(['nama' => 'Lama']);

        $this->webLogin()
            ->put('/kategori/'.$kategori->id, ['nama' => 'Baru', 'deskripsi' => ''])
            ->assertRedirect('/kategori');

        $this->assertDatabaseHas('kategori', ['id' => $kategori->id, 'nama' => 'Baru']);
    }

    public function test_kategori_with_barang_cannot_be_deleted(): void
    {
        $kategori = Kategori::factory()->create();
        Barang::factory()->create(['kategori_id' => $kategori->id]);

        $this->webLogin()
            ->delete('/kategori/'.$kategori->id)
            ->assertRedirect('/kategori')
            ->assertSessionHas('error');

        $this->assertDatabaseHas('kategori', ['id' => $kategori->id]);
    }

    public function test_empty_kategori_can_be_deleted(): void
    {
        $kategori = Kategori::factory()->create();

        $this->webLogin()
            ->delete('/kategori/'.$kategori->id)
            ->assertRedirect('/kategori');

        $this->assertDatabaseMissing('kategori', ['id' => $kategori->id]);
    }

    public function test_kategori_api_crud_with_jwt(): void
    {
        $token = $this->apiLogin();

        $this->getJson('/api/kategori')->assertUnauthorized();

        $created = $this->apiAs($token)
            ->postJson('/api/kategori', ['nama' => 'Olahraga', 'deskripsi' => 'Peralatan olahraga.'])
            ->assertCreated()
            ->assertJsonPath('nama', 'Olahraga');

        $id = $created->json('id');

        $this->apiAs($token)->getJson('/api/kategori')->assertOk()->assertJsonCount(1);
        $this->apiAs($token)->getJson('/api/kategori/'.$id)->assertOk()->assertJsonPath('nama', 'Olahraga');
        $this->apiAs($token)->putJson('/api/kategori/'.$id, ['nama' => 'Fitness'])->assertOk();
        $this->apiAs($token)->deleteJson('/api/kategori/'.$id)->assertNoContent();

        $this->assertDatabaseCount('kategori', 0);
    }
}
