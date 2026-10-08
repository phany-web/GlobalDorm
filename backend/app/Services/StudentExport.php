<?php

namespace App\Services;

use App\Models\Student;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Every student as one Excel sheet.
 *
 * The office asked for all of it: every student, and every field that was
 * filled in - the login account, the studies, the vehicle, the emergency
 * contact, the room they live in, the discount they carry, and when the record
 * was created and last touched. Nothing is summarised away, so the file is a
 * complete off-line copy of the register rather than a report about it.
 *
 * The columns are declared once, in COLUMNS, and both the header row and the
 * data rows are built from that same list. A new field therefore cannot end up
 * in the data without a label, or the other way round.
 */
class StudentExport
{
    /**
     * The columns in the order they appear, each as
     * [key, English label, Khmer label].
     *
     * The order follows the way the office reads a student: who they are, the
     * account they sign in with, what they study, transport, next of kin,
     * where they sleep, then the money and the bookkeeping.
     */
    private const COLUMNS = [
        ['no', '#', '#'],

        ['student_id', 'Student ID', 'លេខសម្គាល់និស្សិត'],
        ['full_name', 'Full name', 'ឈ្មោះពេញ'],
        ['gender', 'Gender', 'ភេទ'],
        ['date_of_birth', 'Date of birth', 'ថ្ងៃខែឆ្នាំកំណើត'],
        ['age', 'Age', 'អាយុ'],

        ['email', 'Email', 'អាសយដ្ឋានអ៊ីមែល'],
        ['account_name', 'Account name', 'ឈ្មោះគណនី'],
        ['phone', 'Phone', 'ទូរស័ព្ទ'],
        ['account_status', 'Account status', 'ស្ថានភាពគណនី'],
        ['approved_at', 'Approved at', 'កាលបរិច្ឆេទអនុម័ត'],
        ['sign_in_method', 'Sign-in method', 'វិធីចូលប្រើ'],
        ['photo', 'Photo', 'រូបថត'],

        ['university', 'University', 'សាកលវិទ្យាល័យ'],
        ['faculty', 'Faculty', 'មហាវិទ្យាល័យ'],
        ['major', 'Major', 'ជំនាញ'],
        ['year_of_study', 'Year of study', 'ឆ្នាំសិក្សា'],
        ['study_type', 'Study status', 'ស្ថានភាពសិក្សា'],
        ['workplace', 'Workplace', 'ទីកន្លែងធ្វើការ'],
        ['position', 'Position', 'តួនាទី'],

        ['vehicle_type', 'Vehicle', 'យានយន្ត'],
        ['vehicle_plate', 'License plate', 'ស្លាកលេខ'],
        ['vehicle_model', 'Vehicle model', 'ម៉ូដែលយានយន្ត'],
        ['vehicle_photo_1', 'Vehicle photo 1', 'រូបយានយន្ត ១'],
        ['vehicle_photo_2', 'Vehicle photo 2', 'រូបយានយន្ត ២'],

        ['emergency_contact_name', 'Emergency contact', 'ទំនាក់ទំនងបន្ទាន់'],
        ['emergency_contact_phone', 'Emergency phone', 'ទូរស័ព្ទបន្ទាន់'],

        ['dorm', 'Dormitory', 'អគារស្នាក់នៅ'],
        ['building', 'Building', 'អគារ'],
        ['floor', 'Floor', 'ជាន់'],
        ['room', 'Room', 'បន្ទប់'],
        ['bed', 'Bed', 'គ្រែ'],
        ['room_capacity', 'Room capacity', 'ចំណុះបន្ទប់'],
        ['room_rent', 'Room rent (USD)', 'ថ្លៃជួលបន្ទប់ (USD)'],
        ['check_in_date', 'Check-in date', 'ថ្ងៃចូលស្នាក់នៅ'],
        ['check_out_date', 'Check-out date', 'ថ្ងៃចេញ'],
        ['status', 'Status', 'ស្ថានភាព'],

        ['discount_type', 'Discount type', 'ប្រភេទបញ្ចុះតម្លៃ'],
        ['discount_value', 'Discount value', 'តម្លៃបញ្ចុះ'],
        ['discount_summary', 'Discount (summary)', 'បញ្ចុះតម្លៃ (សង្ខេប)'],
        ['discount_note', 'Discount note', 'កំណត់សម្គាល់បញ្ចុះតម្លៃ'],
        ['discount_rules', 'Discount rules (JSON)', 'ច្បាប់បញ្ចុះតម្លៃ (JSON)'],

        ['record_id', 'Record ID', 'លេខកំណត់ត្រា'],
        ['user_id', 'Account ID', 'លេខគណនី'],
        ['bed_id', 'Bed ID', 'លេខគ្រែ'],
        ['created_at', 'Registered', 'បានចុះឈ្មោះ'],
        ['updated_at', 'Last updated', 'កែប្រែចុងក្រោយ'],
    ];

    /**
     * The count column stays narrow, and the three columns holding a link are
     * given a fixed width instead of being sized to fit a long address.
     */
    private const FIXED_WIDTHS = [
        'no' => 6,
        'photo' => 28,
        'vehicle_photo_1' => 28,
        'vehicle_photo_2' => 28,
    ];

    /** The labels of the header row, in the language asked for. */
    public static function headers(string $lang = 'en'): array
    {
        $index = $lang === 'km' ? 2 : 1;

        return array_map(fn (array $column) => $column[$index], self::COLUMNS);
    }

    /**
     * What sits above the table: what the file is, when it was taken and how
     * many records it holds. The office keeps these files for years, so the
     * stamp on the front has to be readable on its own.
     */
    public static function heading(Collection $students, string $lang = 'en'): array
    {
        $count = $students->count();

        if ($lang === 'km') {
            return [
                'បញ្ជីនិស្សិត',
                'នាំចេញនៅ '.now()->format('Y-m-d H:i').' · និស្សិត '.$count.' នាក់',
            ];
        }

        return [
            'Student list',
            'Exported '.now()->format('Y-m-d H:i').' · '.$count.' '.($count === 1 ? 'student' : 'students'),
        ];
    }

    /** One row per student, in the column order declared above. */
    public static function rows(Collection $students): array
    {
        return $students
            ->values()
            ->map(fn (Student $student, int $index) => self::row($student, $index + 1))
            ->all();
    }

    private static function row(Student $student, int $number): array
    {
        $user = $student->user;
        $room = $student->bed?->room;
        $floor = $room?->floor;
        $building = $floor?->building;
        $rules = $student->itemRules();

        return [
            'no' => $number,

            'student_id' => $student->student_id,
            'full_name' => $student->full_name,
            'gender' => $student->gender,
            'date_of_birth' => self::date($student->date_of_birth),
            'age' => $student->age,

            'email' => $user?->email,
            'account_name' => $user?->name,
            'phone' => $user?->phone,
            'account_status' => $user?->approval_status,
            'approved_at' => self::dateTime($user?->approved_at),
            'sign_in_method' => $user ? ($user->usesGoogle() ? 'Google' : 'Password') : '',
            'photo' => $user?->photo,

            'university' => $student->university,
            'faculty' => $student->faculty,
            'major' => $student->major,
            'year_of_study' => $student->year_of_study,
            'study_type' => $student->study_type,
            'workplace' => $student->workplace,
            'position' => $student->position,

            'vehicle_type' => $student->vehicle_type,
            'vehicle_plate' => $student->vehicle_plate,
            'vehicle_model' => $student->vehicle_model,
            'vehicle_photo_1' => MediaStorage::url($student->vehicle_photo_1),
            'vehicle_photo_2' => MediaStorage::url($student->vehicle_photo_2),

            'emergency_contact_name' => $student->emergency_contact_name,
            'emergency_contact_phone' => $student->emergency_contact_phone,

            'dorm' => $building?->dorm?->name,
            'building' => $building?->name,
            'floor' => $floor?->name,
            'room' => $room?->room_number,
            'bed' => $student->bed?->bed_number,
            'room_capacity' => $room ? (int) $room->capacity : '',
            'room_rent' => $room ? (float) $room->monthly_rent : '',
            'check_in_date' => self::date($student->check_in_date),
            'check_out_date' => self::date($student->check_out_date),
            'status' => $student->status,

            'discount_type' => $student->discount_type,
            'discount_value' => $rules === [] ? '' : (float) $student->discount_value,
            'discount_summary' => $rules === [] ? '' : $student->discountLabel(),
            'discount_note' => $student->discount_note,
            'discount_rules' => $student->discount_rules
                ? json_encode($student->discount_rules, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
                : '',

            'record_id' => $student->id,
            'user_id' => $student->user_id,
            'bed_id' => $student->bed_id ?? '',
            'created_at' => self::dateTime($student->created_at),
            'updated_at' => self::dateTime($student->updated_at),
        ];
    }

    /** A date column as text, so no spreadsheet re-formats it on the way in. */
    private static function date(mixed $value): string
    {
        return $value ? $value->format('Y-m-d') : '';
    }

    private static function dateTime(mixed $value): string
    {
        return $value ? $value->format('Y-m-d H:i') : '';
    }

    /**
     * Write the whole register out and hand back the temporary file it lives
     * in. The caller sends it and deletes it afterwards, the way the meeting
     * export does.
     *
     * Every cell is written with its type spelled out. Left to guess, a
     * spreadsheet turns "2026-10-08" into a date serial and eats the leading
     * zero of a phone number, which is exactly the sort of quiet damage an
     * export must not do.
     */
    public static function xlsx(Collection $students, string $lang = 'en'): string
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle($lang === 'km' ? 'និស្សិត' : 'Students');

        $heading = self::heading($students, $lang);
        $labels = self::headers($lang);
        $keys = array_column(self::COLUMNS, 0);
        $lastColumn = Coordinate::stringFromColumnIndex(count($labels));
        $headerRow = count($heading) + 2;              // one blank line under the summary

        foreach ($heading as $index => $line) {
            $sheet->setCellValue('A'.($index + 1), $line);
        }
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);

        foreach ($labels as $index => $label) {
            $sheet->setCellValueExplicit(
                Coordinate::stringFromColumnIndex($index + 1).$headerRow,
                (string) $label,
                DataType::TYPE_STRING,
            );
        }

        $header = 'A'.$headerRow.':'.$lastColumn.$headerRow;
        $sheet->getStyle($header)->getFont()->setBold(true);
        $sheet->getStyle($header)->getFont()->getColor()->setARGB('FFFFFFFF');
        $sheet->getStyle($header)->getFill()
            ->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF4F46E5');
        $sheet->getStyle($header)->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);

        $row = $headerRow + 1;
        foreach (self::rows($students) as $data) {
            foreach ($keys as $index => $key) {
                $value = $data[$key] ?? '';
                $cell = Coordinate::stringFromColumnIndex($index + 1).$row;

                if (is_int($value) || is_float($value)) {
                    $sheet->setCellValueExplicit($cell, $value, DataType::TYPE_NUMERIC);
                } else {
                    $sheet->setCellValueExplicit($cell, (string) ($value ?? ''), DataType::TYPE_STRING);
                }
            }
            $row++;
        }

        $last = max($row - 1, $headerRow);
        $sheet->getStyle('A'.$headerRow.':'.$lastColumn.$last)
            ->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);

        // The headings stay put while the office scrolls, and the filters are
        // there for the one question they always ask: who is on which floor.
        $sheet->freezePane('A'.($headerRow + 1));
        $sheet->setAutoFilter('A'.$headerRow.':'.$lastColumn.$last);

        foreach ($keys as $index => $key) {
            $column = Coordinate::stringFromColumnIndex($index + 1);

            if (isset(self::FIXED_WIDTHS[$key])) {
                $sheet->getColumnDimension($column)->setWidth(self::FIXED_WIDTHS[$key]);
            } else {
                $sheet->getColumnDimension($column)->setAutoSize(true);
            }
        }

        $path = tempnam(sys_get_temp_dir(), 'students').'.xlsx';
        (new Xlsx($spreadsheet))->save($path);
        $spreadsheet->disconnectWorksheets();

        return $path;
    }

    /** The name the browser saves it under. */
    public static function filename(): string
    {
        return 'dormpay-students-'.now()->format('Y-m-d').'.xlsx';
    }
}
