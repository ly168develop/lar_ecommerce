<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PaymentTransactionType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['payment_id', 'type', 'provider_ref', 'amount', 'status', 'request', 'response', 'idempotency_key'])]
class PaymentTransaction extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'type' => PaymentTransactionType::class,
            'amount' => 'integer',
            'request' => 'array',
            'response' => 'array',
        ];
    }

    /** @return BelongsTo<Payment, $this> */
    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }
}
