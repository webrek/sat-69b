<?php

namespace Webrek\Sat69b\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Webrek\Sat69b\Contribuyente;
use Webrek\Sat69b\InMemoryListado;
use Webrek\Sat69b\Status;

class InMemoryListadoTest extends TestCase
{
    public function test_it_indexes_and_normalizes_by_rfc(): void
    {
        $listado = new InMemoryListado([
            new Contribuyente('AAA010101AA1', 'Fantasma SA', Status::Definitivo),
        ]);

        $this->assertSame(1, $listado->count());
        $this->assertNotNull($listado->find('aaa-010101-aa1'));
        $this->assertNull($listado->find('ZZZ090909ZZ9'));
    }

    public function test_empty_listado(): void
    {
        $this->assertSame(0, (new InMemoryListado)->count());
    }

    public function test_normalize_is_public_and_cleans_the_rfc(): void
    {
        $this->assertSame('AAA010101AA1', InMemoryListado::normalize('  aaa-010101-aa1  '));
    }
}
