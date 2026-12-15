<?php

namespace App\Services;

use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ExcelExportService
{
    /**
     * @param  array<int, string>  $headers
     * @param  array<int, array<int, string|int|float|null>>  $rows
     */
    public function download(string $filename, array $headers, array $rows, ?string $title = null): BinaryFileResponse
    {
        $tmpPath = storage_path('app/private/' . uniqid('export_', true) . '.xlsx');
        if (! is_dir(dirname($tmpPath))) {
            mkdir(dirname($tmpPath), 0755, true);
        }

        $writer = new Writer();
        $writer->openToFile($tmpPath);

        $headerStyle = new Style(fontBold: true);

        if ($title) {
            $writer->addRow(Row::fromValuesWithStyles([$title], [$headerStyle]));
            $writer->addRow(Row::fromValues(['Dicetak pada: ' . now('Asia/Jakarta')->format('d/m/Y H:i') . ' WIB']));
            $writer->addRow(Row::fromValues([]));
        }

        $writer->addRow(Row::fromValuesWithStyles($headers, array_fill(0, count($headers), $headerStyle)));

        foreach ($rows as $row) {
            $writer->addRow(Row::fromValues(array_map(fn ($v) => $v ?? '', $row)));
        }

        $writer->close();

        return response()->download($tmpPath, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }
}
