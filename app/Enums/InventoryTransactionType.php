<?php

declare(strict_types=1);

namespace App\Enums;

enum InventoryTransactionType: string
{
    case Purchase = 'purchase';
    case Sale = 'sale';
    case Adjustment = 'adjustment';
    case Return = 'return';
    case Cancel = 'cancel';
}
