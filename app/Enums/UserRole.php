<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';

    case Manager = 'manager';

    case Buyer = 'buyer';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Администратор',
            self::Manager => 'Менеджер',
            self::Buyer => 'Покупатель',
        };
    }

    public static function assignable(): array
    {
        return [self::Buyer, self::Manager];
    }
}
