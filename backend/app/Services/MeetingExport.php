<?php

namespace App\Services;

use App\Models\Meeting;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Turns one meeting's attendance into a file.
 *
 * Everybody expected at the meeting is listed. Somebody with no record at all
 * is reported as Absent, so the sheet is a complete register rather than just
 * the people who happened to scan the code.
 */
class MeetingExport
{
    private const ROLES = [
        'super_admin' => 'Super Admin',
        'admin' => 'Administrator',
        'leader' => 'Leader',
        'student' => 'Student',
    ];

    /**
     * What each stored status is called on paper. An on-time scan is stored as
     * "present" - that is the value the register has always used - but people
     * read it as "On time", so that is what the file says.
     */
    private const STATUS_LABELS = [
        'present' => 'On time',
        'late' => 'Late',
        'absent' => 'Absent',
        'excused' => 'Excused (approved leave)',
    ];

    public static function heading(Meeting $meeting): array
    {
        $stats = $meeting->stats();

        return [
            ['Meeting', $meeting->title],
            ['Date', $meeting->scheduled_at->format('Y-m-d H:i')],
            ['Location', $meeting->location ?: '-'],
            ['Audience', ucfirst($meeting->audience)],
            ['Status', ucfirst($meeting->status)],
            ['Expected', $stats['expected']],
            ['On time', $stats['present']],
            ['Late', $stats['late']],
            ['Absent', $stats['absent']],
            ['Excused (approved leave)', $stats['excused']],
            // Spelled out, because "why was I marked late?" is the first
            // question anybody asks about a register like this.
            ['Scan window', 'On time 0-'.$meeting->late_after.' min, Late '.$meeting->late_after.'-'.$meeting->closes_after.' min'],
            ['Scans close', $meeting->closesAt()->format('Y-m-d H:i')],
            ['Attendance rate', $stats['expected'] > 0
                ? round(($stats['attended'] / $stats['expected']) * 100).'%'
                : '0%'],
        ];
    }

    /** One row per expected attendee. */
    public static function rows(Meeting $meeting): array
    {
        $meeting->loadMissing('attendances');
        $byUser = $meeting->attendances->keyBy('user_id');

        return $meeting->eligibleUsers()->map(function ($user) use ($byUser) {
            $record = $byUser->get($user->id);

            // No record at all means nobody saw them, which is an absence.
            $status = $record?->status ?? 'absent';

            return [
                'name' => $user->name,
                'role' => self::ROLES[$user->role] ?? ucfirst((string) $user->role),
                'email' => $user->email,
                // The raw value drives the row colour; the label is what is read.
                'status' => $status,
                'status_label' => self::STATUS_LABELS[$status] ?? ucfirst($status),
                'checked_in_at' => $record?->checked_in_at?->format('Y-m-d H:i') ?? '-',
                'method' => $record?->method ? strtoupper($record->method) : '-',
                'note' => $record?->note ?? '',
            ];
        })->all();
    }

    public static function headers(): array
    {
        return ['#', 'Name', 'Role', 'Email', 'Status', 'Checked in', 'Method', 'Note'];
    }

    /* ---------------------------------------------------------------------
     | Files
     |--------------------------------------------------------------------- */

    /** A real .xlsx workbook, written to a temp file. */
    public static function xlsx(Meeting $meeting): string
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Attendance');

        $sheet->setCellValue('A1', $meeting->title);
        $sheet->mergeCells('A1:H1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        // Summary block.
        $row = 3;
        foreach (self::heading($meeting) as [$label, $value]) {
            $sheet->setCellValue('A'.$row, (string) $label);
            $sheet->setCellValue('B'.$row, (string) $value);
            $sheet->getStyle('A'.$row)->getFont()->setBold(true);
            $row++;
        }

        // Register.
        $headerRow = $row + 1;
        foreach (self::headers() as $i => $column) {
            $sheet->setCellValue(chr(65 + $i).$headerRow, $column);
        }
        $sheet->getStyle('A'.$headerRow.':H'.$headerRow)->getFont()->setBold(true);
        $sheet->getStyle('A'.$headerRow.':H'.$headerRow)->getFont()->getColor()->setARGB('FFFFFFFF');
        $sheet->getStyle('A'.$headerRow.':H'.$headerRow)->getFill()
            ->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF4F46E5');

        $r = $headerRow + 1;
        foreach (self::rows($meeting) as $index => $data) {
            $sheet->setCellValue('A'.$r, $index + 1);
            $sheet->setCellValue('B'.$r, $data['name']);
            $sheet->setCellValue('C'.$r, $data['role']);
            $sheet->setCellValue('D'.$r, $data['email']);
            $sheet->setCellValue('E'.$r, $data['status_label']);
            $sheet->setCellValue('F'.$r, $data['checked_in_at']);
            $sheet->setCellValue('G'.$r, $data['method']);
            $sheet->setCellValue('H'.$r, $data['note']);

            // Tint each row so the sheet is readable at a glance.
            $tint = match (strtolower($data['status'])) {
                'present' => 'FFD1FAE5',
                'late' => 'FFFEF3C7',
                'excused' => 'FFE0E7FF',
                default => 'FFFEE2E2',
            };
            $sheet->getStyle('A'.$r.':H'.$r)->getFill()
                ->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB($tint);

            $r++;
        }

        $last = max($r - 1, $headerRow);
        $sheet->getStyle('A'.$headerRow.':H'.$last)
            ->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);

        foreach (range('A', 'H') as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }
        $sheet->freezePane('A'.($headerRow + 1));

        $path = tempnam(sys_get_temp_dir(), 'meeting').'.xlsx';
        (new Xlsx($spreadsheet))->save($path);
        $spreadsheet->disconnectWorksheets();

        return $path;
    }

    /** CSV, with a BOM so Excel reads the Khmer characters correctly. */
    public static function csv(Meeting $meeting): string
    {
        $handle = fopen('php://temp', 'r+');

        fwrite($handle, "\xEF\xBB\xBF");

        fputcsv($handle, [$meeting->title]);
        foreach (self::heading($meeting) as [$label, $value]) {
            fputcsv($handle, [$label, $value]);
        }
        fputcsv($handle, []);
        fputcsv($handle, self::headers());

        foreach (self::rows($meeting) as $index => $data) {
            fputcsv($handle, [
                $index + 1, $data['name'], $data['role'], $data['email'],
                $data['status_label'], $data['checked_in_at'], $data['method'], $data['note'],
            ]);
        }

        rewind($handle);
        $content = stream_get_contents($handle);
        fclose($handle);

        return $content;
    }

    /** Tab separated, for pasting straight into a Google Sheet. */
    public static function tsv(Meeting $meeting): string
    {
        $lines = [implode("\t", self::headers())];

        foreach (self::rows($meeting) as $index => $data) {
            $lines[] = implode("\t", [
                $index + 1, $data['name'], $data['role'], $data['email'],
                $data['status_label'], $data['checked_in_at'], $data['method'],
                str_replace(["\t", "\n"], ' ', $data['note']),
            ]);
        }

        return implode("\n", $lines);
    }

    /** A safe file name stem. */
    public static function filename(Meeting $meeting): string
    {
        $slug = preg_replace('/[^A-Za-z0-9]+/', '-', $meeting->title) ?: 'meeting';

        return trim($slug, '-').'-'.$meeting->scheduled_at->format('Y-m-d');
    }
}
