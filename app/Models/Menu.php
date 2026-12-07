<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Menu extends Model
{
    use HasFactory;

    protected $fillable = [
        'category_id',
        'name',
        'description',
        'price',
        'stock',
        'image',
        'is_available',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'stock' => 'integer',
            'is_available' => 'boolean',
        ];
    }

    /**
     * Atur stok menu dan sinkronkan status ketersediaan (0 = habis, > 0 = tersedia).
     */
    public function adjustStock(int $newStock): void
    {
        $clamped = max(0, $newStock);

        $this->update([
            'stock' => $clamped,
            'is_available' => $clamped > 0,
        ]);
    }

    /**
     * Kurangi stok saat produk terjual dan otomatis tandai habis jika menjadi 0.
     */
    public function deductStock(int $quantity): void
    {
        $this->adjustStock($this->stock - max(0, $quantity));
    }

    /**
     * Kembalikan stok saat pesanan dibatalkan dan otomatis aktifkan jika menjadi > 0.
     */
    public function restoreStock(int $quantity): void
    {
        $this->adjustStock($this->stock + max(0, $quantity));
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function variants(): HasMany
    {
        return $this->hasMany(MenuVariant::class);
    }

    public function orderDetails(): HasMany
    {
        return $this->hasMany(OrderDetail::class);
    }

    public function getFormattedPriceAttribute(): string
    {
        return 'Rp '.number_format($this->price, 0, ',', '.');
    }
}
