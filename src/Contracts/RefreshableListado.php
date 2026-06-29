<?php

namespace Webrek\Sat69b\Contracts;

/**
 * A listing that can re-pull its data from the source on demand.
 */
interface RefreshableListado extends Listado
{
    /**
     * Re-fetch the source and return how many entries were loaded.
     */
    public function refresh(): int;
}
