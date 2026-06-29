<?php

namespace Webrek\Sat69b\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Webrek\Sat69b\Status;

class StatusTest extends TestCase
{
    public function test_from_sat_maps_the_free_text(): void
    {
        $this->assertSame(Status::Presunto, Status::fromSat('Presunto'));
        $this->assertSame(Status::Definitivo, Status::fromSat('DEFINITIVO'));
        $this->assertSame(Status::Desvirtuado, Status::fromSat('  desvirtuado '));
        $this->assertSame(Status::SentenciaFavorable, Status::fromSat('Sentencia Favorable'));
        $this->assertNull(Status::fromSat(''));
        $this->assertNull(Status::fromSat('cualquier otra cosa'));
    }

    public function test_risk_classification(): void
    {
        $this->assertTrue(Status::Presunto->isRisk());
        $this->assertTrue(Status::Definitivo->isRisk());
        $this->assertFalse(Status::Desvirtuado->isRisk());
        $this->assertFalse(Status::SentenciaFavorable->isRisk());
    }

    public function test_labels(): void
    {
        $this->assertSame('Presunto', Status::Presunto->label());
        $this->assertSame('Desvirtuado', Status::Desvirtuado->label());
        $this->assertSame('Definitivo', Status::Definitivo->label());
        $this->assertSame('Sentencia favorable', Status::SentenciaFavorable->label());
    }
}
