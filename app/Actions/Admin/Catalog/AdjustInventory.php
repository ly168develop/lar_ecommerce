<?php

declare(strict_types=1);

namespace App\Actions\Admin\Catalog;

use App\Models\Inventory;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\InventoryService;
use Illuminate\Support\Facades\DB;

class AdjustInventory
{
    public function __construct(
        private readonly InventoryService $inventory,
        private readonly AuditLogger $audit,
    ) {}

    public function receive(Inventory $inventory, int $quantity, ?string $note, User $by): void
    {
        $this->inventory->receive($inventory->product, $inventory->variant, $quantity, $note, $by);
    }

    public function adjustTo(Inventory $inventory, int $quantity, string $reason, User $by): void
    {
        $this->inventory->adjustTo($inventory->product, $inventory->variant, $quantity, $reason, $by);
    }

    public function setThreshold(Inventory $inventory, int $threshold): void
    {
        DB::transaction(function () use ($inventory, $threshold): void {
            $before = ['low_stock_threshold' => $inventory->low_stock_threshold];
            $inventory->update(['low_stock_threshold' => $threshold]);
            $this->audit->recordChanges('update', $inventory, $before, ['low_stock_threshold' => $threshold]);
        });
    }
}
