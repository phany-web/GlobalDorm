<?php

namespace Tests\Feature;

use App\Models\Bed;
use App\Models\Building;
use App\Models\Dorm;
use App\Models\Floor;
use App\Models\Room;
use App\Models\Student;
use App\Models\User;
use App\Services\StudentExport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

/**
 * The office asked to be able to take the whole register out of DormPay and put
 * it in a spreadsheet. What matters is not that a file comes back - it is that
 * nothing recorded about a student is missing from it, so most of what is
 * checked here is the contents of the sheet rather than the response.
 */
class StudentExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_student_may_not_take_the_register_out(): void
    {
        $student = $this->student();

        $response = $this->withToken($student->user->createToken('test')->plainTextToken)
            ->get('/api/students/export');

        $response->assertForbidden();
    }

    public function test_an_admin_downloads_every_column_and_every_row(): void
    {
        $filled = $this->student();
        $this->bareStudent();

        $response = $this->export();

        $response->assertOk();
        $this->assertStringContainsString('spreadsheetml.sheet', $response->headers->get('content-type'));
        $this->assertStringContainsString('dormpay-students-', $response->headers->get('content-disposition'));
        $this->assertStringContainsString('.xlsx', $response->headers->get('content-disposition'));

        $rows = $this->sheetOf($response->getFile()->getPathname());

        // Two lines of front matter say what the file is and how many records
        // it holds, then one blank line, then the table.
        $this->assertSame('Student list', $rows[0][0]);
        $this->assertStringContainsString('2 students', $rows[1][0]);

        $headerRow = $this->headerRow($rows);
        $headers = StudentExport::headers();
        $this->assertSame($headers, array_slice($rows[$headerRow], 0, count($headers)));

        $this->assertCount(2, array_slice($rows, $headerRow + 1), 'One row per student, both of them.');

        $exported = $this->rowOf($rows, $headerRow, $filled->student_id);
        $bare = $this->rowOf($rows, $headerRow, 'STU002');

        $this->assertExportedFields($exported, $filled);
        $this->assertBlankFieldsAreStillThere($bare);
    }

    public function test_the_headings_follow_the_asked_for_language(): void
    {
        $this->student();

        $rows = $this->sheetOf($this->export(['lang' => 'km'])->getFile()->getPathname());
        $khmer = StudentExport::headers('km');
        $headerRow = $this->headerRow($rows, $khmer);
        $header = array_slice($rows[$headerRow], 0, count($khmer));

        $this->assertSame('បញ្ជីនិស្សិត', $rows[0][0]);
        $this->assertSame($khmer, $header);
        $this->assertSame(count(StudentExport::headers()), count($khmer), 'the same columns, in the same order');
        $this->assertSame('លេខសម្គាល់និស្សិត', $header[1]);
    }

    /** Everything the pages can record about one student, cell by cell. */
    private function assertExportedFields(array $exported, Student $student): void
    {
        // Who they are.
        $this->assertSame(1, $exported['#']);
        $this->assertSame('STU001', $exported['Student ID']);
        $this->assertSame('Sok Dara', $exported['Full name']);
        $this->assertSame('female', $exported['Gender']);
        $this->assertSame('2003-05-14', $exported['Date of birth']);
        $this->assertGreaterThan(0, $exported['Age']);

        // The account they sign in with, which lives on the user.
        $this->assertSame('dara@example.com', $exported['Email']);
        $this->assertSame('Dara Sok', $exported['Account name']);
        $this->assertSame('012345678', $exported['Phone']);
        $this->assertSame('approved', $exported['Account status']);
        $this->assertSame('Password', $exported['Sign-in method']);
        $this->assertNotSame('', $exported['Approved at']);

        // Studies, and the work that goes with them.
        $this->assertSame('RUPP', $exported['University']);
        $this->assertSame('Science', $exported['Faculty']);
        $this->assertSame('Computer Science', $exported['Major']);
        $this->assertSame('Year 2', $exported['Year of study']);
        $this->assertSame('work_study', $exported['Study status']);
        $this->assertSame('Cafe Angkor', $exported['Workplace']);
        $this->assertSame('Barista', $exported['Position']);

        // The vehicle, down to both photos.
        $this->assertSame('motorcycle', $exported['Vehicle']);
        $this->assertSame('1B-1234', $exported['License plate']);
        $this->assertSame('Honda Dream', $exported['Vehicle model']);
        $this->assertSame('https://example.com/vehicle-1.jpg', $exported['Vehicle photo 1']);
        $this->assertSame('https://example.com/vehicle-2.jpg', $exported['Vehicle photo 2']);

        // Next of kin.
        $this->assertSame('Mom Sok', $exported['Emergency contact']);
        $this->assertSame('099888777', $exported['Emergency phone']);

        // Where they sleep: the export has to reach through the relations.
        $this->assertSame('Main Hall', $exported['Dormitory']);
        $this->assertSame('Block A', $exported['Building']);
        $this->assertSame('Floor 1', $exported['Floor']);
        $this->assertSame('101', $exported['Room']);
        $this->assertSame('A', $exported['Bed']);
        $this->assertSame(4, $exported['Room capacity']);
        $this->assertSame(60.0, $exported['Room rent (USD)']);
        $this->assertSame('2026-01-05', $exported['Check-in date']);
        $this->assertSame('active', $exported['Status']);

        // The discount, and the bookkeeping behind the record.
        $this->assertSame('amount', $exported['Discount type']);
        $this->assertSame(5.0, $exported['Discount value']);
        $this->assertStringContainsString('5.00', $exported['Discount (summary)']);
        $this->assertSame('Orphan', $exported['Discount note']);
        $this->assertSame(
            ['monthly_rent' => ['type' => 'amount', 'value' => 5, 'note' => 'Orphan']],
            json_decode($exported['Discount rules (JSON)'], true),
        );
        $this->assertSame($student->id, $exported['Record ID']);
        $this->assertSame($student->user_id, $exported['Account ID']);
        $this->assertSame($student->bed_id, $exported['Bed ID']);
        $this->assertNotSame('', $exported['Registered']);
        $this->assertNotSame('', $exported['Last updated']);
    }

    /**
     * A student who filled in nothing at all still gets a whole row: the gaps
     * are blank cells, not columns that quietly disappeared.
     */
    private function assertBlankFieldsAreStillThere(array $bare): void
    {
        $this->assertCount(count(StudentExport::headers()), $bare);
        $this->assertSame(2, $bare['#']);
        $this->assertSame('STU002', $bare['Student ID']);
        $this->assertBlank($bare['Dormitory'], 'Dormitory');
        $this->assertBlank($bare['Room rent (USD)'], 'Room rent (USD)');
        $this->assertBlank($bare['Date of birth'], 'Date of birth');
        $this->assertBlank($bare['Photo'], 'Photo');
        $this->assertBlank($bare['Discount value'], 'Discount value');
        $this->assertBlank($bare['Discount (summary)'], 'Discount (summary)');
        $this->assertBlank($bare['Discount rules (JSON)'], 'Discount rules (JSON)');
    }

    /** A gap in the record is a blank cell - nothing typed, nothing invented. */
    private function assertBlank(mixed $value, string $column): void
    {
        $this->assertTrue(
            $value === null || $value === '',
            $column.' should be blank, found '.var_export($value, true).'.',
        );
    }

    /* ---------------------------------------------------------------------
     | Fixtures and helpers
     |--------------------------------------------------------------------- */

    private function export(array $query = [])
    {
        $admin = User::create([
            'name' => 'Admin Person',
            'email' => 'admin@example.com',
            'password' => 'secret123',
            'role' => 'admin',
            'approval_status' => 'approved',
        ]);

        return $this->withToken($admin->createToken('test')->plainTextToken)
            ->get('/api/students/export'.($query ? '?'.http_build_query($query) : ''));
    }

    /**
     * A student with every field the pages can fill in, living in a real bed in
     * a real room: the export has to reach through those relations too.
     */
    private function student(): Student
    {
        $user = User::create([
            'name' => 'Dara Sok',
            'email' => 'dara@example.com',
            'password' => 'secret123',
            'phone' => '012345678',
            'role' => 'student',
            'approval_status' => 'approved',
        ]);

        $room = Room::create([
            'floor_id' => $this->floor()->id,
            'room_number' => '101',
            'code' => 'R101',
            'capacity' => 4,
            'monthly_rent' => 60,
        ]);

        $bed = Bed::create(['room_id' => $room->id, 'bed_number' => 'A', 'code' => 'R101-A']);

        return Student::create([
            'user_id' => $user->id,
            'bed_id' => $bed->id,
            'student_id' => 'STU001',
            'full_name' => 'Sok Dara',
            'gender' => 'female',
            'date_of_birth' => '2003-05-14',
            'university' => 'RUPP',
            'faculty' => 'Science',
            'major' => 'Computer Science',
            'year_of_study' => 'Year 2',
            'study_type' => 'work_study',
            'workplace' => 'Cafe Angkor',
            'position' => 'Barista',
            'vehicle_type' => 'motorcycle',
            'vehicle_plate' => '1B-1234',
            'vehicle_model' => 'Honda Dream',
            'vehicle_photo_1' => 'https://example.com/vehicle-1.jpg',
            'vehicle_photo_2' => 'https://example.com/vehicle-2.jpg',
            'emergency_contact_name' => 'Mom Sok',
            'emergency_contact_phone' => '099888777',
            'check_in_date' => '2026-01-05',
            'status' => 'active',
            'discount_type' => 'amount',
            'discount_value' => 5,
            'discount_note' => 'Orphan',
            'discount_rules' => ['monthly_rent' => ['type' => 'amount', 'value' => 5, 'note' => 'Orphan']],
        ]);
    }

    /** A student who filled in nothing but the fields the form insists on. */
    private function bareStudent(): Student
    {
        $user = User::create([
            'name' => 'Bare Person',
            'email' => 'bare@example.com',
            'password' => 'secret123',
            'role' => 'student',
            'approval_status' => 'pending',
        ]);

        return Student::create([
            'user_id' => $user->id,
            'student_id' => 'STU002',
            'full_name' => 'Bare Person',
            'gender' => 'male',
        ]);
    }

    private function floor(): Floor
    {
        $dorm = Dorm::create(['name' => 'Main Hall', 'code' => 'MH']);
        $building = Building::create(['dorm_id' => $dorm->id, 'name' => 'Block A', 'code' => 'BA']);

        return Floor::create([
            'building_id' => $building->id,
            'name' => 'Floor 1',
            'code' => 'F1',
            'floor_number' => 1,
        ]);
    }

    /** The sheet as rows of values, ready to be read the way a person would. */
    private function sheetOf(string $path): array
    {
        $spreadsheet = IOFactory::load($path);
        $rows = $spreadsheet->getActiveSheet()->toArray(null, true, false, false);
        $spreadsheet->disconnectWorksheets();

        @unlink($path);

        return $rows;
    }

    /** The index of the row carrying the column headings. */
    private function headerRow(array $rows, ?array $headers = null): int
    {
        $headers = $headers ?? StudentExport::headers();

        foreach ($rows as $index => $row) {
            if (array_slice($row, 0, count($headers)) === $headers) {
                return $index;
            }
        }

        $this->fail('The sheet has no header row.');
    }

    /** One student's row, keyed by column heading. */
    private function rowOf(array $rows, int $headerRow, string $studentId): array
    {
        $headers = array_slice($rows[$headerRow], 0, count(StudentExport::headers()));

        foreach (array_slice($rows, $headerRow + 1) as $row) {
            $cells = array_pad(array_slice($row, 0, count($headers)), count($headers), null);

            if ($cells[1] === $studentId) {
                return array_combine($headers, $cells);
            }
        }

        $this->fail('No row for '.$studentId.'.');
    }
}
