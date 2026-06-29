<?php

namespace Webrek\Sat69b\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Webrek\Sat69b\CsvParser;
use Webrek\Sat69b\Status;

class CsvParserTest extends TestCase
{
    private const CSV = <<<'CSV'
    Listado de contribuyentes que se ubican en el supuesto del artículo 69-B del CFF

    No.,RFC,Nombre del Contribuyente,Situación del contribuyente,Número y fecha de oficio global de presunción
    1,AAA010101AA1,"FANTASMA, SA DE CV",Definitivo,Oficio 500-05-2020
    2,BBB020202BB2,OTRA EMPRESA SA,Presunto,Oficio 500-05-2021
    3,CCC030303CC3,EMPRESA LIMPIA SA,Desvirtuado,Oficio 500-05-2019
    4,DDD040404DD4,EMPRESA ABSUELTA SA,Sentencia Favorable,Oficio 500-05-2018
    CSV;

    public function test_it_skips_the_preamble_and_parses_every_row(): void
    {
        $entries = (new CsvParser)->parse(self::CSV);

        $this->assertCount(4, $entries);
        $this->assertSame('AAA010101AA1', $entries[0]->rfc);
        $this->assertSame('FANTASMA, SA DE CV', $entries[0]->nombre);
        $this->assertSame(Status::Definitivo, $entries[0]->status);
    }

    public function test_it_maps_every_situacion(): void
    {
        $byRfc = [];
        foreach ((new CsvParser)->parse(self::CSV) as $c) {
            $byRfc[$c->rfc] = $c->status;
        }

        $this->assertSame(Status::Definitivo, $byRfc['AAA010101AA1']);
        $this->assertSame(Status::Presunto, $byRfc['BBB020202BB2']);
        $this->assertSame(Status::Desvirtuado, $byRfc['CCC030303CC3']);
        $this->assertSame(Status::SentenciaFavorable, $byRfc['DDD040404DD4']);
    }

    public function test_empty_input_yields_no_entries(): void
    {
        $this->assertSame([], (new CsvParser)->parse(''));
        $this->assertSame([], (new CsvParser)->parse("solo preámbulo\nsin encabezado real\n"));
    }

    public function test_it_strips_a_byte_order_mark(): void
    {
        $csv = "\xEF\xBB\xBF" . "RFC,Nombre del Contribuyente,Situación del contribuyente\nAAA010101AA1,Fantasma,Definitivo";

        $entries = (new CsvParser)->parse($csv);

        $this->assertCount(1, $entries);
        $this->assertSame('AAA010101AA1', $entries[0]->rfc);
    }

    public function test_it_finds_columns_regardless_of_order(): void
    {
        $csv = "Situación del contribuyente,Nombre del Contribuyente,RFC\nDefinitivo,Fantasma SA,AAA010101AA1";

        $entries = (new CsvParser)->parse($csv);

        $this->assertCount(1, $entries);
        $this->assertSame('AAA010101AA1', $entries[0]->rfc);
        $this->assertSame('Fantasma SA', $entries[0]->nombre);
        $this->assertSame(Status::Definitivo, $entries[0]->status);
    }

    public function test_it_trims_whitespace_around_cells(): void
    {
        $csv = "RFC,Nombre del Contribuyente,Situación del contribuyente\n  AAA010101AA1  ,  Fantasma SA  ,  Definitivo  ";

        $entries = (new CsvParser)->parse($csv);

        $this->assertSame('AAA010101AA1', $entries[0]->rfc);
        $this->assertSame('Fantasma SA', $entries[0]->nombre);
    }

    public function test_it_skips_rows_with_no_rfc_or_unknown_situacion(): void
    {
        $csv = implode("\n", [
            'RFC,Nombre del Contribuyente,Situación del contribuyente',
            ',Sin RFC,Definitivo',                 // no RFC -> skipped
            'BBB020202BB2,Rara,En proceso',        // unknown situación -> skipped
            'AAA010101AA1,Buena,Presunto',         // kept
        ]);

        $entries = (new CsvParser)->parse($csv);

        $this->assertCount(1, $entries);
        $this->assertSame('AAA010101AA1', $entries[0]->rfc);
    }
}
