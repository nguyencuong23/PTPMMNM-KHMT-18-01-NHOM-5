<?php

namespace App\Services;

use OpenSpout\Common\Entity\Row;
use OpenSpout\Reader\CSV\Reader as CsvReader;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ExcelSpreadsheetService
{
    /**
     * @param  list<string>  $headers
     * @param  iterable<int, list<string|int|float|null>>  $rows
     */
    public function downloadXlsx(string $filename, array $headers, iterable $rows): BinaryFileResponse
    {
        $tempPath = tempnam(sys_get_temp_dir(), 'tty_xlsx_');
        $xlsxPath = $tempPath.'.xlsx';
        @unlink($tempPath);

        $writer = new XlsxWriter;
        $writer->openToFile($xlsxPath);
        $writer->addRow(Row::fromValues($headers));

        foreach ($rows as $row) {
            $writer->addRow(Row::fromValues($row));
        }

        $writer->close();

        return response()
            ->download($xlsxPath, $filename, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])
            ->deleteFileAfterSend(true);
    }

    /**
     * Read rows from an uploaded .xlsx or .csv file.
     *
     * @return list<list<string>>
     */
    public function readRows(string $path, string $extension): array
    {
        $ext = strtolower($extension);
        $reader = $ext === 'csv' ? new CsvReader : new XlsxReader;
        $reader->open($path);

        $result = [];
        try {
            foreach ($reader->getSheetIterator() as $sheet) {
                foreach ($sheet->getRowIterator() as $row) {
                    $cells = array_map(
                        fn ($cell): string => is_bool($cell->getValue()) ? (string) (int) $cell->getValue() : trim((string) $cell->getValue()),
                        $row->getCells()
                    );
                    if (array_filter($cells, fn (string $v): bool => $v !== '') !== []) {
                        $result[] = $cells;
                    }
                }
                break;
            }
        } finally {
            $reader->close();
        }

        return $result;
    }
}
