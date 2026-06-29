<?php

namespace Webrek\Sat69b;

/**
 * A taxpayer listed under article 69-B.
 */
final class Contribuyente
{
    public function __construct(
        public readonly string $rfc,
        public readonly string $nombre,
        public readonly Status $status,
    ) {}

    public function isRisk(): bool
    {
        return $this->status->isRisk();
    }
}
