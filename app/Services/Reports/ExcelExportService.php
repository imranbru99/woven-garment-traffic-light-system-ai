<?php

namespace App\Services\Reports;

use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;

class ExcelExportService
{
    /**
     * Write rows to a temporary XLSX file via OpenSpout (low memory footprint for 3,000+ workstations).
     *
     * @param  list<string>  $headers
     * @param  iterable<int, array<int, scalar|null>>  $rows
     */
    public function createXlsx(array $headers, iterable $rows, string $fileNamePrefix = 'tls-report'): string
    {
        $tempDir = storage_path('app/private/exports');
        if (! is_dir($tempDir)) {
            mkdir($tempDir, 0755, true);
        }

        $filePath = $tempDir.'/'.$fileNamePrefix.'-'.now()->format('Ymd-His').'-'.bin2hex(random_bytes(3)).'.xlsx';

        $writer = new Writer;
        $writer->openToFile($filePath);
        $writer->addRow(Row::fromValues($headers));

        foreach ($rows as $row) {
            $writer->addRow(Row::fromValues(array_values($row)));
        }

        $writer->close();

        return $filePath;
    }
}
