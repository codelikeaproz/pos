<?php

namespace App\Http\Controllers;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

abstract class Controller
{
    /** @return array{from: ?string, to: ?string} */
    protected function matchingDateRange(Builder $query, string $timestamp, ?string $businessDate = null): array
    {
        $aggregate = (clone $query)->toBase()->reorder()->select([]);
        $timestampValue = $businessDate === null ? $timestamp : "CASE WHEN {$businessDate} IS NULL THEN {$timestamp} END";
        $aggregate->selectRaw("MIN({$timestampValue}) AS first_timestamp, MAX({$timestampValue}) AS last_timestamp");

        if ($businessDate !== null) {
            $aggregate->selectRaw("MIN({$businessDate}) AS first_business_date, MAX({$businessDate}) AS last_business_date");
        }

        $bounds = $aggregate->first();
        $manilaDate = fn (?string $value): ?string => $value === null
            ? null
            : CarbonImmutable::parse($value, 'UTC')->setTimezone('Asia/Manila')->toDateString();
        $from = array_filter([$manilaDate($bounds->first_timestamp), $bounds->first_business_date ?? null]);
        $to = array_filter([$manilaDate($bounds->last_timestamp), $bounds->last_business_date ?? null]);

        return ['from' => $from === [] ? null : min($from), 'to' => $to === [] ? null : max($to)];
    }

    protected function pageSize(Request $request, int $default = 10): int
    {
        $validated = $request->validate([
            'per_page' => ['nullable', 'integer', 'in:10,15,20,50,100'],
        ]);

        return (int) ($validated['per_page'] ?? $default);
    }
}
