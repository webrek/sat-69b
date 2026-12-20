<?php

namespace Webrek\Sat69b\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Webrek\Sat69b\Checker;
use Webrek\Sat69b\Contribuyente;
use Webrek\Sat69b\InMemoryListado;
use Webrek\Sat69b\Status;

class CheckerTest extends TestCase
{
    private function checker(): Checker
    {
        return new Checker(new InMemoryListado([
            new Contribuyente('AAA010101AA1', 'Fantasma SA', Status::Definitivo),
            new Contribuyente('BBB020202BB2', 'Presunta SA', Status::Presunto),
            new Contribuyente('CCC030303CC3', 'Limpia SA', Status::Desvirtuado),
        ]));
    }

    public function test_it_finds_a_listed_rfc(): void
    {
        $c = $this->checker()->check('AAA010101AA1');

        $this->assertNotNull($c);
        $this->assertSame('Fantasma SA', $c->nombre);
    }

    public function test_it_returns_null_for_an_unlisted_rfc(): void
    {
        $this->assertNull($this->checker()->check('ZZZ090909ZZ9'));
        $this->assertFalse($this->checker()->isListed('ZZZ090909ZZ9'));
        $this->assertFalse($this->checker()->isBlacklisted('ZZZ090909ZZ9'));
    }

    public function test_blacklisted_is_only_presunto_or_definitivo(): void
    {
        $checker = $this->checker();

        $this->assertTrue($checker->isBlacklisted('AAA010101AA1'));   // definitivo
        $this->assertTrue($checker->isBlacklisted('BBB020202BB2'));   // presunto
        $this->assertFalse($checker->isBlacklisted('CCC030303CC3'));  // desvirtuado
        $this->assertTrue($checker->isListed('CCC030303CC3'));        // listed but cleared
    }

    public function test_it_exposes_its_listado(): void
    {
        $listado = new InMemoryListado;
        $checker = new Checker($listado);

        $this->assertSame($listado, $checker->listado());
    }

    public function test_rfc_is_normalized(): void
    {
        $checker = $this->checker();

        $this->assertTrue($checker->isBlacklisted('  aaa-010101-aa1 '));
        $this->assertNotNull($checker->check('aaa010101aa1'));
    }

    public function test_rfc_normalization_preserves_enye_in_lookups(): void
    {
        $checker = new Checker(new InMemoryListado([
            new Contribuyente('ÑA&010101AA1', 'Compañía', Status::Definitivo),
        ]));

        $this->assertTrue($checker->isBlacklisted(' ña&-010101-aa1 '));
        $this->assertSame('Compañía', $checker->check('ña&010101aa1')?->nombre);
    }

    public function test_sync_status_is_optional_for_listado_implementations(): void
    {
        $this->assertNull($this->checker()->syncStatus());
    }
}
