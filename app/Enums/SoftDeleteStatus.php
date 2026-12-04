<?php

namespace App\Enums;

enum SoftDeleteStatus: string
{
    case Active = 'active';
    case Inactive = 'inactive';

    /**
     * @return array<string>
     */
    public static function all(): array
    {
        return [
            self::Active->value,
            self::Inactive->value,
        ];
    }
}
