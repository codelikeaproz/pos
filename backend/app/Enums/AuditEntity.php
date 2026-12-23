<?php

namespace App\Enums;

enum AuditEntity: string
{
    case Order = 'ORDER';
    case Refund = 'REFUND';
    case CreditPayment = 'CREDIT_PAYMENT';
    case Production = 'PRODUCTION';
    case Product = 'PRODUCT';
    case Price = 'PRICE';
    case Station = 'STATION';
    case User = 'USER';
    case Customer = 'CUSTOMER';
    case SaleRemittance = 'SALE_REMITTANCE';
    case StationItem = 'STATION_ITEM';
    case Spoilage = 'SPOILAGE';
}
