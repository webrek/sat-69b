<?php

namespace Webrek\Sat69b\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Webrek\Sat69b\CsvParser;
use Webrek\Sat69b\Exceptions\InvalidListadoException;

class InvalidCsvTest extends TestCase
{
    public static function invalidDocuments(): array
    {
        return [
            [''],
            ["solo preámbulo\nsin encabezado real\n"],
            ['<html>Service temporarily unavailable</html>'],
            ['RFC,Nombre'],
            ["RFC,Nombre\nAAA010101AA1,Fixture"],
            ["RFC,Nombre,Situación\nAAA010101AA1,Fixture"],
            ["RFC,Nombre,Situación\n,Fixture,Definitivo"],
            ["RFC,Nombre,Situación\nAAA010101AA1,Fixture,En proceso"],
        ];
    }

    #[DataProvider('invalidDocuments')]
    public function test_invalid_documents_are_not_treated_as_empty_or_partial_listings(string $csv): void
    {
        $this->expectException(InvalidListadoException::class);
        (new CsvParser)->parse($csv);
    }

    public function test_quoted_newlines_are_parsed_as_part_of_a_cell(): void
    {
        $entries = (new CsvParser)->parse("RFC,Nombre,Situación\nAAA010101AA1,\"Fixture\nCompany\",Definitivo");
        $this->assertCount(1, $entries);
        $this->assertSame("Fixture\nCompany", $entries[0]->nombre);
    }

    public function test_a_truncated_name_column_rejects_the_listing_and_identifies_the_row(): void
    {
        $csv = implode("\n", [
            'Listado completo de contribuyentes',
            'RFC,Situación,Nombre',
            'AAA010101AA1,Presunto,Fixture',
            'BBB020202BB2,Definitivo',
        ]);

        $this->expectException(InvalidListadoException::class);
        $this->expectExceptionMessage('Invalid listing data at CSV row 4.');

        (new CsvParser)->parse($csv);
    }

    public function test_windows_1252_input_is_normalized_to_utf8(): void
    {
        $csv = mb_convert_encoding("RFC,Nombre,Situación\nAAA010101AA1,Compañía,Definitivo", 'Windows-1252', 'UTF-8');
        $entries = (new CsvParser)->parse($csv);
        $this->assertSame('Compañía', $entries[0]->nombre);
    }
}
