<?php

namespace Webrek\Sat69b;

use Webrek\Sat69b\Exceptions\InvalidListadoException;

/** Parses a complete, structurally valid SAT listing. */
final class CsvParser
{
    /**
     * A header-only CSV is a valid empty document. Missing headers or invalid
     * data rows throw, rather than returning a partial or misleading empty list.
     *
     * @return list<Contribuyente>
     *
     * @throws InvalidListadoException
     */
    public function parse(string $csv): array
    {
        $csv = preg_replace('/^\xEF\xBB\xBF/', '', $csv) ?? $csv;
        if (! mb_check_encoding($csv, 'UTF-8')) {
            $csv = mb_convert_encoding($csv, 'UTF-8', 'Windows-1252');
        }

        $stream = fopen('php://temp', 'w+');
        if ($stream === false) {
            throw new InvalidListadoException('Unable to read the listing.');
        }

        try {
            fwrite($stream, $csv);
            rewind($stream);
            $rfcIndex = $statusIndex = $nameIndex = null;
            $entries = [];
            $rowNumber = 0;

            while (($row = fgetcsv($stream, null, ',', '"', '')) !== false) {
                $rowNumber++;
                $cells = array_map(fn (?string $cell): string => trim((string) $cell), $row);
                if (count(array_filter($cells, fn (string $cell): bool => $cell !== '')) === 0) {
                    continue;
                }

                if ($rfcIndex === null) {
                    $rfcIndex = $this->columnIndex($cells, 'RFC', true);
                    if ($rfcIndex === null) {
                        continue;
                    }

                    $statusIndex = $this->columnIndex($cells, 'SITUACI');
                    $nameIndex = $this->columnIndex($cells, 'NOMBRE');
                    if ($statusIndex === null) {
                        throw new InvalidListadoException('The listing is missing its Situación header.');
                    }

                    continue;
                }

                $rfc = $cells[$rfcIndex] ?? '';
                $status = Status::fromSat($cells[$statusIndex] ?? '');
                if ($rfc === '' || $status === null || ($nameIndex !== null && ! array_key_exists($nameIndex, $cells))) {
                    throw new InvalidListadoException("Invalid listing data at CSV row {$rowNumber}.");
                }

                $entries[] = new Contribuyente(mb_strtoupper($rfc), $nameIndex !== null ? $cells[$nameIndex] : '', $status);
            }

            if ($rfcIndex === null) {
                throw new InvalidListadoException('The listing is missing its RFC and Situación headers.');
            }

            return $entries;
        } finally {
            fclose($stream);
        }
    }

    /** @param list<string> $cells */
    private function columnIndex(array $cells, string $needle, bool $exact = false): ?int
    {
        foreach ($cells as $index => $cell) {
            $value = mb_strtoupper($cell);
            if ($exact ? $value === $needle : str_contains($value, $needle)) {
                return $index;
            }
        }

        return null;
    }
}
