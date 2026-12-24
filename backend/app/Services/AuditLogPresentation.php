<?php

namespace App\Services;

use App\Enums\AuditAction;
use App\Enums\AuditModule;
use App\Enums\UserRole;
use Carbon\CarbonImmutable;
use stdClass;

class AuditLogPresentation
{
    public const CATEGORIES = ['Transactions', 'Operations', 'Administration', 'Authentication'];

    private const LABELS = [
        'POS:COMPLETED' => 'Cash Sale',
        'MISC_ORDERS:COMPLETED' => 'MISC Sale',
        'CREDIT_MONITORING:PAYMENT_RECORDED' => 'Credit Payment',
        'OR_TRANSACTIONS:PARTIALLY_VOIDED' => 'Partial Void',
        'OR_TRANSACTIONS:VOIDED' => 'Full Void',
        'REFUND:REFUND_RECORDED' => 'Cash Refund',
        'REFUND:REFUND_HANDOVER_CONFIRMED' => 'Refund Cash Returned',
        'SALE_REMITTANCE:REMITTED' => 'Sale Remittance',
        'PRICE:CREATED' => 'Price Updated',
        'PRICE:ACTIVATED' => 'Price Activated',
        'STATION_INVENTORY:UPDATED' => 'Station Inventory Updated',
        'PRODUCTION:TAKEN_OVER' => 'Production Taken Over',
        'SPOILAGE:CREATED' => 'Spoilage Recorded',
        'CUSTOMER_MANAGEMENT:CREDIT_LIMIT_UPDATED' => 'Credit Limit Updated',
        'AUTHENTICATION:LOGGED_IN' => 'Signed In',
        'AUTHENTICATION:LOGIN_FAILED' => 'Sign-in Failed',
        'AUTHENTICATION:LOGGED_OUT' => 'Signed Out',
        'REPORTS:PRINT_REQUESTED' => 'Print Requested',
        'REPORTS:REPORT_GENERATED' => 'Report Generated',
        'REPORTS:EXPORT_GENERATED' => 'Excel Export Generated',
    ];

    private const FIELDS = [
        'item_code' => 'Item Code', 'name' => 'Name', 'unit' => 'Unit', 'shortcut' => 'Shortcut Code',
        'approval' => 'Approval', 'reorder_point' => 'Reorder Point', 'selling_price' => 'Selling Price',
        'amount' => 'Amount', 'quantity' => 'Quantity', 'is_active' => 'Account / Record Status',
        'status' => 'Status', 'subtotal_amount' => 'Subtotal', 'discount_amount' => 'Discount',
        'total_amount' => 'Total Amount', 'cash_received' => 'Cash Received', 'change_amount' => 'Change',
        'outstanding_amount' => 'Outstanding', 'payment_method' => 'Payment Method',
        'transaction_type' => 'Transaction Type', 'senior_count' => 'Senior Customers',
        'customer_count' => 'Customers', 'line_count' => 'Items', 'total_paid' => 'Total Paid',
        'restored_quantity' => 'Restored Quantity', 'cumulative_refund' => 'Total Refunded',
        'remaining_amount' => 'Remaining Amount', 'cash_amount' => 'Cash Amount', 'refund_scope' => 'Refund Scope',
        'confirmed_refund_amount' => 'Confirmed Refund Amount', 'order_count' => 'Orders',
        'original_or' => 'Original O.R.', 'related_reference' => 'Related Reference',
        'funding_source' => 'Funding Source', 'confirmed_at' => 'Confirmed At', 'role' => 'Role',
        'station_name' => 'Assigned Station', 'location' => 'Location', 'credit_limit' => 'Credit Limit',
        'production_date' => 'Production Date', 'incident_date' => 'Incident Date', 'adjustment' => 'Adjustment',
        'reported' => 'Reported Quantity', 'confirmed' => 'Confirmed Quantity', 'variance' => 'Variance',
        'spoiled' => 'Spoiled Quantity', 'before' => 'Previous Stock', 'after' => 'Updated Stock',
        'result' => 'Result', 'note_recorded' => 'Note Recorded', 'reason_recorded' => 'Reason Recorded',
        'has_handover_reference' => 'Handover Reference Recorded', 'has_business_reference' => 'Business Reference Recorded',
        'sessions_revoked' => 'Sessions Revoked', 'password_changed' => 'Password Changed',
        'report' => 'Report', 'from' => 'From', 'to' => 'To', 'record_count' => 'Records Exported',
        'search_applied' => 'Search Applied', 'category_filter' => 'Category Filter', 'activity_filter' => 'Activity Filter',
        'employee_filter_applied' => 'Employee Filter Applied', 'scope' => 'Export Scope',
    ];

    private const MONEY = ['selling_price', 'amount', 'subtotal_amount', 'discount_amount', 'total_amount',
        'cash_received', 'change_amount', 'outstanding_amount', 'total_paid', 'cumulative_refund',
        'remaining_amount', 'cash_amount', 'confirmed_refund_amount', 'credit_limit'];

    public static function activity(string $module, string $action): string
    {
        $event = "$module:$action";
        if (isset(self::LABELS[$event])) {
            return self::LABELS[$event];
        }
        if (AuditModule::tryFrom($module) === null || AuditAction::tryFrom($action) === null) {
            return 'Recorded Activity';
        }

        $subject = match ($module) {
            'USER_MANAGEMENT' => 'User',
            'STATION_MANAGEMENT' => 'Station',
            'CUSTOMER_MANAGEMENT' => 'Customer',
            'PRODUCT_MANAGEMENT' => 'Product',
            default => self::humanize($module),
        };

        return "$subject ".self::humanize($action);
    }

    public static function present(stdClass $row, bool $detail = false): array
    {
        $before = self::decode($row->old_values);
        $after = self::decode($row->new_values);
        $metadata = self::decode($row->metadata);
        $module = AuditModule::tryFrom($row->module);
        $known = $module !== null && AuditAction::tryFrom($row->action) !== null;
        $activity = self::activity($row->module, $row->action);
        $activity = match (true) {
            $row->module === 'POS' && $row->action === 'COMPLETED' && ($after['payment_method'] ?? null) === 'credit' => 'Credit Sale',
            $row->module === 'REPORTS' && $row->action === 'EXPORT_GENERATED' && ($metadata['report'] ?? null) === 'AUDIT_LOGS' => 'Audit Logs Excel Export',
            default => $activity,
        };
        $fields = $known ? self::fields($before, $after) : [];
        $stored = $known ? self::fields([], array_intersect_key($metadata, array_flip([
            'item_code', 'unit', 'original_or', 'related_reference', 'funding_source', 'confirmed_at',
            'reason_recorded', 'has_handover_reference', 'has_business_reference', 'sessions_revoked',
            'password_changed', 'report', 'from', 'to', 'record_count', 'search_applied', 'category_filter',
            'activity_filter', 'employee_filter_applied', 'scope',
        ]))) : [];
        $result = [
            'id' => (int) $row->id,
            'dateTime' => CarbonImmutable::parse($row->created_at, 'UTC')->toIso8601String(),
            'employee' => self::text($row->user_name) ?? 'Unknown User',
            'role' => UserRole::tryFrom($row->user_role ?? '')?->label(),
            'station' => self::text($row->station_name),
            'category' => $module?->category(),
            'activity' => $activity,
            'reference' => is_string($row->reference_number) && preg_match('/\A[A-Za-z0-9][A-Za-z0-9_#\/-]{0,99}\z/D', $row->reference_number)
                ? $row->reference_number : null,
            'summary' => self::summary($row, $fields, $after),
        ];

        if ($detail) {
            $result['fields'] = $fields;
            $result['context'] = $stored;
            $result['items'] = $known && in_array($module, [AuditModule::Production, AuditModule::Spoilage], true)
                ? self::items($before['lines'] ?? [], $after['lines'] ?? []) : [];
        }

        return $result;
    }

    private static function fields(array $before, array $after): array
    {
        $rows = [];
        foreach (self::FIELDS as $key => $label) {
            $old = self::value($key, $before[$key] ?? null);
            $new = self::value($key, $after[$key] ?? null);
            if ($old !== null || $new !== null) {
                $rows[] = ['label' => $label, 'before' => $old, 'after' => $new, 'money' => in_array($key, self::MONEY, true)];
            }
        }

        return $rows;
    }

    private static function items(mixed $before, mixed $after): array
    {
        $lines = [];
        foreach ([$before, $after] as $side => $items) {
            foreach (is_array($items) ? array_slice($items, 0, 100) : [] as $index => $item) {
                if (is_array($item)) {
                    $key = is_int($item['line_id'] ?? null) ? 'line-'.$item['line_id'] : 'index-'.$index;
                    $lines[$key][$side] = array_intersect_key($item, array_flip([
                        'item_code', 'unit', 'reported', 'confirmed', 'variance', 'spoiled', 'before', 'after', 'result', 'note_recorded',
                    ]));
                }
            }
        }

        return array_map(fn ($line) => self::fields($line[0] ?? [], $line[1] ?? []), array_values($lines));
    }

    private static function summary(stdClass $row, array $fields, array $after): string
    {
        if ($row->module === 'AUTHENTICATION') {
            return match ($row->action) {
                'LOGGED_IN' => 'Successful',
                'LOGIN_FAILED' => 'Sign-in unsuccessful',
                'LOGGED_OUT' => 'Session ended',
                default => '—',
            };
        }
        $priority = match ($row->module) {
            'PRICE' => ['Selling Price'],
            'CUSTOMER_MANAGEMENT' => ['Credit Limit'],
            'USER_MANAGEMENT', 'PROFILE' => ['Role', 'Account / Record Status', 'Assigned Station'],
            'POS', 'MISC_ORDERS' => ['Total Amount'],
            'REFUND', 'SALE_REMITTANCE' => ['Amount', 'Cash Amount'],
            'CREDIT_MONITORING', 'OR_TRANSACTIONS' => ['Amount', 'Total Amount'],
            default => [],
        };
        foreach ($priority as $label) {
            foreach ($fields as $field) {
                if ($field['label'] === $label && $field['after'] !== null && $field['before'] !== $field['after']) {
                    $format = fn ($value) => $field['money'] ? self::peso($value) : $value;

                    return ($field['before'] === null ? '' : $format($field['before']).' → ').$format($field['after']);
                }
            }
        }
        if (is_array($after['lines'] ?? null) && in_array($row->module, ['PRODUCTION', 'SPOILAGE'], true)) {
            $count = min(100, count($after['lines']));
            $line = $count === 1 ? ($after['lines'][0] ?? null) : null;
            if (is_array($line)) {
                $quantity = match ($row->action) {
                    'CONFIRMED_WITH_VARIANCE' => $line['variance'] ?? null,
                    'CONFIRMED' => $line['confirmed'] ?? null,
                    default => $line['spoiled'] ?? $line['reported'] ?? null,
                };
                if (is_string($quantity) && preg_match('/\A-?\d{1,12}\.\d{2}\z/D', $quantity)) {
                    return trim(rtrim(rtrim($quantity, '0'), '.').' '.self::text($line['unit'] ?? null));
                }
            }

            return $count.' '.($count === 1 ? 'item recorded' : 'items recorded');
        }
        $changed = count(array_filter($fields, fn ($field) => $field['before'] !== $field['after']));

        return $changed === 0 ? '—' : ($changed === 1 ? '1 field recorded' : "$changed fields recorded");
    }

    private static function value(string $key, mixed $value): ?string
    {
        if (in_array($key, self::MONEY, true)) {
            return is_string($value) && preg_match('/\A-?[0-9]{1,14}\.[0-9]{2}\z/D', $value) ? $value : null;
        }
        if (is_bool($value)) {
            return $key === 'is_active' ? ($value ? 'Active' : 'Inactive') : ($value ? 'Yes' : 'No');
        }
        if (is_int($value)) {
            return (string) $value;
        }

        $value = self::text($value);
        if ($key === 'confirmed_at' && $value !== null && preg_match('/\A\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}Z\z/D', $value)) {
            return CarbonImmutable::parse($value)->setTimezone('Asia/Manila')->format('M j, Y g:i A').' (Manila)';
        }
        if ($key === 'activity_filter' && $value !== null) {
            [$module, $action, $variant] = array_pad(explode(':', $value), 3, null);

            return match ($variant) {
                'CREDIT' => 'Credit Sale',
                'AUDIT_LOGS' => 'Audit Logs Excel Export',
                default => self::activity($module, $action ?? ''),
            };
        }

        return $value !== null && in_array($key, ['role', 'status', 'payment_method', 'refund_scope', 'funding_source', 'report', 'scope'], true) ? self::humanize($value) : $value;
    }

    private static function decode(?string $json): array
    {
        $value = json_decode($json ?? '', true);

        return is_array($value) ? $value : [];
    }

    private static function text(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }
        $value = trim(preg_replace('/[\p{Cc}\p{Cf}]+/u', ' ', $value) ?? '');

        return $value === '' ? null : mb_substr($value, 0, 255);
    }

    private static function humanize(string $value): string
    {
        return ucwords(strtolower(str_replace('_', ' ', $value)));
    }

    private static function peso(string $value): string
    {
        [$whole, $decimal] = explode('.', $value);

        return '₱'.preg_replace('/\B(?=(\d{3})+(?!\d))/', ',', $whole).'.'.$decimal;
    }
}
