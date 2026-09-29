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

    public function label(): string
    {
        return match ($this) {
            self::Purchase => 'Nhập hàng',
            self::Sale => 'Bán hàng',
            self::Adjustment => 'Điều chỉnh',
            self::Return => 'Khách trả hàng',
            self::Cancel => 'Huỷ đơn',
        };
    }
}
