<?php

namespace Webrek\Sat69b;

use Webrek\Sat69b\Contracts\Listado;
use Webrek\Sat69b\Contracts\ObservableListado;

/**
 * Answers the practical questions about an RFC against the 69-B listing.
 */
final class Checker
{
    public function __construct(private readonly Listado $listado) {}

    /**
     * The listing entry for an RFC, or null if it does not appear at all.
     */
    public function check(string $rfc): ?Contribuyente
    {
        return $this->listado->find($rfc);
    }

    /**
     * Whether the RFC appears in the listing under any status (including
     * cleared ones).
     */
    public function isListed(string $rfc): bool
    {
        return $this->check($rfc) !== null;
    }

    /**
     * Whether the RFC is on the active blacklist — presunto or definitivo.
     */
    public function isBlacklisted(string $rfc): bool
    {
        $contribuyente = $this->check($rfc);

        return $contribuyente !== null && $contribuyente->isRisk();
    }

    public function listado(): Listado
    {
        return $this->listado;
    }

    public function syncStatus(): ?SyncStatus
    {
        return $this->listado instanceof ObservableListado ? $this->listado->syncStatus() : null;
    }
}
