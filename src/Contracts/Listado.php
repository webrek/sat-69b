<?php

namespace Webrek\Sat69b\Contracts;

use Webrek\Sat69b\Contribuyente;

/**
 * A source of 69-B entries. Implement this for any storage or fetch strategy;
 * the Laravel bridge ships a cached HTTP-download implementation.
 */
interface Listado
{
    /**
     * The entry for a (normalized, upper-case) RFC, or null if not listed.
     */
    public function find(string $rfc): ?Contribuyente;

    /**
     * How many taxpayers the listing currently holds.
     */
    public function count(): int;
}
