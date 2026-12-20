<?php

namespace Webrek\Sat69b\Tests\Feature;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Webrek\Sat69b\Laravel\Facades\Sat69b;
use Webrek\Sat69b\Tests\TestCase;

class CachedListadoTest extends TestCase
{
    public function test_it_downloads_parses_and_checks_an_rfc(): void
    {
        Http::fake([self::URL => Http::response($this->sampleCsv())]);

        $this->assertTrue(Sat69b::isBlacklisted('AAA010101AA1'));
        $this->assertFalse(Sat69b::isBlacklisted('CCC030303CC3'));   // desvirtuado
        $this->assertFalse(Sat69b::isListed('ZZZ090909ZZ9'));

        // Subsequent checks reuse the loaded list — only one download.
        Sat69b::isListed('BBB020202BB2');
        Http::assertSentCount(1);
    }

    public function test_it_serves_from_cache_without_downloading(): void
    {
        Cache::put('sat-69b.listado', [
            'format' => 1,
            'fetched_at' => now()->getTimestamp(),
            'entries' => [['rfc' => 'AAA010101AA1', 'nombre' => 'Fantasma SA', 'status' => 'definitivo']],
        ], 86400);

        Http::fake();

        $this->assertTrue(Sat69b::isBlacklisted('AAA010101AA1'));
        Http::assertNothingSent();
    }
}
