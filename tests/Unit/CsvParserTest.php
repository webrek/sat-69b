<?php

namespace Webrek\Sat69b\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Webrek\Sat69b\CsvParser;
use Webrek\Sat69b\Exceptions\InvalidListadoException;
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

    public function test_a_header_only_document_is_an_explicit_empty_list(): void
    {
        $this->assertSame([], (new CsvParser)->parse('RFC,Nombre,Situación'));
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

    public function test_a_listing_without_the_optional_name_column_is_valid(): void
    {
        $entries = (new CsvParser)->parse("RFC,Situación\nAAA010101AA1,Definitivo");

        $this->assertCount(1, $entries);
        $this->assertSame('AAA010101AA1', $entries[0]->rfc);
        $this->assertSame('', $entries[0]->nombre);
        $this->assertSame(Status::Definitivo, $entries[0]->status);
    }

    public function test_lowercase_rfc_preserves_enye_when_uppercased(): void
    {
        $entries = (new CsvParser)->parse("RFC,Nombre,Situación\nña&010101aa1,Compañía,Definitivo");

        $this->assertSame('ÑA&010101AA1', $entries[0]->rfc);
    }

    public function test_it_rejects_a_document_containing_invalid_rows_instead_of_returning_a_partial_list(): void
    {
        $csv = implode("\n", [
            'RFC,Nombre del Contribuyente,Situación del contribuyente',
            'AAA010101AA1,Buena,Presunto',
            'BBB020202BB2,Rara,En proceso',
        ]);

        $this->expectException(InvalidListadoException::class);
        (new CsvParser)->parse($csv);
    }
}
