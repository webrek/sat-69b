<?php

namespace Webrek\Sat69b\Laravel;

use Illuminate\Contracts\Cache\Repository as Cache;
use Illuminate\Http\Client\Factory as Http;
use Illuminate\Support\Carbon;
use InvalidArgumentException;
use RuntimeException;
use Throwable;
use Webrek\Sat69b\Contracts\ObservableListado;
use Webrek\Sat69b\Contribuyente;
use Webrek\Sat69b\CsvParser;
use Webrek\Sat69b\Exceptions\InvalidListadoException;
use Webrek\Sat69b\InMemoryListado;
use Webrek\Sat69b\Status;
use Webrek\Sat69b\SyncStatus;

/** Keeps one validated snapshot, including its freshness, in a single cache value. */
final class CachedListado implements ObservableListado
{
    private ?InMemoryListado $loaded = null;

    private ?int $fetchedAt = null;

    private ?int $lastAttemptAt = null;

    private ?string $lastError = null;

    public function __construct(
        private readonly Cache $cache,
        private readonly Http $http,
        private readonly CsvParser $parser,
        private readonly string $url,
        private readonly string $cacheKey,
        private readonly int $ttl,
        private readonly int $timeout,
        private readonly bool $allowEmpty = false,
    ) {
        if (strtolower((string) parse_url($url, PHP_URL_SCHEME)) !== 'https') {
            throw new InvalidArgumentException('The SAT listing URL must use HTTPS.');
        }

        if ($ttl < 1 || $timeout < 1) {
            throw new InvalidArgumentException('The listing TTL and HTTP timeout must be positive.');
        }
    }

    public function find(string $rfc): ?Contribuyente
    {
        return $this->resolve()->find($rfc);
    }

    public function count(): int
    {
        return $this->resolve()->count();
    }

    public function syncStatus(): SyncStatus
    {
        return new SyncStatus($this->fetchedAt, $this->lastAttemptAt, ! $this->fresh(), $this->lastError, $this->loaded?->count());
    }

    public function refresh(): int
    {
        $this->lastAttemptAt = Carbon::now()->getTimestamp();

        try {
            $body = $this->http->timeout($this->timeout)
                ->withOptions(['allow_redirects' => ['max' => 5, 'protocols' => ['https']]])
                ->get($this->url)->throw()->body();
            $entries = $this->parser->parse($body);
            if ($entries === [] && ! $this->allowEmpty) {
                throw new InvalidListadoException('The listing is empty; the previous snapshot was retained.');
            }

            $fetchedAt = Carbon::now()->getTimestamp();
            $snapshot = ['format' => 1, 'fetched_at' => $fetchedAt, 'entries' => $this->toArray($entries)];

            // Keep the last good value even after its freshness TTL. Readers
            // check fetched_at; an invalid refresh never replaces this value.
            if (! $this->cache->forever($this->cacheKey, $snapshot)) {
                throw new RuntimeException('Unable to persist the validated listing snapshot.');
            }

            $this->loaded = new InMemoryListado($entries);
            $this->fetchedAt = $fetchedAt;
            $this->lastError = null;

            return count($entries);
        } catch (Throwable $exception) {
            $this->lastError = $exception::class;

            throw $exception;
        }
    }

    private function resolve(): InMemoryListado
    {
        if ($this->loaded !== null && $this->fresh()) {
            return $this->loaded;
        }

        $cached = $this->cache->get($this->cacheKey);
        if (is_array($cached) && ($cached['format'] ?? null) === 1
            && is_int($cached['fetched_at'] ?? null) && is_array($cached['entries'] ?? null)) {
            $entries = $this->fromArray($cached['entries']);
            if ($entries !== null && ($entries !== [] || $this->allowEmpty)) {
                $this->loaded = new InMemoryListado($entries);
                $this->fetchedAt = $cached['fetched_at'];
                if ($this->fresh()) {
                    return $this->loaded;
                }
            }
        }

        $this->refresh();

        return $this->loaded ?? throw new RuntimeException('No validated listing is available.');
    }

    private function fresh(): bool
    {
        return $this->fetchedAt !== null && Carbon::now()->getTimestamp() < $this->fetchedAt + $this->ttl;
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
     * @param  array<mixed>  $rows
     * @return list<Contribuyente>|null
     */
    private function fromArray(array $rows): ?array
    {
        $entries = [];
        foreach ($rows as $row) {
            if (! is_array($row) || ! is_string($row['rfc'] ?? null) || $row['rfc'] === ''
                || ! is_string($row['nombre'] ?? null) || ! is_string($row['status'] ?? null)) {
                return null;
            }

            $status = Status::tryFrom($row['status']);
            if ($status === null) {
                return null;
            }

            $entries[] = new Contribuyente($row['rfc'], $row['nombre'], $status);
        }

        return $entries;
    }
}
