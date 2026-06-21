<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Inventory extends Model
{
    protected $fillable = [
        'product_id',
        'stock',
        'minimum_stock',
        'status',
    ];

    protected $casts = [
        'stock'         => 'integer',
        'minimum_stock' => 'integer',
    ];

    // ── Relations ────────────────────────────────────────
    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    // ── Business Logic ───────────────────────────────────

    /**
     * Kurangi stok, catat movement, update status.
     * Throw exception kalau stok tidak cukup.
     */
    public function reduceStock(int $qty, string $reference = null, string $note = null): StockMovement
    {
        if ($this->stock < $qty) {
            throw new \Exception("Stok tidak cukup. Tersedia: {$this->stock}, diminta: {$qty}");
        }

        $before = $this->stock;
        $this->stock -= $qty;
        $this->status = $this->resolveStatus($this->stock);
        $this->save();

        return $this->movements()->create([
            'product_id'   => $this->product_id,
            'type'         => 'out',
            'quantity'     => $qty,
            'stock_before' => $before,
            'stock_after'  => $this->stock,
            'reference'    => $reference,
            'note'         => $note,
        ]);
    }

    /**
     * Tambah stok masuk.
     */
    public function addStock(int $qty, string $reference = null, string $note = null): StockMovement
    {
        $before = $this->stock;
        $this->stock += $qty;
        $this->status = $this->resolveStatus($this->stock);
        $this->save();

        return $this->movements()->create([
            'product_id'   => $this->product_id,
            'type'         => 'in',
            'quantity'     => $qty,
            'stock_before' => $before,
            'stock_after'  => $this->stock,
            'reference'    => $reference,
            'note'         => $note,
        ]);
    }

    /**
     * Tentukan status berdasarkan jumlah stok.
     */
    private function resolveStatus(int $stock): string
    {
        if ($stock <= 0)                    return 'out_of_stock';
        if ($stock <= $this->minimum_stock) return 'low_stock';
        return 'available';
    }

    public function isLow(): bool
    {
        return $this->stock <= $this->minimum_stock;
    }
}
