<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Query\Builder as QueryBuilder;

class DbCompat
{
    /**
     * Case-insensitive LIKE that works on MySQL and PostgreSQL.
     */
    public static function whereLike(EloquentBuilder|QueryBuilder $query, string $column, string $pattern): void
    {
        if ($query->getConnection()->getDriverName() === 'pgsql') {
            $query->where($column, 'ilike', $pattern);

            return;
        }

        $query->whereRaw('LOWER('.$column.') LIKE ?', [mb_strtolower($pattern)]);
    }

    /**
     * Case-insensitive OR LIKE that works on MySQL and PostgreSQL.
     */
    public static function orWhereLike(EloquentBuilder|QueryBuilder $query, string $column, string $pattern): void
    {
        if ($query->getConnection()->getDriverName() === 'pgsql') {
            $query->orWhere($column, 'ilike', $pattern);

            return;
        }

        $query->orWhereRaw('LOWER('.$column.') LIKE ?', [mb_strtolower($pattern)]);
    }

    /**
     * Natural-ish descending sort by digits inside an invoice number column.
     */
    public static function orderByInvoiceNumberDesc(EloquentBuilder $query, string $column = 'invoice_number'): EloquentBuilder
    {
        $driver = $query->getConnection()->getDriverName();

        if ($driver === 'pgsql') {
            return $query->orderByRaw(
                "COALESCE(NULLIF(regexp_replace({$column}, '[^0-9]', '', 'g'), '')::bigint, id) DESC"
            );
        }

        if ($driver === 'sqlite') {
            // SQLite has no REGEXP_REPLACE: drop the letter prefix, then CAST
            // stops at the first non-digit ("CR/40/2026-27" sorts as 40).
            return $query->orderByRaw(
                "COALESCE(CAST(NULLIF(ltrim({$column}, 'ABCDEFGHIJKLMNOPQRSTUVWXYZ/'), '') AS INTEGER), id) DESC"
            );
        }

        return $query->orderByRaw(
            "COALESCE(CAST(NULLIF(REGEXP_REPLACE({$column}, '[^0-9]', ''), '') AS UNSIGNED), id) DESC"
        );
    }

    /**
     * ORDER BY column with NULLs last (Postgres + MySQL).
     */
    public static function orderByNullsLast(EloquentBuilder $query, string $column, string $direction = 'asc'): EloquentBuilder
    {
        $direction = strtolower($direction) === 'desc' ? 'desc' : 'asc';

        if ($query->getConnection()->getDriverName() === 'pgsql') {
            return $query->orderByRaw("{$column} {$direction} nulls last");
        }

        return $query->orderByRaw("({$column} is null), {$column} {$direction}");
    }
}
