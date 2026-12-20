<?php

namespace Webrek\Sat69b\Contracts;

use Webrek\Sat69b\SyncStatus;

/** Optional diagnostics, without adding methods to custom Listado implementations. */
interface ObservableListado extends RefreshableListado
{
    public function syncStatus(): SyncStatus;
}
