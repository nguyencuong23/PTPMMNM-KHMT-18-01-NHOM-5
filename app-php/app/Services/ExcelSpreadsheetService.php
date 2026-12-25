<?php

namespace App\Services;

use OpenSpout\Common\Entity\Row;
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
}
