<?php

namespace App\Services;

use App\Models\Bill;
use App\Models\Payment;
use App\Models\Room;
use App\Models\Student;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Csv;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ReportExport
{
    /**
     * Generate an Excel spreadsheet of payments and financial ledger.
     */
    public static function paymentsXlsx(Collection $payments, string $periodLabel, float $khrRate = 4100): string
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Payments Report');

        // Brand colors (Indigo / Slate theme)
        $brandColor = '4F46E5'; // Indigo-600
        $headerColor = '1E293B'; // Slate-800
        $subHeaderBg = 'F1F5F9'; // Slate-100

        // Title Row
        $sheet->setCellValue('A1', 'GSCDorm - Financial & Payment Report');
        $sheet->mergeCells('A1:I1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16)->getColor()->setRGB('FFFFFF');
        $sheet->getStyle('A1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB($brandColor);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT)->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getRowDimension(1)->setRowHeight(36);

        // Subtitle / Filter Row
        $sheet->setCellValue('A2', 'Report Period: ' . $periodLabel . '  |  Generated At: ' . now()->format('Y-m-d H:i') . ' (Exchange Rate: 1 USD = ' . number_format($khrRate) . ' KHR)');
        $sheet->mergeCells('A2:I2');
        $sheet->getStyle('A2')->getFont()->setSize(10)->getColor()->setRGB('64748B');
        $sheet->getStyle('A2')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB($subHeaderBg);
        $sheet->getRowDimension(2)->setRowHeight(22);

        // Column Headers
        $headers = [
            'A3' => '#',
            'B3' => 'Payment No',
            'C3' => 'Bill No',
            'D3' => 'Payer / Student',
            'E3' => 'Room / Bed',
            'F3' => 'Method',
            'G3' => 'Status',
            'H3' => 'Date & Time',
            'I3' => 'Amount (USD)',
        ];

        foreach ($headers as $cell => $text) {
            $sheet->setCellValue($cell, $text);
        }

        $sheet->getStyle('A3:I3')->getFont()->setBold(true)->setSize(11)->getColor()->setRGB('FFFFFF');
        $sheet->getStyle('A3:I3')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB($headerColor);
        $sheet->getStyle('A3:I3')->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyle('I3')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getRowDimension(3)->setRowHeight(26);

        // Data Rows
        $row = 4;
        $totalAmount = 0;

        foreach ($payments as $idx => $payment) {
            $studentName = $payment->student?->full_name ?? $payment->user?->name ?? 'N/A';
            $roomName = $payment->student?->bed?->room?->room_number 
                ? 'Room ' . $payment->student->bed->room->room_number . ' (Bed ' . $payment->student->bed->bed_number . ')'
                : 'N/A';

            $amount = (float) $payment->amount;
            $totalAmount += $amount;

            $sheet->setCellValue('A' . $row, $idx + 1);
            $sheet->setCellValue('B' . $row, $payment->payment_number ?: ('PAY-' . $payment->id));
            $sheet->setCellValue('C' . $row, $payment->bill?->bill_number ?: '-');
            $sheet->setCellValue('D' . $row, $studentName);
            $sheet->setCellValue('E' . $row, $roomName);
            $sheet->setCellValue('F' . $row, strtoupper($payment->payment_method ?: 'CASH'));
            $sheet->setCellValue('G' . $row, ucfirst($payment->status ?: 'completed'));
            $sheet->setCellValue('H' . $row, $payment->paid_at ? $payment->paid_at->format('Y-m-d H:i') : $payment->created_at->format('Y-m-d H:i'));
            $sheet->setCellValue('I' . $row, $amount);

            $sheet->getStyle('I' . $row)->getNumberFormat()->setFormatCode('$#,##0.00');
            $sheet->getStyle('I' . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

            // Alternate row shading
            if ($idx % 2 === 1) {
                $sheet->getStyle('A' . $row . ':I' . $row)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F8FAFC');
            }

            $row++;
        }

        // Summary Total Row
        $sheet->setCellValue('A' . $row, 'TOTAL (' . count($payments) . ' Transactions)');
        $sheet->mergeCells('A' . $row . ':H' . $row);
        $sheet->setCellValue('I' . $row, $totalAmount);

        $sheet->getStyle('A' . $row . ':I' . $row)->getFont()->setBold(true)->setSize(11);
        $sheet->getStyle('A' . $row . ':I' . $row)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('E2E8F0');
        $sheet->getStyle('A' . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle('I' . $row)->getNumberFormat()->setFormatCode('$#,##0.00');
        $sheet->getStyle('I' . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getRowDimension($row)->setRowHeight(24);

        // KHR Total conversion row below
        $khrRow = $row + 1;
        $sheet->setCellValue('A' . $khrRow, 'Equivalent in KHR: ' . number_format($totalAmount * $khrRate) . ' ៛');
        $sheet->mergeCells('A' . $khrRow . ':I' . $khrRow);
        $sheet->getStyle('A' . $khrRow)->getFont()->setItalic(true)->setSize(10)->getColor()->setRGB('475569');
        $sheet->getStyle('A' . $khrRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

        // Borders
        $sheet->getStyle('A3:I' . $row)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('CBD5E1');

        // Auto size columns
        foreach (range('A', 'I') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $tmpPath = tempnam(sys_get_temp_dir(), 'dormpay_rep_') . '.xlsx';
        $writer = new Xlsx($spreadsheet);
        $writer->save($tmpPath);

        return $tmpPath;
    }

    /**
     * Generate an Excel spreadsheet of all dorm bills / invoices.
     */
    public static function billsXlsx(Collection $bills, string $periodLabel): string
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Bills Report');

        $brandColor = '2563EB'; // Blue-600
        $headerColor = '1E293B';

        $sheet->setCellValue('A1', 'GSCDorm - Invoices & Receivables Report');
        $sheet->mergeCells('A1:J1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16)->getColor()->setRGB('FFFFFF');
        $sheet->getStyle('A1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB($brandColor);
        $sheet->getRowDimension(1)->setRowHeight(36);

        $sheet->setCellValue('A2', 'Period: ' . $periodLabel . ' | Generated At: ' . now()->format('Y-m-d H:i'));
        $sheet->mergeCells('A2:J2');
        $sheet->getStyle('A2')->getFont()->setSize(10)->getColor()->setRGB('64748B');
        $sheet->getStyle('A2')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F1F5F9');
        $sheet->getRowDimension(2)->setRowHeight(22);

        $headers = [
            'A3' => '#',
            'B3' => 'Invoice No',
            'C3' => 'Resident',
            'D3' => 'Room',
            'E3' => 'Period (Month/Year)',
            'F3' => 'Total Due',
            'G3' => 'Discounts',
            'H3' => 'Amount Paid',
            'I3' => 'Remaining Balance',
            'J3' => 'Status',
        ];

        foreach ($headers as $cell => $text) {
            $sheet->setCellValue($cell, $text);
        }

        $sheet->getStyle('A3:J3')->getFont()->setBold(true)->setSize(11)->getColor()->setRGB('FFFFFF');
        $sheet->getStyle('A3:J3')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB($headerColor);
        $sheet->getRowDimension(3)->setRowHeight(26);

        $row = 4;
        $totalDueSum = 0;
        $totalPaidSum = 0;
        $totalRemainingSum = 0;

        foreach ($bills as $idx => $bill) {
            $studentName = $bill->student?->full_name ?? $bill->user?->name ?? 'N/A';
            $roomName = $bill->student?->bed?->room?->room_number ? 'Room ' . $bill->student->bed->room->room_number : 'N/A';

            $due = (float) $bill->total_due;
            $disc = (float) $bill->discounts;
            $paid = (float) $bill->amount_paid;
            $rem = (float) $bill->remaining_balance;

            $totalDueSum += $due;
            $totalPaidSum += $paid;
            $totalRemainingSum += $rem;

            $sheet->setCellValue('A' . $row, $idx + 1);
            $sheet->setCellValue('B' . $row, $bill->bill_number ?: ('INV-' . $bill->id));
            $sheet->setCellValue('C' . $row, $studentName);
            $sheet->setCellValue('D' . $row, $roomName);
            $sheet->setCellValue('E' . $row, $bill->month . '/' . $bill->year);
            $sheet->setCellValue('F' . $row, $due);
            $sheet->setCellValue('G' . $row, $disc);
            $sheet->setCellValue('H' . $row, $paid);
            $sheet->setCellValue('I' . $row, $rem);
            $sheet->setCellValue('J' . $row, strtoupper($bill->status ?: 'UNPAID'));

            $sheet->getStyle('F' . $row . ':I' . $row)->getNumberFormat()->setFormatCode('$#,##0.00');

            if ($idx % 2 === 1) {
                $sheet->getStyle('A' . $row . ':J' . $row)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F8FAFC');
            }

            $row++;
        }

        // Totals row
        $sheet->setCellValue('A' . $row, 'TOTAL (' . count($bills) . ' Invoices)');
        $sheet->mergeCells('A' . $row . ':E' . $row);
        $sheet->setCellValue('F' . $row, $totalDueSum);
        $sheet->setCellValue('H' . $row, $totalPaidSum);
        $sheet->setCellValue('I' . $row, $totalRemainingSum);

        $sheet->getStyle('A' . $row . ':J' . $row)->getFont()->setBold(true)->setSize(11);
        $sheet->getStyle('A' . $row . ':J' . $row)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('E2E8F0');
        $sheet->getStyle('F' . $row . ':I' . $row)->getNumberFormat()->setFormatCode('$#,##0.00');
        $sheet->getStyle('A3:J' . $row)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('CBD5E1');

        foreach (range('A', 'J') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $tmpPath = tempnam(sys_get_temp_dir(), 'dormpay_bills_') . '.xlsx';
        $writer = new Xlsx($spreadsheet);
        $writer->save($tmpPath);

        return $tmpPath;
    }

    /**
     * Generate CSV content with UTF-8 BOM for Khmer character support.
     */
    public static function csv(array $headers, array $rows): string
    {
        $handle = fopen('php://temp', 'r+');
        // UTF-8 BOM
        fputs($handle, "\xEF\xBB\xBF");

        fputcsv($handle, $headers);

        foreach ($rows as $row) {
            fputcsv($handle, $row);
        }

        rewind($handle);
        $content = stream_get_contents($handle);
        fclose($handle);

        return $content ?: '';
    }
}
