<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Manager = 'manager';
    case EndUser = 'cashier';
    case Accounting = 'accounting';
    case Delivery = 'delivery';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin',
            self::Manager => 'Manager',
            self::EndUser => 'Cashier',
            self::Accounting => 'Accounting',
            self::Delivery => 'Delivery',
        };
    }
}
