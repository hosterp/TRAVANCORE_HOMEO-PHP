<?php

namespace App\Support\Auditing;

use App\Jobs\WriteAuditBatch;

class AuditQueue
{
    /**
     * Buffered audit rows waiting to be written by one queued job.
     *
     * @var list<array<string, mixed>>
     */
    private static array $buffer = [];

    private static bool $terminatingRegistered = false;

    private const MAX_BUFFER = 500;

    /**
     * Queue an audit row instead of inserting it during the request.
     *
     * @param  array<string, mixed>  $attributes
     */
    public static function push(array $attributes): void
    {
        $now = now()->toDateTimeString();
        $attributes['created_at'] = $attributes['created_at'] ?? $now;
        $attributes['updated_at'] = $attributes['updated_at'] ?? $now;

        self::$buffer[] = $attributes;

        if (count(self::$buffer) >= self::MAX_BUFFER) {
            self::flush();

            return;
        }

        if (! self::$terminatingRegistered) {
            self::$terminatingRegistered = true;
            app()->terminating(function (): void {
                self::flush();
            });
        }
    }

    /**
     * Dispatch one job with all buffered audit rows (after the response is sent).
     */
    public static function flush(): void
    {
        if (self::$buffer === []) {
            return;
        }

        $entries = self::$buffer;
        self::$buffer = [];

        WriteAuditBatch::dispatch($entries)
            ->onConnection((string) config('audit.queue.connection', 'database'))
            ->onQueue((string) config('audit.queue.queue', 'audit'));
    }

    /**
     * Number of rows waiting in the current process (for tests/benchmarks).
     */
    public static function pending(): int
    {
        return count(self::$buffer);
    }
}
