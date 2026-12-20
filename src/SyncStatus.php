<?php

namespace Webrek\Sat69b;

/** Synchronization state; timestamps are Unix seconds, not the SAT publication date. */
final class SyncStatus
{
    public function __construct(
        public readonly ?int $fetchedAt,
        public readonly ?int $lastAttemptAt,
        public readonly bool $stale,
        public readonly ?string $lastError,
        public readonly ?int $count,
    ) {}
}
