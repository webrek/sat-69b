<?php

namespace Webrek\Sat69b;

use Webrek\Sat69b\Contracts\Listado;

/**
 * An in-memory listing indexed by RFC. The building block other implementations
 * (and the tests) wrap.
 */
final class InMemoryListado implements Listado
{
    /** @var array<string, Contribuyente> */
    private array $byRfc = [];

    /**
     * @param  iterable<Contribuyente>  $contribuyentes
     */
    public function __construct(iterable $contribuyentes = [])
    {
        foreach ($contribuyentes as $contribuyente) {
            $this->byRfc[self::normalize($contribuyente->rfc)] = $contribuyente;
        }
    }

    public function find(string $rfc): ?Contribuyente
    {
        return $this->byRfc[self::normalize($rfc)] ?? null;
    }

    public function count(): int
    {
        return count($this->byRfc);
    }

    public static function normalize(string $rfc): string
    {
        return preg_replace('/[^0-9A-ZÑ&]/u', '', mb_strtoupper(trim($rfc))) ?? '';
    }
}
