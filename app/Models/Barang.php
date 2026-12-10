<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class Barang extends Model
{
    use HasFactory;

    public const STOK_MENIPIS = 5;

    public const PER_PAGE = 10;

    protected $table = 'barang';

    protected $fillable = ['nama', 'kategori_id', 'stok', 'harga', 'deskripsi', 'gambar'];

    protected $appends = ['kode', 'gambar_url'];

    protected function casts(): array
    {
        return [
            'stok' => 'integer',
            'harga' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::deleting(function (Barang $barang) {
            if (filled($barang->gambar)) {
                Storage::disk('public')->delete($barang->gambar);
            }
        });
    }

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(Kategori::class, 'kategori_id');
    }

    public function scopeFilter(Builder $query, array $filters): Builder
    {
        $q = trim((string) ($filters['q'] ?? ''));

        if ($q !== '') {
            $term = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $q).'%';

            $query->where(function (Builder $sub) use ($term) {
                $sub->whereRaw("barang.nama LIKE ? ESCAPE '!'", [$term])
                    ->orWhereRaw("barang.deskripsi LIKE ? ESCAPE '!'", [$term])
                    ->orWhereHas('kategori', fn (Builder $kategori) => $kategori->whereRaw("kategori.nama LIKE ? ESCAPE '!'", [$term]));
            });
        }

        if (! empty($filters['kategori'])) {
            $query->where('barang.kategori_id', $filters['kategori']);
        }

        match ($filters['status'] ?? '') {
            'habis' => $query->where('barang.stok', 0),
            'menipis' => $query->whereBetween('barang.stok', [1, self::STOK_MENIPIS]),
            'aman' => $query->where('barang.stok', '>', self::STOK_MENIPIS),
            'restock' => $query->where('barang.stok', '<=', self::STOK_MENIPIS),
            default => null,
        };

        $sortMap = [
            'created_at' => 'barang.created_at',
            'nama' => 'barang.nama',
            'stok' => 'barang.stok',
            'harga' => 'barang.harga',
        ];

        $sort = $sortMap[$filters['sort'] ?? ''] ?? 'barang.created_at';
        $dir = strtoupper((string) ($filters['dir'] ?? 'DESC')) === 'ASC' ? 'asc' : 'desc';

        return $query->orderBy($sort, $dir)->orderByDesc('barang.id');
    }

    protected function kode(): Attribute
    {
        return Attribute::get(
            fn (): string => 'BRG-'.str_pad((string) $this->id, 4, '0', STR_PAD_LEFT)
        );
    }

    protected function gambarUrl(): Attribute
    {
        return Attribute::get(
            fn (): ?string => filled($this->gambar) ? Storage::disk('public')->url($this->gambar) : null
        );
    }
}
