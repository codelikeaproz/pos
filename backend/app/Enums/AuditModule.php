<?php

namespace App\Enums;

enum AuditModule: string
{
    case Authentication = 'AUTHENTICATION';
    case UserManagement = 'USER_MANAGEMENT';
    case CustomerManagement = 'CUSTOMER_MANAGEMENT';
    case StationManagement = 'STATION_MANAGEMENT';
    case ProductManagement = 'PRODUCT_MANAGEMENT';
    case Price = 'PRICE';
    case StationInventory = 'STATION_INVENTORY';
    case Production = 'PRODUCTION';
    case Spoilage = 'SPOILAGE';
    case Pos = 'POS';
    case MiscOrders = 'MISC_ORDERS';
    case CreditMonitoring = 'CREDIT_MONITORING';
    case OrTransactions = 'OR_TRANSACTIONS';
    case Refund = 'REFUND';
    case SaleRemittance = 'SALE_REMITTANCE';
    case Reports = 'REPORTS';
    case Profile = 'PROFILE';

    public function category(): string
    {
        return match ($this) {
            self::Pos, self::MiscOrders, self::CreditMonitoring, self::OrTransactions,
            self::Refund, self::SaleRemittance => 'Transactions',
            self::ProductManagement, self::Price, self::StationInventory, self::Production,
            self::Spoilage => 'Operations',
            self::UserManagement, self::CustomerManagement, self::StationManagement,
            self::Profile, self::Reports => 'Administration',
            self::Authentication => 'Authentication',
        };
    }
}
