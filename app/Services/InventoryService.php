<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\InventoryTransactionType;
use App\Exceptions\InsufficientStockException;
use App\Models\Inventory;
use App\Models\InventoryTransaction;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * The only place allowed to change stock. Every change runs in a transaction,
 * locks the inventory row and appends a ledger line (see docs/INVENTORY.md).
 */
class InventoryService
{
    /** Ensure the inventory row for a sellable unit exists (without changing stock). */
    public function ensure(Product $product, ?ProductVariant $variant = null): Inventory
    {
        return DB::transaction(fn () => $this->lock($product, $variant));
    }

    public function receive(Product $product, ?ProductVariant $variant, int $quantity, ?string $note = null, ?User $by = null): InventoryTransaction
    {
        $this->assertPositive($quantity);

        return $this->change($product, $variant, InventoryTransactionType::Purchase, $quantity, null, $note, $by);
    }

    /** Set the on-hand quantity to an absolute value (stock-take correction). */
    public function adjustTo(Product $product, ?ProductVariant $variant, int $newQuantity, string $reason, ?User $by = null): ?InventoryTransaction
    {
        if ($newQuantity < 0) {
            throw new InvalidArgumentException('Số lượng không được âm.');
        }

        return DB::transaction(function () use ($product, $variant, $newQuantity, $reason, $by) {
            $inventory = $this->lock($product, $variant);
            $delta = $newQuantity - $inventory->quantity;

            return $delta === 0
                ? null
                : $this->apply($inventory, InventoryTransactionType::Adjustment, $delta, null, $reason, $by);
        });
    }

    /** @throws InsufficientStockException */
    public function sell(Product $product, ?ProductVariant $variant, int $quantity, ?Model $reference = null): InventoryTransaction
    {
        $this->assertPositive($quantity);

        return $this->change($product, $variant, InventoryTransactionType::Sale, -$quantity, $reference);
    }

    /** Put stock back after a cancellation. */
    public function restockCancelled(Product $product, ?ProductVariant $variant, int $quantity, ?Model $reference = null): InventoryTransaction
    {
        $this->assertPositive($quantity);

        return $this->change($product, $variant, InventoryTransactionType::Cancel, $quantity, $reference);
    }

    /** Put stock back after a customer return. */
    public function restockReturned(Product $product, ?ProductVariant $variant, int $quantity, ?Model $reference = null): InventoryTransaction
    {
        $this->assertPositive($quantity);

        return $this->change($product, $variant, InventoryTransactionType::Return, $quantity, $reference);
    }

    private function change(
        Product $product,
        ?ProductVariant $variant,
        InventoryTransactionType $type,
        int $delta,
        ?Model $reference = null,
        ?string $note = null,
        ?User $by = null,
    ): InventoryTransaction {
        return DB::transaction(fn () => $this->apply($this->lock($product, $variant), $type, $delta, $reference, $note, $by));
    }

    /** Must run inside a transaction with the inventory row locked. */
    private function apply(Inventory $inventory, InventoryTransactionType $type, int $delta, ?Model $reference, ?string $note, ?User $by): InventoryTransaction
    {
        if ($delta < 0 && $inventory->available() < -$delta) {
            throw new InsufficientStockException($inventory->available(), -$delta);
        }

        $inventory->quantity += $delta;
        $inventory->save();

        return $inventory->transactions()->create([
            'type' => $type,
            'quantity_change' => $delta,
            'quantity_after' => $inventory->quantity,
            'reference_type' => $reference?->getMorphClass(),
            'reference_id' => $reference?->getKey(),
            'note' => $note,
            'created_by' => $by?->getKey(),
        ]);
    }

    /**
     * Lock the product row first: it serialises creation of the inventory row
     * (the unique index does not cover NULL variant ids) and stock changes per product.
     */
    private function lock(Product $product, ?ProductVariant $variant): Inventory
    {
        Product::whereKey($product->getKey())->lockForUpdate()->first();

        $inventory = Inventory::firstOrCreate([
            'product_id' => $product->getKey(),
            'variant_id' => $variant?->getKey(),
        ]);

        return Inventory::whereKey($inventory->getKey())->lockForUpdate()->firstOrFail();
    }

    private function assertPositive(int $quantity): void
    {
        if ($quantity <= 0) {
            throw new InvalidArgumentException('Số lượng phải lớn hơn 0.');
        }
    }
}
