<?php

namespace Webrek\Sat69b;

/**
 * Parses the SAT "Listado Completo 69-B" CSV into {@see Contribuyente} objects.
 *
 * The file carries a few preamble lines before a header row; this finds the
 * header by locating the "RFC" and "Situación" columns, so it is resilient to
 * the preamble and to column reordering.
 */
final class CsvParser
{
    /**
     * @return list<Contribuyente>
     */
    public function parse(string $csv): array
    {
        $csv = preg_replace('/^\xEF\xBB\xBF/', '', $csv) ?? $csv; // strip a BOM if present

        $rfcIndex = null;
        $statusIndex = null;
        $nameIndex = null;
        $entries = [];

        foreach (preg_split('/\r\n|\r|\n/', $csv) ?: [] as $line) {
            if (trim($line) === '') {
                continue;
            }

            $cells = array_map(fn (?string $cell): string => trim((string) $cell), str_getcsv($line, ',', '"', ''));

            if ($rfcIndex === null) {
                $rfcIndex = $this->columnIndex($cells, 'RFC');

                if ($rfcIndex === null) {
                    continue; // still in the preamble
                }

                $statusIndex = $this->columnIndex($cells, 'SITUACI'); // "Situación del contribuyente"
                $nameIndex = $this->columnIndex($cells, 'NOMBRE');

                continue; // header consumed; data starts on the next line
            }

            $rfc = $cells[$rfcIndex] ?? '';
            $status = Status::fromSat($statusIndex !== null ? ($cells[$statusIndex] ?? '') : '');

            if ($rfc === '' || $status === null) {
                continue;
            }

            $entries[] = new Contribuyente(
                mb_strtoupper($rfc),
                $nameIndex !== null ? ($cells[$nameIndex] ?? '') : '',
                $status,
            );
        }

        return $entries;
    }

    /**
     * @param  list<string>  $cells
     */
    private function columnIndex(array $cells, string $needle): ?int
    {
        foreach ($cells as $index => $cell) {
            if (str_contains(mb_strtoupper($cell), $needle)) {
                return $index;
            }
        }

        return null;
    }
}
