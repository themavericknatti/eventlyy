<?php

namespace App\Services;

class TicketInventoryService
{
    /**
     * Ticket statuses that reserve inventory (online sales, host-issued/comped, active layaway).
     */
    public const OCCUPIED_STATUSES = ['Paid', 'Comped', 'Layaway'];

    /**
     * Ticket statuses eligible for admission/check-in.
     */
    public const ENTRY_STATUSES = ['Paid', 'Comped'];

    /**
     * SQL predicate for tickets that occupy capacity.
     */
    public static function occupiedStatusSql(string $column = 'status'): string
    {
        return "{$column} IN ('Paid', 'Comped', 'Layaway')";
    }

    /**
     * SQL predicate for tickets eligible for check-in.
     */
    public static function entryStatusSql(string $column = 'status'): string
    {
        return "{$column} IN ('Paid', 'Comped')";
    }

    /**
     * Remaining inventory for a tier (0 means no remaining capacity or unlimited tier).
     */
    public static function remaining(int $capacity, int $occupied): int
    {
        if ($capacity <= 0) {
            return 0;
        }

        return max(0, $capacity - $occupied);
    }

    /**
     * Maximum purchasable package quantity based on remaining admission passes.
     */
    public static function maxPackages(int $remaining, int $admits): int
    {
        $admits = max(1, $admits);

        return $admits > 1 ? (int)floor($remaining / $admits) : $remaining;
    }
}
