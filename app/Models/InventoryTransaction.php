<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\InventoryTransactionType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

#[Fillable(['inventory_id', 'type', 'quantity_change', 'quantity_after', 'reference_type', 'reference_id', 'note', 'created_by'])]
class InventoryTransaction extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'type' => InventoryTransactionType::class,
            'quantity_change' => 'integer',
            'quantity_after' => 'integer',
        ];
    }

    /** @return BelongsTo<Inventory, $this> */
    public function inventory(): BelongsTo
    {
        return $this->belongsTo(Inventory::class);
    }

    /** @return MorphTo<Model, $this> */
    public function reference(): MorphTo
    {
        return $this->morphTo();
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
