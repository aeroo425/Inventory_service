<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreInventoryRequest;
use App\Http\Requests\ReduceStockRequest;
use App\Models\Inventory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\DB;

class InventoryController extends Controller
{
    public function __construct() {}

    // ── CRUD ─────────────────────────────────────────────

    /**
     * GET /inventories
     * Daftar semua inventory, bisa filter by status
     */
    public function index(Request $request)
    {
        $query = Inventory::query();

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        if ($request->boolean('low_stock')) {
            $query->whereIn('status', ['low_stock', 'out_of_stock']);
        }

        return response()->json([
            'data' => $query->orderBy('product_id')->get(),
        ]);
    }

    /**
     * GET /inventories/{id}
     */
    public function show($id)
    {
        return response()->json([
            'data' => Inventory::findOrFail($id),
        ]);
    }

    /**
     * POST /inventories
     * Buat inventory baru — validasi product_id ke product-service
     */
    public function store(StoreInventoryRequest $request)
    {
        // Validasi product_id ke product-service via HTTP
        $product = Http::timeout(5)->get(
            config('services.product_service.url') . '/api/products/' . $request->product_id
        );

        if ($product->failed()) {
            return response()->json([
                'message' => 'Produk tidak ditemukan di product-service',
            ], 404);
        }

        $inventory = Inventory::create([
            'product_id'    => $request->product_id,
            'stock'         => $request->stock,
            'minimum_stock' => $request->minimum_stock,
            'status'        => $request->stock > $request->minimum_stock
                                ? 'available'
                                : ($request->stock > 0 ? 'low_stock' : 'out_of_stock'),
        ]);

        return response()->json([
            'message' => 'Inventory berhasil dibuat',
            'data'    => $inventory,
        ], 201);
    }

    /**
     * PUT /inventories/{id}
     * Update minimum_stock saja (stock diubah lewat addStock/reduceStock)
     */
    public function update(Request $request, $id)
    {
        $request->validate([
            'minimum_stock' => 'required|integer|min:1',
        ]);

        $inventory = Inventory::findOrFail($id);
        $inventory->update(['minimum_stock' => $request->minimum_stock]);

        return response()->json([
            'message' => 'Inventory diperbarui',
            'data'    => $inventory,
        ]);
    }

    /**
     * DELETE /inventories/{id}
     */
    public function destroy($id)
    {
        Inventory::findOrFail($id)->delete();

        return response()->json([
            'message' => 'Inventory dihapus',
        ]);
    }

    // ── Endpoints khusus untuk service lain ──────────────

    /**
     * GET /inventories/product/{productId}
     * Dipanggil oleh cart-service untuk cek stok sebelum add to cart
     */
    public function getStockByProduct($productId)
    {
        $inventory = Inventory::where('product_id', $productId)->first();

        if (!$inventory) {
            return response()->json(['message' => 'Stok tidak ditemukan'], 404);
        }

        return response()->json([
            'product_id'    => $inventory->product_id,
            'stock'         => $inventory->stock,
            'status'        => $inventory->status,
            'is_available'  => $inventory->stock > 0,
        ]);
    }

    /**
     * PATCH /inventories/product/{productId}/reduce
     * Dipanggil oleh payment-service setelah transaksi berhasil
     */
    public function reduceStock(ReduceStockRequest $request, $productId)
    {
        $inventory = Inventory::where('product_id', $productId)->first();

        if (!$inventory) {
            return response()->json(['message' => 'Inventory tidak ditemukan'], 404);
        }

        DB::beginTransaction();
        try {
            $movement = $inventory->reduceStock(
                qty: $request->quantity,
                reference: $request->reference,
                note: $request->note,
            );

            // Publish ke RabbitMQ kalau stok mulai menipis
            // if ($inventory->isLow()) {
            //     $this->mq->publish('stock.alert', [
            //         'product_id'    => $inventory->product_id,
            //         'stock'         => $inventory->stock,
            //         'minimum_stock' => $inventory->minimum_stock,
            //         'status'        => $inventory->status,
            //     ]);
            // }

            DB::commit();

            return response()->json([
                'message'   => 'Stok berhasil dikurangi',
                'data'      => [
                    'product_id'   => $inventory->product_id,
                    'stock_before' => $movement->stock_before,
                    'stock_after'  => $movement->stock_after,
                    'status'       => $inventory->status,
                ],
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    /**
     * PATCH /inventories/product/{productId}/add
     * Stok masuk — barang datang dari supplier
     */
    public function addStock(Request $request, $productId)
    {
        $request->validate([
            'quantity'  => 'required|integer|min:1',
            'reference' => 'nullable|string|max:100',
            'note'      => 'nullable|string|max:255',
        ]);

        $inventory = Inventory::where('product_id', $productId)->firstOrFail();

        DB::beginTransaction();
        try {
            $movement = $inventory->addStock(
                qty: $request->quantity,
                reference: $request->reference,
                note: $request->note,
            );

            DB::commit();

            return response()->json([
                'message' => 'Stok berhasil ditambahkan',
                'data'    => [
                    'product_id'   => $inventory->product_id,
                    'stock_before' => $movement->stock_before,
                    'stock_after'  => $movement->stock_after,
                    'status'       => $inventory->status,
                ],
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    /**
     * GET /inventories/product/{productId}/movements
     * Riwayat keluar-masuk stok
     */
    public function movements($productId)
    {
        $inventory = Inventory::where('product_id', $productId)->firstOrFail();

        return response()->json([
            'data' => $inventory->movements()
                ->latest()
                ->paginate(20),
        ]);
    }

    /**
     * GET /inventories/low-stock
     * List produk yang stoknya menipis — untuk dashboard admin
     */
    public function lowStock()
    {
        return response()->json([
            'data' => Inventory::whereIn('status', ['low_stock', 'out_of_stock'])
                ->orderBy('stock')
                ->get(),
        ]);
    }
}
