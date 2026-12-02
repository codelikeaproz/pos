<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Manager = 'manager';
    case EndUser = 'cashier';
    case Accounting = 'accounting';
    case Production = 'production';
    case Costing = 'costing';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin',
            self::Manager => 'Manager',
            self::EndUser => 'Cashier',
            self::Accounting => 'Accounting',
            self::Production => 'Production',
            self::Costing => 'Costing',
        };
    }
}
