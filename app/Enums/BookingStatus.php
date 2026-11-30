<?php

namespace App\Enums;

enum BookingStatus: string
{
    case Pending = 'pending';

    case Confirmed = 'confirmed';

    case Cancelled = 'cancelled';

    case Expired = 'expired';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Ждёт оплаты',
            self::Confirmed => 'Оплачено',
            self::Cancelled => 'Отменена',
            self::Expired => 'Истекла',
        };
    }

    public function isActive(): bool
    {
        return $this === self::Pending || $this === self::Confirmed;
    }
}
