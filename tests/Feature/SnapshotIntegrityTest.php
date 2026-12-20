<?php

namespace Webrek\Sat69b\Tests\Feature;

use Illuminate\Contracts\Cache\Repository;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use Mockery;
use RuntimeException;
use Webrek\Sat69b\Contracts\ObservableListado;
use Webrek\Sat69b\CsvParser;
use Webrek\Sat69b\Exceptions\InvalidListadoException;
use Webrek\Sat69b\Laravel\CachedListado;
use Webrek\Sat69b\Laravel\Facades\Sat69b;
use Webrek\Sat69b\Tests\TestCase;

class SnapshotIntegrityTest extends TestCase
{
    public function test_bad_refresh_retains_the_valid_snapshot_and_reports_the_failure(): void
    {
        Http::fakeSequence()->push($this->sampleCsv())->push('<html>Service temporarily unavailable</html>');
        $this->assertTrue(Sat69b::isBlacklisted('AAA010101AA1'));
        $previous = Cache::get('sat-69b.listado');

        try {
            $this->app->make(ObservableListado::class)->refresh();
            $this->fail('Malformed upstream data must throw.');
        } catch (InvalidListadoException) {
            $this->assertSame($previous, Cache::get('sat-69b.listado'));
        }

        $this->assertTrue(Sat69b::isBlacklisted('AAA010101AA1'));
        $this->assertSame(InvalidListadoException::class, Sat69b::syncStatus()->lastError);
        $this->assertSame(3, Sat69b::syncStatus()->count);
    }

    public function test_a_long_lived_instance_refreshes_at_the_ttl_boundary(): void
    {
        config(['sat-69b.cache.ttl' => 1]);
        Http::fakeSequence()->push($this->sampleCsv())->push(str_replace('Definitivo', 'Desvirtuado', $this->sampleCsv()));
        $this->assertTrue(Sat69b::isBlacklisted('AAA010101AA1'));

        $this->travel(1)->seconds();
        try {
            $this->assertTrue(Sat69b::syncStatus()->stale);
            $this->assertFalse(Sat69b::isBlacklisted('AAA010101AA1'));
            $this->assertFalse(Sat69b::syncStatus()->stale);
            Http::assertSentCount(2);
        } finally {
            $this->travelBack();
        }
    }

    public function test_an_expired_snapshot_remains_available_for_diagnostics_but_is_not_silently_served(): void
    {
        config(['sat-69b.cache.ttl' => 1]);
        Http::fakeSequence()->push($this->sampleCsv())->push('', 503);
        $this->assertTrue(Sat69b::isBlacklisted('AAA010101AA1'));
        $previous = Cache::get('sat-69b.listado');

        $this->travel(2)->seconds();
        try {
            try {
                Sat69b::isBlacklisted('AAA010101AA1');
                $this->fail('Expired data with a failed refresh must not produce a classification.');
            } catch (RequestException) {
                $this->assertSame($previous, Cache::get('sat-69b.listado'));
                $this->assertTrue(Sat69b::syncStatus()->stale);
                $this->assertSame(RequestException::class, Sat69b::syncStatus()->lastError);
                $this->assertSame(3, Sat69b::syncStatus()->count);
            }
        } finally {
            $this->travelBack();
        }
    }

    public function test_empty_replacement_requires_explicit_configuration(): void
    {
        Http::fakeSequence()->push($this->sampleCsv())->push('RFC,Nombre,Situación');
        $this->assertTrue(Sat69b::isBlacklisted('AAA010101AA1'));

        $this->expectException(InvalidListadoException::class);
        $this->app->make(ObservableListado::class)->refresh();
    }

    public function test_an_explicitly_allowed_empty_document_is_a_fresh_snapshot(): void
    {
        config(['sat-69b.allow_empty' => true]);
        Http::fake([self::URL => Http::response('RFC,Nombre,Situación')]);

        $this->assertSame(0, $this->app->make(ObservableListado::class)->refresh());
        $this->assertFalse(Sat69b::isListed('AAA010101AA1'));
        $this->assertFalse(Sat69b::syncStatus()->stale);
        $this->assertSame(0, Sat69b::syncStatus()->count);
    }

    public function test_legacy_cache_is_refreshed_instead_of_assuming_an_unknown_fetch_date(): void
    {
        Cache::forever('sat-69b.listado', [['rfc' => 'AAA010101AA1', 'nombre' => 'Fixture', 'status' => 'definitivo']]);
        Http::fake([self::URL => Http::response(str_replace('Definitivo', 'Desvirtuado', $this->sampleCsv()))]);

        $this->assertFalse(Sat69b::isBlacklisted('AAA010101AA1'));
        $this->assertSame(1, Cache::get('sat-69b.listado')['format']);
        Http::assertSentCount(1);
    }

    public function test_cleartext_sources_are_rejected(): void
    {
        config(['sat-69b.url' => 'http://sat.test/list.csv']);
        $this->expectException(InvalidArgumentException::class);
        $this->app->make(ObservableListado::class);
    }

    public function test_a_cache_write_failure_does_not_replace_the_loaded_snapshot(): void
    {
        $snapshot = [
            'format' => 1,
            'fetched_at' => now()->getTimestamp(),
            'entries' => [['rfc' => 'AAA010101AA1', 'nombre' => 'Fixture', 'status' => 'definitivo']],
        ];
        $cache = Mockery::mock(Repository::class);
        $cache->shouldReceive('get')->once()->with('snapshot')->andReturn($snapshot);
        $cache->shouldReceive('forever')->once()->andReturn(false);
        Http::fake([self::URL => Http::response(str_replace('Definitivo', 'Desvirtuado', $this->sampleCsv()))]);
        $listado = new CachedListado($cache, $this->app->make(Factory::class), new CsvParser, self::URL, 'snapshot', 60, 10);
        $this->assertTrue($listado->find('AAA010101AA1')->isRisk());

        try {
            $listado->refresh();
            $this->fail('A failed cache write must not report a successful refresh.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Unable to persist the validated listing snapshot.', $exception->getMessage());
        }

        $this->assertTrue($listado->find('AAA010101AA1')->isRisk());
        $this->assertSame(1, $listado->syncStatus()->count);
        $this->assertSame(RuntimeException::class, $listado->syncStatus()->lastError);
    }
}
