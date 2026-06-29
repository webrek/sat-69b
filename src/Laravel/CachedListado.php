<?php

namespace Webrek\Sat69b\Laravel;

use Illuminate\Contracts\Cache\Repository as Cache;
use Illuminate\Http\Client\Factory as Http;
use Webrek\Sat69b\Contracts\RefreshableListado;
use Webrek\Sat69b\Contribuyente;
use Webrek\Sat69b\CsvParser;
use Webrek\Sat69b\InMemoryListado;
use Webrek\Sat69b\Status;

/**
 * Downloads the SAT 69-B CSV over HTTP, parses it, and keeps the result in the
 * cache so individual checks don't hit the network. Refresh it with
 * `sat69b:sync` (or it self-loads on first use when the cache is cold).
 */
final class CachedListado implements RefreshableListado
{
    private ?InMemoryListado $loaded = null;

    public function __construct(
        private readonly Cache $cache,
        private readonly Http $http,
        private readonly CsvParser $parser,
        private readonly string $url,
        private readonly string $cacheKey,
        private readonly int $ttl,
        private readonly int $timeout,
    ) {}

    public function find(string $rfc): ?Contribuyente
    {
        return $this->resolve()->find($rfc);
    }

    public function count(): int
    {
        return $this->resolve()->count();
    }

    public function refresh(): int
    {
        $entries = $this->fetchAndCache();
        $this->loaded = new InMemoryListado($entries);

        return count($entries);
    }

    private function resolve(): InMemoryListado
    {
        if ($this->loaded !== null) {
            return $this->loaded;
        }

        $cached = $this->cache->get($this->cacheKey);

        $entries = is_array($cached) ? $this->fromArray($cached) : $this->fetchAndCache();

        return $this->loaded = new InMemoryListado($entries);
    }

    /**
     * @return list<Contribuyente>
     */
    private function fetchAndCache(): array
    {
        $body = $this->http->timeout($this->timeout)->get($this->url)->throw()->body();
        $entries = $this->parser->parse($body);

        $this->cache->put($this->cacheKey, $this->toArray($entries), $this->ttl);

        return $entries;
    }

    /**
     * @param  list<Contribuyente>  $entries
     * @return list<array{rfc: string, nombre: string, status: string}>
     */
    private function toArray(array $entries): array
    {
        return array_map(fn (Contribuyente $c): array => [
            'rfc' => $c->rfc,
            'nombre' => $c->nombre,
            'status' => $c->status->value,
        ], $entries);
    }

    /**
     * @param  array<array{rfc: string, nombre: string, status: string}>  $rows
     * @return list<Contribuyente>
     */
    private function fromArray(array $rows): array
    {
        return array_map(
            fn (array $r): Contribuyente => new Contribuyente($r['rfc'], $r['nombre'], Status::from($r['status'])),
            array_values($rows),
        );
    }
}
