<?php

namespace App\Services;

use App\Support\HotelFormat;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExcelExportService
{
    /**
     * @param  array<int, string>  $headers
     * @param  array<int, array<int, mixed>>  $rows
     */
    public function download(string $filename, string $title, array $headers, array $rows): StreamedResponse
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Report');

        $lastColIndex = max(1, count($headers));
        $lastColLetter = Coordinate::stringFromColumnIndex($lastColIndex);

        $sheet->setCellValue('A1', $title);
        $sheet->mergeCells("A1:{$lastColLetter}1");
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14)->getColor()->setRGB('30221B');
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);

        $sheet->setCellValue('A2', 'Generated: '.now()->format('d-M-y h:i A'));
        $sheet->mergeCells("A2:{$lastColLetter}2");
        $sheet->getStyle('A2')->getFont()->setItalic(true)->setSize(10)->getColor()->setRGB('85786C');

        $headerRow = 4;
        foreach ($headers as $colIndex => $header) {
            $cell = Coordinate::stringFromColumnIndex($colIndex + 1).$headerRow;
            $sheet->setCellValue($cell, $header);
        }

        $headerRange = "A{$headerRow}:{$lastColLetter}{$headerRow}";
        $sheet->getStyle($headerRange)->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $sheet->getStyle($headerRange)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('30221B');

        $rowNum = $headerRow + 1;
        foreach ($rows as $row) {
            foreach (array_values($row) as $colIndex => $value) {
                $cell = Coordinate::stringFromColumnIndex($colIndex + 1).$rowNum;
                $sheet->setCellValue($cell, $value);
            }
            $rowNum++;
        }

        for ($c = 1; $c <= $lastColIndex; $c++) {
            $colLetter = Coordinate::stringFromColumnIndex($c);
            $sheet->getColumnDimension($colLetter)->setAutoSize(true);
        }

        $writer = new Xlsx($spreadsheet);

        return response()->streamDownload(function () use ($writer): void {
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * Export Financial Ledger in client AL ISLAM TR 14-column landscape format.
     *
     * @param  array<string, mixed>  $statement
     */
    public function downloadLedger(string $filename, array $statement): StreamedResponse
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Financial Ledger');

        $account = $statement['account'];
        $currency = $account->currency_code ?: HotelFormat::currency();
        $entries = $statement['entries'];

        $headers = [
            'Date',
            'Haji Name / Description',
            'Voucher #',
            'Hotel Name',
            'Check In',
            'Check Out',
            'Room Info',
            'Persons',
            'Nights',
            'Rate',
            'Amount Received',
            'Receivable',
            'Net Balance (Payable) / Receivable',
            'Remarks',
        ];

        $sheet->setCellValue('A1', $account->name);
        $sheet->mergeCells('A1:N1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14)->getColor()->setRGB('30221B');

        $periodLabel = 'Period: '.(! empty($statement['filters']['from_date']) ? HotelFormat::date($statement['filters']['from_date']) : HotelFormat::date($statement['openingDate']))
            .' to '.(! empty($statement['filters']['to_date']) ? HotelFormat::date($statement['filters']['to_date']) : HotelFormat::date(now()));
        $sheet->setCellValue('A2', $periodLabel);
        $sheet->mergeCells('A2:N2');
        $sheet->getStyle('A2')->getFont()->setSize(10)->getColor()->setRGB('85786C');

        $headerRow = 4;
        foreach ($headers as $colIndex => $header) {
            $cell = Coordinate::stringFromColumnIndex($colIndex + 1).$headerRow;
            $sheet->setCellValue($cell, $header);
        }

        $sheet->getStyle("A{$headerRow}:N{$headerRow}")->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $sheet->getStyle("A{$headerRow}:N{$headerRow}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('30221B');

        $rowNum = $headerRow + 1;

        // Opening Balance Row
        $openingRowValues = [
            HotelFormat::date($statement['openingDate']),
            'Opening Balance',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            '',
            HotelFormat::money(0, $currency),
            HotelFormat::money(0, $currency),
            HotelFormat::money($statement['openingBalance'], $currency),
            '',
        ];
        foreach ($openingRowValues as $colIndex => $val) {
            $sheet->setCellValue(Coordinate::stringFromColumnIndex($colIndex + 1).$rowNum, $val);
        }
        $sheet->getStyle("A{$rowNum}:N{$rowNum}")->getFont()->setBold(true);
        $sheet->getStyle("A{$rowNum}:N{$rowNum}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('FAF7F2');
        $rowNum++;

        foreach ($entries as $entry) {
            $receivedVal = (float) $entry->amount_received;
            $receivableVal = (float) $entry->receivable_amount;
            $isPaymentOnly = $entry->entry_type === 'payment';

            $values = [
                HotelFormat::date($entry->entry_date),
                $entry->description,
                $entry->voucher_number ?? '',
                $entry->hotel?->name ?? $entry->hotel_name ?? '',
                $entry->check_in_date ? HotelFormat::date($entry->check_in_date) : '',
                $entry->check_out_date ? HotelFormat::date($entry->check_out_date) : '',
                $entry->room_info ?? '',
                $entry->persons ?? '',
                $entry->nights !== null ? $entry->nights : '',
                $entry->rate !== null ? (float) $entry->rate : '',
                $receivedVal > 0 ? HotelFormat::money($receivedVal, $currency) : '',
                ($receivableVal > 0 || $isPaymentOnly) ? HotelFormat::money($receivableVal, $currency) : '',
                HotelFormat::money($entry->computed_balance, $currency),
                $entry->remarks ?? '',
            ];

            foreach ($values as $colIndex => $val) {
                $sheet->setCellValue(Coordinate::stringFromColumnIndex($colIndex + 1).$rowNum, $val);
            }
            $rowNum++;
        }

        // Grand Total Row
        $grandTotalValues = [
            '-',
            'Grand Total',
            '-',
            '-',
            '-',
            '-',
            '-',
            '-',
            '-',
            '-',
            HotelFormat::money($statement['totalReceived'], $currency),
            HotelFormat::money($statement['totalReceivable'], $currency),
            HotelFormat::money($statement['finalNetBalance'], $currency),
            '',
        ];
        foreach ($grandTotalValues as $colIndex => $val) {
            $sheet->setCellValue(Coordinate::stringFromColumnIndex($colIndex + 1).$rowNum, $val);
        }
        $sheet->getStyle("A{$rowNum}:N{$rowNum}")->getFont()->setBold(true);
        $sheet->getStyle("A{$rowNum}:N{$rowNum}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('E9DDCE');

        $sheet->getStyle("A{$headerRow}:N{$rowNum}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        $sheet->getStyle("H{$headerRow}:M{$rowNum}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

        for ($c = 1; $c <= 14; $c++) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($c))->setAutoSize(true);
        }

        $writer = new Xlsx($spreadsheet);

        return response()->streamDownload(function () use ($writer): void {
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
}
