<?php

namespace App\Services;

use App\Enums\AuditAction;
use App\Enums\AuditEntity;
use App\Enums\AuditModule;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\Item;
use App\Models\Price;
use App\Models\Station;
use App\Models\User;
use Closure;
use DomainException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use LogicException;
use Throwable;

class AuditLogService
{
    private const OPERATIONS_FIELDS = [
        'PRODUCT_MANAGEMENT:CREATED' => ['item_code' => 'text', 'name' => 'text', 'unit' => 'text', 'approval' => 'approval', 'reorder_point' => 'decimal', 'shortcut' => 'text'],
        'PRODUCT_MANAGEMENT:UPDATED' => ['item_code' => 'text', 'name' => 'text', 'unit' => 'text', 'approval' => 'approval', 'reorder_point' => 'decimal', 'shortcut' => 'text'],
        'PRODUCT_MANAGEMENT:APPROVED' => ['item_code' => 'text', 'name' => 'text', 'unit' => 'text', 'approval' => 'approval', 'reorder_point' => 'decimal', 'shortcut' => 'text'],
        'PRODUCT_MANAGEMENT:ACTIVATED' => ['item_code' => 'text', 'name' => 'text', 'unit' => 'text', 'approval' => 'approval', 'reorder_point' => 'decimal', 'shortcut' => 'text'],
        'PRODUCT_MANAGEMENT:DEACTIVATED' => ['item_code' => 'text', 'name' => 'text', 'unit' => 'text', 'approval' => 'approval', 'reorder_point' => 'decimal', 'shortcut' => 'text'],
        'PRICE:CREATED' => ['price_id' => 'id'],
        'PRICE:ACTIVATED' => ['price_id' => 'id'],
        'PRODUCTION:CREATED' => ['station_id' => 'id', 'revision' => 'id', 'production_date' => 'date', 'owner_id' => 'id', 'lines' => 'production_lines'],
        'PRODUCTION:UPDATED' => ['station_id' => 'id', 'revision' => 'id', 'production_date' => 'date', 'owner_id' => 'id', 'lines' => 'production_lines'],
        'PRODUCTION:SUBMITTED' => ['station_id' => 'id', 'revision' => 'id', 'production_date' => 'date', 'owner_id' => 'id', 'lines' => 'production_lines'],
        'PRODUCTION:CONFIRMED' => ['station_id' => 'id', 'revision' => 'id', 'production_date' => 'date', 'owner_id' => 'id', 'lines' => 'production_lines'],
        'PRODUCTION:CONFIRMED_WITH_VARIANCE' => ['station_id' => 'id', 'revision' => 'id', 'production_date' => 'date', 'owner_id' => 'id', 'lines' => 'production_lines'],
        'PRODUCTION:TAKEN_OVER' => ['station_id' => 'id', 'revision' => 'id', 'production_date' => 'date', 'owner_id' => 'id', 'lines' => 'production_lines'],
        'STATION_INVENTORY:UPDATED' => ['adjustment' => 'decimal'],
        'SPOILAGE:CREATED' => ['line_count' => 'id', 'lines' => 'spoilage_lines', 'incident_date' => 'date'],
    ];

    private const OPERATIONS_METADATA = [
        'PRODUCT_MANAGEMENT:CREATED' => ['creator_id' => 'id', 'origin_station_id' => 'id', 'shortcut_station_id' => 'id'],
        'PRODUCT_MANAGEMENT:UPDATED' => ['creator_id' => 'id', 'origin_station_id' => 'id', 'shortcut_station_id' => 'id'],
        'PRODUCT_MANAGEMENT:APPROVED' => ['creator_id' => 'id', 'origin_station_id' => 'id', 'shortcut_station_id' => 'id'],
        'PRODUCT_MANAGEMENT:ACTIVATED' => ['creator_id' => 'id', 'origin_station_id' => 'id', 'shortcut_station_id' => 'id'],
        'PRODUCT_MANAGEMENT:DEACTIVATED' => ['creator_id' => 'id', 'origin_station_id' => 'id', 'shortcut_station_id' => 'id'],
        'PRICE:CREATED' => ['item_id' => 'id', 'item_code' => 'text'],
        'PRICE:ACTIVATED' => ['item_id' => 'id', 'item_code' => 'text'],
        'PRODUCTION:CREATED' => ['recorder_id' => 'id'],
        'PRODUCTION:UPDATED' => ['recorder_id' => 'id'],
        'PRODUCTION:SUBMITTED' => ['recorder_id' => 'id', 'submitter_id' => 'id'],
        'PRODUCTION:CONFIRMED' => ['recorder_id' => 'id', 'submitter_id' => 'id', 'confirmed_at' => 'timestamp'],
        'PRODUCTION:CONFIRMED_WITH_VARIANCE' => ['recorder_id' => 'id', 'submitter_id' => 'id', 'confirmed_at' => 'timestamp'],
        'PRODUCTION:TAKEN_OVER' => ['recorder_id' => 'id', 'submitter_id' => 'id'],
        'STATION_INVENTORY:UPDATED' => ['item_id' => 'id', 'item_code' => 'text', 'unit' => 'text', 'movement_id' => 'id'],
        'SPOILAGE:CREATED' => ['reason_recorded' => 'boolean'],
    ];

    private const ACCOUNT_FIELDS = [
        'name' => 'safe_text', 'role' => 'role', 'station_id' => 'nullable_id', 'station_name' => 'nullable_text', 'sex' => 'sex',
    ];

    private const CUSTOMER_FIELDS = ['credit_limit' => 'decimal'];

    private const STATION_FIELDS = ['name' => 'safe_text', 'location' => 'safe_text'];

    private const REPORT_FIELDS = [
        'report' => 'report', 'from' => 'date', 'to' => 'date', 'payment_method' => 'financial',
        'search_applied' => 'boolean', 'status_filter_applied' => 'boolean',
        'record_count' => 'id', 'employee_filter_applied' => 'boolean', 'scope' => 'audit_scope',
        'category_filter' => 'audit_category', 'activity_filter' => 'audit_activity',
    ];

    private const VALUE_FIELDS = [
        'selling_price' => 'decimal',
        'amount' => 'decimal',
        'quantity' => 'decimal',
        'is_active' => 'boolean',
        'status' => 'status',
    ];

    private const METADATA_FIELDS = [
        'quantity' => 'decimal',
        'related_reference' => 'reference',
        'reason_code' => 'reason',
    ];

    private const FINANCIAL_FIELDS = [
        'POS:COMPLETED' => 'subtotal_amount discount_amount total_amount cash_received change_amount outstanding_amount payment_method transaction_type senior_count customer_count line_count',
        'MISC_ORDERS:COMPLETED' => 'subtotal_amount discount_amount total_amount cash_received change_amount outstanding_amount payment_method transaction_type senior_count customer_count line_count',
        'CREDIT_MONITORING:PAYMENT_RECORDED' => 'amount total_paid outstanding_amount status',
        'OR_TRANSACTIONS:PARTIALLY_VOIDED' => 'status total_amount amount restored_quantity',
        'OR_TRANSACTIONS:VOIDED' => 'status total_amount amount restored_quantity',
        'REFUND:REFUND_RECORDED' => 'amount cumulative_refund remaining_amount status cash_amount restored_quantity refund_scope line_count',
        'REFUND:REFUND_HANDOVER_CONFIRMED' => 'status cash_amount',
        'SALE_REMITTANCE:REMITTED' => 'status cash_amount confirmed_refund_amount order_count',
    ];

    private const FINANCIAL_METADATA = [
        'POS:COMPLETED' => ['customer_id'],
        'MISC_ORDERS:COMPLETED' => ['customer_id', 'has_business_reference'],
        'CREDIT_MONITORING:PAYMENT_RECORDED' => ['order_id', 'original_or', 'cashier_id', 'customer_id'],
        'OR_TRANSACTIONS:PARTIALLY_VOIDED' => ['cashier_id', 'first_void_id', 'reason_recorded'],
        'OR_TRANSACTIONS:VOIDED' => ['cashier_id', 'first_void_id', 'reason_recorded'],
        'REFUND:REFUND_RECORDED' => ['order_id', 'original_or', 'cashier_id', 'reason_recorded'],
        'REFUND:REFUND_HANDOVER_CONFIRMED' => ['order_id', 'original_or', 'cashier_id', 'processor_id', 'payout_id', 'funding_source', 'confirmed_at', 'has_handover_reference'],
        'SALE_REMITTANCE:REMITTED' => ['order_ids', 'station_ids'],
    ];

    /**
     * Call with authorized server-side resource data, never a request payload.
     * Successful mutations must write on the same connection before commit.
     */
    public function record(
        AuditModule $module,
        AuditAction $action,
        ?Station $resourceStation = null,
        ?AuditEntity $entityType = null,
        ?int $entityId = null,
        ?string $referenceNumber = null,
        array $oldValues = [],
        array $newValues = [],
        array $metadata = [],
        ?string $eventKey = null,
        ?User $actorSnapshot = null,
    ): AuditLog {
        $log = new AuditLog;
        $connection = $log->getConnection();
        if (! in_array($action, [AuditAction::LoginFailed, AuditAction::LoggedIn, AuditAction::LoggedOut,
            AuditAction::PrintRequested, AuditAction::ExportGenerated], true) && $connection->transactionLevel() === 0) {
            throw new LogicException('Record the audit event inside the business transaction.');
        }

        $event = $module->value.':'.$action->value;
        $signedIn = $event === 'AUTHENTICATION:LOGGED_IN' && $actorSnapshot !== null;
        $anonymous = $event === 'AUTHENTICATION:LOGIN_FAILED';
        $actor = $anonymous ? null : ($signedIn ? $actorSnapshot : Auth::user());
        if ($actorSnapshot !== null && (! ($actor instanceof User) || ! $actor->is($actorSnapshot))) {
            throw new LogicException('The audit actor does not match the authenticated account.');
        }
        if ($action === AuditAction::LoginFailed && ! $anonymous) {
            throw new InvalidArgumentException('A failed login is an authentication event.');
        }
        if (! $anonymous && ! ($actor instanceof User)) {
            throw new LogicException('Invalid authenticated actor for the audit event.');
        }
        if (($entityType === null) !== ($entityId === null) || ($entityId !== null && $entityId < 1)) {
            throw new InvalidArgumentException('Invalid audit entity reference.');
        }
        if ($referenceNumber !== null && ! $this->isReference($referenceNumber)) {
            throw new InvalidArgumentException('Invalid audit reference number.');
        }
        if ($eventKey !== null && (strlen($eventKey) > 120 || ! preg_match('/\A[a-z][a-z0-9_-]*:[a-z0-9][a-z0-9:_-]*\z/D', $eventKey))) {
            throw new InvalidArgumentException('Invalid audit event key.');
        }

        $user = $actorSnapshot ?? ($actor === null ? null : User::on($connection->getName())->findOrFail($actor->getAuthIdentifier()));
        $stations = Station::on($connection->getName());
        $actorStation = $user?->station_id === null ? null : ($user->relationLoaded('station') && $actorSnapshot !== null
            ? $user->station : (clone $stations)->findOrFail($user->station_id));
        if ($resourceStation !== null && (! $resourceStation->exists || $resourceStation->getConnection()->getName() !== $connection->getName())) {
            throw new InvalidArgumentException('Audit resource Station must be persisted on this connection.');
        }
        $station = $resourceStation === null ? null : $stations->findOrFail($resourceStation->getKey());

        $valueFields = isset(self::FINANCIAL_FIELDS[$event]) ? array_fill_keys(explode(' ', self::FINANCIAL_FIELDS[$event]), 'financial') : [];
        $metadataFields = array_fill_keys(self::FINANCIAL_METADATA[$event] ?? [], 'financial');
        $administrativeFields = match ($module) {
            AuditModule::UserManagement, AuditModule::Profile => self::ACCOUNT_FIELDS,
            AuditModule::CustomerManagement => self::CUSTOMER_FIELDS,
            AuditModule::StationManagement => self::STATION_FIELDS,
            default => [],
        };
        $administrativeMetadata = match ($module) {
            AuditModule::UserManagement, AuditModule::Profile => [
                'password_changed' => 'boolean', 'email_changed' => 'boolean', 'sessions_revoked' => 'id',
            ],
            AuditModule::CustomerManagement => ['profile_changed' => 'boolean'],
            AuditModule::StationManagement => ['description_changed' => 'boolean'],
            AuditModule::Reports => in_array($action, [AuditAction::ExportGenerated, AuditAction::ReportGenerated], true) ? self::REPORT_FIELDS : [],
            default => [],
        };
        $attributes = [
            'user_id' => $user?->id,
            'user_name' => $user?->name,
            'user_role' => $user?->role->value,
            'actor_station_id' => $actorStation?->id,
            'actor_station_name' => $actorStation?->name,
            'station_id' => $station?->id,
            'station_name' => $station?->name ?? ($module === AuditModule::StationManagement && $entityType === AuditEntity::Station
                ? $this->safeText($newValues['name'] ?? $oldValues['name'] ?? '') : null),
            'module' => $module,
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'reference_number' => $referenceNumber,
            'old_values' => $this->approvedFields($oldValues, self::VALUE_FIELDS + $valueFields + (self::OPERATIONS_FIELDS[$event] ?? []) + $administrativeFields),
            'new_values' => $this->approvedFields($newValues, self::VALUE_FIELDS + $valueFields + (self::OPERATIONS_FIELDS[$event] ?? []) + $administrativeFields),
            'metadata' => $this->approvedFields($metadata, self::METADATA_FIELDS + $metadataFields + (self::OPERATIONS_METADATA[$event] ?? []) + $administrativeMetadata),
            'event_key' => $eventKey,
        ];

        try {
            // Keep the insert in the caller's transaction and isolate unique-key errors with a savepoint.
            $connection->transaction(function () use ($log, $attributes) {
                if (! $log->forceFill($attributes)->save()) {
                    throw new LogicException('Audit event was not inserted.');
                }
            });

            return $log;
        } catch (UniqueConstraintViolationException $error) {
            $existing = $eventKey === null ? null : $log->newQuery()
                ->where('event_key', $eventKey)->lockForUpdate()->first();
            if ($existing === null) {
                throw $error;
            }
            foreach ($attributes as $key => $expected) {
                $actual = $existing->getAttribute($key);
                if (is_array($actual)) {
                    ksort($actual);
                }
                if ($actual !== $expected) {
                    throw new DomainException('Audit event key already identifies a different event.');
                }
            }

            return $existing;
        }
    }

    public function recordPrice(Price $price, Item $item, ?Price $previous, AuditAction $action): void
    {
        $this->record(AuditModule::Price, $action, $price->station, AuditEntity::Price, $price->id,
            oldValues: $previous ? ['price_id' => $previous->id, 'selling_price' => $previous->amount] : [],
            newValues: ['price_id' => $price->id, 'selling_price' => $price->amount, 'is_active' => true],
            metadata: ['item_id' => $item->id, 'item_code' => $item->item_code],
            eventKey: $action === AuditAction::Created ? 'price:'.$price->id.':created' : null);
    }

    public function accountValues(User $user): array
    {
        return [
            'name' => $user->name,
            'role' => $user->role->value,
            'station_id' => $user->station_id,
            'station_name' => $user->station?->name,
            'sex' => $user->sex,
            'is_active' => $user->is_active,
        ];
    }

    /**
     * The caller holds the target account lock in an outer transaction. Roll back
     * a rejected business change while committing its required token deletion.
     */
    public function accountMutation(User $target, bool $revoke, Closure $save, Closure $audit): ?Throwable
    {
        $revoked = $revoke ? $target->tokens()->delete() : 0;
        $auditFailure = null;
        try {
            DB::transaction(function () use ($save, $audit, $revoked, &$auditFailure) {
                $save();
                try {
                    $audit($revoked);
                } catch (Throwable $error) {
                    $auditFailure = $error;

                    throw $error;
                }
            });
        } catch (Throwable $error) {
            if ($error !== $auditFailure) {
                throw $error;
            }

            return $error;
        }

        return null;
    }

    public function recordAuthenticationTermination(AuditAction $action, User $actor): void
    {
        try {
            $this->record(AuditModule::Authentication, $action, $actor->station, AuditEntity::User, $actor->id, actorSnapshot: $actor);
        } catch (Throwable) {
            Log::warning('A confirmed session termination could not be audited.');
        }
    }

    private function approvedFields(array $values, array $allowed): ?array
    {
        foreach ($values as $key => $value) {
            $valid = match ($allowed[$key] ?? null) {
                'decimal' => is_string($value) && preg_match('/\A-?[0-9]{1,12}\.[0-9]{2}\z/D', $value),
                'id' => is_int($value) && $value >= 0,
                'text', 'safe_text', 'nullable_text' => ($allowed[$key] === 'nullable_text' && $value === null)
                    || (is_string($value) && mb_strlen($value) <= 255),
                'nullable_id' => $value === null || (is_int($value) && $value > 0),
                'role' => is_string($value) && UserRole::tryFrom($value) !== null,
                'sex' => in_array($value, [null, 'male', 'female'], true),
                'report' => in_array($value, ['SALES', 'CREDIT_MONITORING', 'AUDIT_LOGS'], true),
                'audit_scope' => in_array($value, ['GLOBAL', 'STATION'], true),
                'audit_category' => in_array($value, AuditLogPresentation::CATEGORIES, true),
                'audit_activity' => is_string($value) && strlen($value) <= 90
                    && preg_match('/\A[A-Z_]+:[A-Z_]+(?::(?:CASH|CREDIT|AUDIT_LOGS|OTHER))?\z/D', $value),
                'date' => is_string($value) && preg_match('/\A\d{4}-\d{2}-\d{2}\z/D', $value),
                'timestamp' => is_string($value) && preg_match('/\A\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}Z\z/D', $value),
                'approval' => in_array($value, ['PENDING', 'APPROVED'], true),
                'production_lines' => $this->validOperationalLines($value, true),
                'spoilage_lines' => $this->validOperationalLines($value, false),
                'boolean' => is_bool($value),
                'status' => in_array($value, ['DRAFT', 'PENDING_CONFIRMATION', 'CONFIRMED', 'CONFIRMED_WITH_VARIANCE',
                    'COMPLETED', 'VOIDED', 'PARTIALLY_VOIDED', 'PENDING_PAYOUT', 'PAID_OUT',
                    'UNPAID', 'PARTIALLY_PAID', 'PAID', 'NOT_REMITTED', 'REMITTED'], true),
                'reference' => is_string($value) && $this->isReference($value),
                'reason' => in_array($value, ['CORRECTION', 'CUSTOMER_REQUEST', 'DUPLICATE_ENTRY'], true),
                'financial' => $this->isFinancialField($key, $value),
                default => false,
            };
            if (isset($allowed[$key]) && in_array($allowed[$key], ['safe_text', 'nullable_text'], true) && is_string($value)) {
                $values[$key] = $this->safeText($value);
            }
            if (! $valid) {
                throw new InvalidArgumentException('Audit payload contains an unsupported field or value.');
            }
        }

        ksort($values);

        return $values === [] ? null : $values;
    }

    private function safeText(string $value): string
    {
        return trim(preg_replace('/[\p{Cc}\p{Cf}]+/u', ' ', $value) ?? '');
    }

    private function validOperationalLines(mixed $lines, bool $production): bool
    {
        if (! is_array($lines) || ! array_is_list($lines) || count($lines) > 100) {
            return false;
        }
        $ids = $production ? ['item_id', 'line_id'] : ['item_id', 'line_id', 'movement_id'];
        $amounts = $production ? ['reported', 'confirmed', 'variance'] : ['spoiled', 'before', 'after'];
        $keys = [...$ids, 'unit', 'item_code', ...$amounts, ...($production ? ['result', 'note_recorded', 'movement_id'] : [])];
        foreach ($lines as $line) {
            if (! is_array($line) || array_keys($line) !== $keys
                || count(array_filter($ids, fn ($id) => is_int($line[$id]) && $line[$id] > 0)) !== count($ids)
                || ! is_string($line['unit']) || mb_strlen($line['unit']) > 255
                || ! is_string($line['item_code']) || mb_strlen($line['item_code']) > 255) {
                return false;
            }
            if ($production && (
                ! in_array($line['result'], [null, 'SHORT', 'MATCH', 'OVER'], true)
                || ! is_bool($line['note_recorded'])
                || ($line['movement_id'] !== null && (! is_int($line['movement_id']) || $line['movement_id'] < 1))
            )) {
                return false;
            }
            foreach ($amounts as $quantity) {
                if ($production && $line[$quantity] === null && $quantity !== 'reported') {
                    continue;
                }
                if (! is_string($line[$quantity]) || ! preg_match('/\A-?\d{1,12}\.\d{2}\z/D', $line[$quantity])) {
                    return false;
                }
            }
        }

        return true;
    }

    private function isFinancialField(string $key, mixed $value): bool
    {
        return match ($key) {
            'payment_method' => in_array($value, ['cash', 'credit'], true),
            'transaction_type' => in_array($value, ['SALE', 'MISC'], true),
            'funding_source' => in_array($value, ['UNREMITTED_CASH', 'ACCOUNTING_REFUND_FUNDS'], true),
            'original_or' => is_string($value) && $this->isReference($value),
            'refund_scope' => in_array($value, ['FULL', 'PARTIAL'], true),
            'confirmed_at' => is_string($value) && (bool) preg_match('/\A\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}Z\z/D', $value),
            'reason_recorded', 'has_business_reference', 'has_handover_reference' => is_bool($value),
            'order_ids', 'station_ids' => is_array($value) && array_is_list($value)
                && count($value) > 0 && count($value) <= 100
                && count(array_filter($value, fn ($id) => is_int($id) && $id > 0)) === count($value),
            default => str_ends_with($key, '_id') || str_ends_with($key, '_count')
                ? is_int($value) && $value >= 0
                : is_string($value) && (bool) preg_match('/\A-?[0-9]{1,14}\.[0-9]{2}\z/D', $value),
        };
    }

    public function historicalReference(?string $value): ?string
    {
        return $value !== null && $this->isReference($value) ? $value : null;
    }

    private function isReference(string $value): bool
    {
        return (bool) preg_match('/\A[A-Za-z0-9][A-Za-z0-9_#\/-]{0,99}\z/D', $value);
    }
}
