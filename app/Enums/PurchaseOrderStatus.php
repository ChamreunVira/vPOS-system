<?php

namespace App\Enums;

enum PurchaseOrderStatus: string
{
    case Pending = 'pending';
    case Received = 'received';
    case Cancelled = 'cancelled';

    /**
     * @return array<string>
     */
    public static function all(): array
    {
        return [
            self::Pending->value,
            self::Received->value,
            self::Cancelled->value,
        ];
    }

    /**
     * Statuses allowed when creating a new purchase order.
     *
     * @return array<string>
     */
    public static function creatable(): array
    {
        return [
            self::Pending->value,
            self::Received->value,
        ];
    }

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Received => 'Received',
            self::Cancelled => 'Cancelled',
        };
    }
}
