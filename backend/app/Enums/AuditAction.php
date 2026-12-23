<?php

namespace App\Enums;

enum AuditAction: string
{
    case Created = 'CREATED';
    case Updated = 'UPDATED';
    case Activated = 'ACTIVATED';
    case Deactivated = 'DEACTIVATED';
    case Approved = 'APPROVED';
    case Submitted = 'SUBMITTED';
    case Confirmed = 'CONFIRMED';
    case ConfirmedWithVariance = 'CONFIRMED_WITH_VARIANCE';
    case TakenOver = 'TAKEN_OVER';
    case Completed = 'COMPLETED';
    case Voided = 'VOIDED';
    case PartiallyVoided = 'PARTIALLY_VOIDED';
    case RefundRecorded = 'REFUND_RECORDED';
    case RefundHandoverConfirmed = 'REFUND_HANDOVER_CONFIRMED';
    case PaymentRecorded = 'PAYMENT_RECORDED';
    case Remitted = 'REMITTED';
    case LoggedIn = 'LOGGED_IN';
    case LoginFailed = 'LOGIN_FAILED';
    case LoggedOut = 'LOGGED_OUT';
    case RoleChanged = 'ROLE_CHANGED';
    case StationChanged = 'STATION_CHANGED';
    case CreditLimitUpdated = 'CREDIT_LIMIT_UPDATED';
    case Deleted = 'DELETED';
    case ReportGenerated = 'REPORT_GENERATED';
    case PasswordChanged = 'PASSWORD_CHANGED';
    case PasswordReset = 'PASSWORD_RESET';
    case PrintRequested = 'PRINT_REQUESTED';
    case ExportGenerated = 'EXPORT_GENERATED';
}
