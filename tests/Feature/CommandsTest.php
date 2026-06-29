<?php

namespace Webrek\Sat69b\Tests\Feature;

use Illuminate\Support\Facades\Http;
use Webrek\Sat69b\Tests\TestCase;

class CommandsTest extends TestCase
{
    public function test_sync_downloads_and_reports_the_count(): void
    {
        Http::fake([self::URL => Http::response($this->sampleCsv())]);

        $this->artisan('sat69b:sync')
            ->expectsOutputToContain('3 contribuyentes')
            ->assertSuccessful();
    }

    public function test_sync_fails_gracefully_on_a_network_error(): void
    {
        Http::fake([self::URL => Http::response('', 500)]);

        $this->artisan('sat69b:sync')->assertFailed();
    }

    public function test_check_flags_a_blacklisted_rfc(): void
    {
        Http::fake([self::URL => Http::response($this->sampleCsv())]);

        $this->artisan('sat69b:check', ['rfc' => 'AAA010101AA1'])
            ->expectsOutputToContain('lista negra')
            ->assertSuccessful();
    }

    public function test_check_reports_an_unlisted_rfc(): void
    {
        Http::fake([self::URL => Http::response($this->sampleCsv())]);

        $this->artisan('sat69b:check', ['rfc' => 'ZZZ090909ZZ9'])
            ->expectsOutputToContain('no aparece')
            ->assertSuccessful();
    }
}
