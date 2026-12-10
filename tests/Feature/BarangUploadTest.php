<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\Kategori;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\Concerns\AuthenticatesJwt;
use Tests\TestCase;

class BarangUploadTest extends TestCase
{
    use AuthenticatesJwt;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'nama' => 'Laptop',
            'kategori_id' => Kategori::factory()->create()->id,
            'stok' => 3,
            'harga' => '7500000',
            'deskripsi' => 'Laptop kantor.',
        ], $overrides);
    }

    public function test_upload_stores_file_and_path_on_create(): void
    {
        $this->webLogin()
            ->post('/barang', $this->payload([
                'gambar' => UploadedFile::fake()->image('foto.jpg', 800, 600)->size(500),
            ]))
            ->assertRedirect('/barang')
            ->assertSessionHasNoErrors();

        $barang = Barang::first();

        $this->assertStringStartsWith('barang/', $barang->gambar);
        Storage::disk('public')->assertExists($barang->gambar);
        $this->assertNotNull($barang->gambar_url);
    }

    public function test_update_replaces_old_photo_and_deletes_old_file(): void
    {
        $barang = Barang::factory()->create(['gambar' => 'barang/lama.jpg']);
        Storage::disk('public')->put('barang/lama.jpg', 'lama');

        $this->webLogin()
            ->put('/barang/'.$barang->id, $this->payload([
                'nama' => $barang->nama,
                'kategori_id' => $barang->kategori_id,
                'gambar' => UploadedFile::fake()->image('baru.jpg'),
            ]))
            ->assertRedirect('/barang')
            ->assertSessionHasNoErrors();

        $barang->refresh();

        $this->assertNotSame('barang/lama.jpg', $barang->gambar);
        Storage::disk('public')->assertMissing('barang/lama.jpg');
        Storage::disk('public')->assertExists($barang->gambar);
    }

    public function test_update_without_new_photo_keeps_old_photo(): void
    {
        $barang = Barang::factory()->create(['gambar' => 'barang/lama.jpg']);
        Storage::disk('public')->put('barang/lama.jpg', 'lama');

        $this->webLogin()
            ->put('/barang/'.$barang->id, $this->payload([
                'nama' => 'Nama Baru',
                'kategori_id' => $barang->kategori_id,
            ]))
            ->assertRedirect('/barang');

        $barang->refresh();

        $this->assertSame('barang/lama.jpg', $barang->gambar);
        Storage::disk('public')->assertExists('barang/lama.jpg');
    }

    public function test_hapus_gambar_removes_photo(): void
    {
        $barang = Barang::factory()->create(['gambar' => 'barang/lama.jpg']);
        Storage::disk('public')->put('barang/lama.jpg', 'lama');

        $this->webLogin()
            ->put('/barang/'.$barang->id, $this->payload([
                'nama' => $barang->nama,
                'kategori_id' => $barang->kategori_id,
                'hapus_gambar' => '1',
            ]))
            ->assertRedirect('/barang');

        $barang->refresh();

        $this->assertNull($barang->gambar);
        Storage::disk('public')->assertMissing('barang/lama.jpg');
    }

    public function test_deleting_barang_deletes_photo_file(): void
    {
        $barang = Barang::factory()->create(['gambar' => 'barang/lama.jpg']);
        Storage::disk('public')->put('barang/lama.jpg', 'lama');

        $this->webLogin()
            ->delete('/barang/'.$barang->id)
            ->assertRedirect('/barang');

        Storage::disk('public')->assertMissing('barang/lama.jpg');
    }

    public function test_non_image_file_is_rejected(): void
    {
        $this->webLogin()
            ->post('/barang', $this->payload([
                'gambar' => UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'),
            ]))
            ->assertSessionHasErrors('gambar');

        $this->assertDatabaseCount('barang', 0);
        Storage::disk('public')->assertDirectoryEmpty('barang');
    }

    public function test_file_larger_than_two_mb_is_rejected(): void
    {
        $this->webLogin()
            ->post('/barang', $this->payload([
                'gambar' => UploadedFile::fake()->image('besar.jpg')->size(3000),
            ]))
            ->assertSessionHasErrors('gambar');

        $this->assertDatabaseCount('barang', 0);
        Storage::disk('public')->assertDirectoryEmpty('barang');
    }

    public function test_failed_create_does_not_leave_orphan_file(): void
    {
        $this->webLogin();

        Event::listen('eloquent.creating: '.Barang::class, function () {
            throw new RuntimeException('boom');
        });

        try {
            $this->post('/barang', $this->payload([
                'gambar' => UploadedFile::fake()->image('foto.jpg'),
            ]));

            $this->fail('Penyimpanan seharusnya gagal.');
        } catch (RuntimeException) {
            // Diharapkan: kegagalan database harus membersihkan file yang sudah tersimpan.
        } finally {
            Event::forget('eloquent.creating: '.Barang::class);
        }

        $this->assertDatabaseCount('barang', 0);
        Storage::disk('public')->assertDirectoryEmpty('barang');
    }
}
