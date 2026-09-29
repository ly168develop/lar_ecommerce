<?php

declare(strict_types=1);

namespace App\Enums;

enum ActiveStatus: string
{
    case Active = 'active';
    case Inactive = 'inactive';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Hiển thị',
            self::Inactive => 'Ẩn',
        };
    }

    /** Bootstrap contextual colour. */
    public function color(): string
    {
        return match ($this) {
            self::Active => 'success',
            self::Inactive => 'secondary',
        };
    }
}
