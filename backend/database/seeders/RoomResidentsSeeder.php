<?php

namespace Database\Seeders;

use App\Models\Bed;
use App\Models\Notification;
use App\Models\Room;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Check a roomful of new students into one more room.
 *
 * A room used to have to be filled by hand, one student at a time, through the
 * admin's "Add student" screen - slow when a demo or a test needs a room with
 * residents in it. This puts the whole room in at once.
 *
 * It mirrors that screen exactly (StudentController::store) rather than writing
 * rows of its own: the account is created already approved, the bed is marked
 * occupied, the student is checked in today and gets the same welcome message,
 * so a seeded student is indistinguishable from one the office typed in. No
 * bill is created - the invoice is meant to be raised from the billing screen.
 *
 * Change the two constants below and run it:
 *
 *     php artisan db:seed --class=RoomResidentsSeeder
 *
 * It is safe to run more than once. Only beds nobody is in are used, the
 * student numbers carry on from the highest one already there, and an email
 * that is somehow taken is stepped aside rather than clashing.
 */
class RoomResidentsSeeder extends Seeder
{
    /** The room to fill, by its code. */
    private const ROOM = 'F2-R05';

    /** How many of that room's empty beds to fill. */
    private const COUNT = 6;

    /** The password every demo account shares, as in DatabaseSeeder. */
    private const PASSWORD = 'password';

    /** Names used on a men's floor, taken from the top. */
    private const BOYS = [
        'Sok Chanthou', 'Yim Phearum', 'Chea Kimlong', 'Nou Sereyvuth',
        'Khiev Dara', 'Meas Panha', 'Ly Chansopheak', 'Chhay Vuthy',
        'Seng Rathanak', 'Om Sokchea', 'Prak Vichea', 'Kong Viseth',
    ];

    /** Names used on a women's floor, taken from the top. */
    private const GIRLS = [
        'Sok Chanlina', 'Yim Phearun', 'Chea Kimheang', 'Nou Sereyroth',
        'Khiev Dany', 'Meas Sisowath', 'Ly Chansophea', 'Chhay Vannary',
        'Seng Rathanak', 'Om Sokunthea', 'Prak Vicheka', 'Kong Visal',
    ];

    /** What each new student studies, handed out in turn. */
    private const STUDIES = [
        ['Royal University of Phnom Penh', 'Information Technology', 'Computer Science', 'Year 1', 'study'],
        ['Institute of Technology of Cambodia', 'Engineering', 'Electrical Engineering', 'Year 2', 'work_study'],
        ['Norton University', 'Business', 'Accounting', 'Year 3', 'study'],
        ['CamEd Business School', 'Finance', 'Banking', 'Year 4', 'work'],
        ['Royal University of Phnom Penh', 'Science', 'Mathematics', 'Year 2', 'study'],
        ['Pannasastra University of Cambodia', 'Social Science', 'Sociology', 'Year 1', 'study'],
    ];

    /** Where the ones who also work spend their days, handed out in turn. */
    private const JOBS = [
        ['KFC', 'Cashier'],
        ['ABC Construction', 'Intern'],
        ['ACLEDA Bank', 'Teller'],
        ['Smart Axiata', 'Customer Support'],
        ['NagaWorld', 'Hostess'],
        ['Sok & Associates Law Office', 'Assistant'],
    ];

    public function run(): void
    {
        $room = Room::where('code', self::ROOM)->orderBy('id')->first();

        if (! $room) {
            $this->command?->error('There is no room coded '.self::ROOM.'. Nothing was done.');

            return;
        }

        $floor = $room->floor()->with('building.dorm')->first();
        $feminine = $floor?->gender === 'female';

        // The beds nobody is in yet, lowest number first, so the new students
        // sit beside whoever is already there instead of leaving a gap.
        $beds = Bed::where('room_id', $room->id)
            ->whereDoesntHave('student')
            ->orderBy('bed_number')
            ->limit(self::COUNT)
            ->get();

        if ($beds->isEmpty()) {
            $this->command?->warn('Every bed in '.$room->code.' is taken already. Nothing was done.');

            return;
        }

        $admin = User::where('role', 'admin')->orderBy('id')->first();
        $names = $feminine ? self::GIRLS : self::BOYS;
        $next = $this->nextStudentNumber();
        $rows = [];

        DB::transaction(function () use ($beds, $names, $admin, $room, $floor, $feminine, &$next, &$rows) {
            foreach ($beds as $index => $bed) {
                [$university, $faculty, $major, $year, $studyType] = self::STUDIES[$index % count(self::STUDIES)];
                [$workplace, $position] = self::JOBS[$index % count(self::JOBS)];
                $name = $names[$index % count($names)];
                $studentId = 'STU'.str_pad((string) $next, 3, '0', STR_PAD_LEFT);
                // Only the ones who also work carry an employer.
                $employed = in_array($studyType, ['work', 'work_study'], true);
                $next++;

                $user = User::create([
                    'name' => $name,
                    'email' => $this->freeEmail($name),
                    'password' => self::PASSWORD,
                    'role' => 'student',
                    'phone' => '+855 12 '.str_pad((string) (200000 + $next * 137), 6, '0', STR_PAD_LEFT),
                    // The office is signing them in, so the account works at
                    // once - nobody has to approve it afterwards.
                    'approval_status' => 'approved',
                    'approved_at' => now(),
                    'approved_by' => $admin?->id,
                ]);

                $student = Student::create([
                    'user_id' => $user->id,
                    'bed_id' => $bed->id,
                    'student_id' => $studentId,
                    'full_name' => $name,
                    'gender' => $feminine ? 'female' : 'male',
                    'date_of_birth' => now()->subYears(19)->subDays($index * 23),
                    'university' => $university,
                    'faculty' => $faculty,
                    'major' => $major,
                    'year_of_study' => $year,
                    'study_type' => $studyType,
                    'workplace' => $employed ? $workplace : null,
                    'position' => $employed ? $position : null,
                    'vehicle_type' => 'none',
                    'emergency_contact_name' => 'Parent of '.$name,
                    'emergency_contact_phone' => '+855 99 111 222',
                    'check_in_date' => now(),
                    'status' => 'active',
                ]);

                $bed->update(['status' => 'occupied']);

                Notification::create([
                    'user_id' => $user->id,
                    'title' => 'Welcome to GSCDorm!',
                    'message' => 'Welcome to '.($floor?->building?->dorm?->name ?? 'the dorm')
                        .'! Your room is '.$room->code.' Bed '.$bed->bed_number,
                    'type' => 'general',
                ]);

                $rows[] = [
                    $student->student_id,
                    $student->full_name,
                    $bed->bed_number,
                    $user->email,
                    self::PASSWORD,
                ];
            }
        });

        $this->command?->info('Checked '.count($rows).' student(s) into '.$room->code.' ('.$floor?->name.'):');
        $this->command?->table(['Student ID', 'Name', 'Bed', 'Email', 'Password'], $rows);

        $free = Bed::where('room_id', $room->id)->where('status', '!=', 'occupied')->count();
        $this->command?->info($free > 0
            ? $free.' bed(s) in '.$room->code.' are still free.'
            : $room->code.' is now full.');
    }

    /** The first student number not yet handed out - STU040 after STU039. */
    private function nextStudentNumber(): int
    {
        $highest = Student::where('student_id', 'like', 'STU%')
            ->pluck('student_id')
            ->map(fn (string $id): int => (int) preg_replace('/\D/', '', $id))
            ->max() ?? 0;

        return max(1, $highest + 1);
    }

    /** A login address from the name, stepped aside if it is somehow taken. */
    private function freeEmail(string $name): string
    {
        $slug = Str::slug($name) ?: 'student';
        $email = $slug.'@dormpay.com';

        for ($suffix = 2; User::where('email', $email)->exists(); $suffix++) {
            $email = $slug.$suffix.'@dormpay.com';
        }

        return $email;
    }
}
