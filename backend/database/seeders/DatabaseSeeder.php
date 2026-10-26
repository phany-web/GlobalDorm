<?php

namespace Database\Seeders;

use App\Models\Announcement;
use App\Models\Bed;
use App\Models\Bill;
use App\Models\Building;
use App\Models\Dorm;
use App\Models\Document;
use App\Models\Floor;
use App\Models\MaintenanceRequest;
use App\Models\Notification;
use App\Models\Payment;
use App\Models\Room;
use App\Models\Setting;
use App\Models\Student;
use App\Models\User;
use App\Services\BillingCalculator;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // ===== SETTINGS =====
        // firstOrCreate, not create: 2026_09_18_160000_apply_room_pricing_rules
        // already inserts the three billing rates and settings.key is unique, so a
        // plain create() collides with them on a fresh database - which is exactly
        // what "migrate:fresh --seed" (SEED_DEMO=true) builds. The migration's
        // price wins; the seeder only fills in what is missing.
        $settingsData = [
            ['key' => 'dorm_name', 'value' => 'DormPay Student Housing', 'group' => 'general'],
            ['key' => 'currency', 'value' => 'USD', 'group' => 'billing'],
            ['key' => 'khr_exchange_rate', 'value' => '4100', 'group' => 'billing'],
            ['key' => 'electricity_rate', 'value' => '0.25', 'group' => 'billing'],
            ['key' => 'room_rate_solo', 'value' => '60', 'group' => 'billing'],
            ['key' => 'room_rate_shared', 'value' => '10', 'group' => 'billing'],
            ['key' => 'water_rate', 'value' => '2.5', 'group' => 'billing'],
            ['key' => 'internet_fee', 'value' => '10', 'group' => 'billing'],
            ['key' => 'cleaning_fee', 'value' => '5', 'group' => 'billing'],
            ['key' => 'late_fee_per_day', 'value' => '1', 'group' => 'billing'],
        ];

        foreach ($settingsData as $setting) {
            Setting::firstOrCreate(['key' => $setting['key']], $setting);
        }

        // ===== SUPER ADMIN (DEVELOPER) =====
        $superAdmin = User::firstOrCreate(
            ['email' => 'superadmin@dormpay.com'],
            [
                'name' => 'Developer Super Admin',
                'password' => 'password',
                'role' => 'super_admin',
                'phone' => '+855 99 999 999',
            ]
        );

        // ===== ADMIN =====
        $admin = User::firstOrCreate(
            ['email' => 'admin@dormpay.com'],
            [
                'name' => 'DormPay Admin',
                'password' => 'password',
                'role' => 'admin',
                'phone' => '+855 12 345 678',
            ]
        );

        // ===== DORM =====
        $dormA = Dorm::create([
            'name' => 'Dorm A',
            'code' => 'DORM-A',
            'address' => '123 Russian Federation Blvd, Phnom Penh, Cambodia',
            'phone' => '+855 23 888 999',
            'email' => 'dorma@dormpay.com',
            'description' => 'Main student dormitory complex',
        ]);

        // ===== BUILDINGS =====
        $building1 = Building::create([
            'dorm_id' => $dormA->id,
            'name' => 'Building 1',
            'code' => 'B1',
            'total_floors' => 4,
            'description' => 'Boys and girls dormitory',
        ]);

        // ===== FLOORS =====
        $floors = [];
        $floorData = [
            ['name' => 'Boys Floor 1', 'code' => 'B1-F1', 'gender' => 'male', 'floor_number' => 1],
            ['name' => 'Boys Floor 2', 'code' => 'B1-F2', 'gender' => 'male', 'floor_number' => 2],
            ['name' => 'Girls Floor 1', 'code' => 'B1-F3', 'gender' => 'female', 'floor_number' => 3],
            ['name' => 'Girls Floor 2', 'code' => 'B1-F4', 'gender' => 'female', 'floor_number' => 4],
        ];

        foreach ($floorData as $fd) {
            $floors[] = Floor::create(array_merge($fd, ['building_id' => $building1->id]));
        }

        // ===== ROOMS & BEDS =====
        $rooms = [];
        foreach ($floors as $floor) {
            $roomPrefix = $floor->floor_number;
            for ($r = 1; $r <= 5; $r++) {
                $roomNum = $roomPrefix * 100 + $r;
                $room = Room::create([
                    'floor_id' => $floor->id,
                    'room_number' => (string)$roomNum,
                    'code' => $floor->code . '-R' . $roomNum,
                    'capacity' => 6,
                    'monthly_rent' => 60,
                ]);
                $rooms[] = $room;

                // 6 beds per room
                for ($b = 1; $b <= 6; $b++) {
                    Bed::create([
                        'room_id' => $room->id,
                        'bed_number' => sprintf('%02d', $b),
                        'code' => $room->code . '-B' . sprintf('%02d', $b),
                        'status' => 'available',
                    ]);
                }
            }
        }

        // ===== LEADERS =====
        $leader1 = User::create([
            'name' => 'Mr. Sok Chan',
            'email' => 'leader1@dormpay.com',
            'password' => 'password',
            'role' => 'leader',
            'phone' => '+855 97 111 222',
        ]);
        $leader1->floors()->attach([$floors[0]->id, $floors[1]->id]); // Boys floors

        $leader2 = User::create([
            'name' => 'Ms. Kim Srey',
            'email' => 'leader2@dormpay.com',
            'password' => 'password',
            'role' => 'leader',
            'phone' => '+855 97 333 444',
        ]);
        $leader2->floors()->attach([$floors[2]->id, $floors[3]->id]); // Girls floors

        // ===== STUDENTS =====
        $studentData = [
            ['name' => 'Dara', 'email' => 'dara@dormpay.com', 'student_id' => 'STU001', 'gender' => 'male', 'university' => 'RUPP', 'faculty' => 'IT', 'major' => 'Computer Science', 'year' => 'Year 2', 'study_type' => 'study', 'floor' => 1, 'room' => 1, 'bed' => 1],
            ['name' => 'Sokha', 'email' => 'sokha@dormpay.com', 'student_id' => 'STU002', 'gender' => 'male', 'university' => 'RUPP', 'faculty' => 'Engineering', 'major' => 'Civil Engineering', 'year' => 'Year 3', 'study_type' => 'work_study', 'workplace' => 'ABC Construction', 'position' => 'Intern', 'floor' => 1, 'room' => 1, 'bed' => 2],
            ['name' => 'Vathana', 'email' => 'vathana@dormpay.com', 'student_id' => 'STU003', 'gender' => 'male', 'university' => 'Norton University', 'faculty' => 'Business', 'major' => 'Accounting', 'year' => 'Year 1', 'study_type' => 'study', 'floor' => 1, 'room' => 2, 'bed' => 1],
            ['name' => 'Rithy', 'email' => 'rithy@dormpay.com', 'student_id' => 'STU004', 'gender' => 'male', 'university' => 'CamEd', 'faculty' => 'Finance', 'major' => 'Banking', 'year' => 'Year 4', 'study_type' => 'work', 'workplace' => 'ACLEDA Bank', 'position' => 'Teller', 'floor' => 1, 'room' => 2, 'bed' => 2],
            ['name' => 'Bora', 'email' => 'bora@dormpay.com', 'student_id' => 'STU005', 'gender' => 'male', 'university' => 'ITC', 'faculty' => 'Engineering', 'major' => 'Computer Engineering', 'year' => 'Year 2', 'study_type' => 'study', 'floor' => 2, 'room' => 1, 'bed' => 1],
            ['name' => 'Chenda', 'email' => 'chendra@dormpay.com', 'student_id' => 'STU006', 'gender' => 'male', 'university' => 'RUPP', 'faculty' => 'Science', 'major' => 'Mathematics', 'year' => 'Year 3', 'study_type' => 'work_study', 'workplace' => 'KFC', 'position' => 'Cashier', 'floor' => 2, 'room' => 1, 'bed' => 2],
            ['name' => 'Kosal', 'email' => 'kosal@dormpay.com', 'student_id' => 'STU007', 'gender' => 'male', 'university' => 'Norton', 'faculty' => 'Management', 'major' => 'Marketing', 'year' => 'Year 1', 'study_type' => 'study', 'floor' => 2, 'room' => 2, 'bed' => 1],
            ['name' => 'Sokunthea', 'email' => 'sokunthea@dormpay.com', 'student_id' => 'STU008', 'gender' => 'female', 'university' => 'RUPP', 'faculty' => 'Arts', 'major' => 'English Literature', 'year' => 'Year 2', 'study_type' => 'study', 'floor' => 3, 'room' => 1, 'bed' => 1],
            ['name' => 'Chantrea', 'email' => 'chantrea@dormpay.com', 'student_id' => 'STU009', 'gender' => 'female', 'university' => 'PUC', 'faculty' => 'Law', 'major' => 'Business Law', 'year' => 'Year 3', 'study_type' => 'work_study', 'workplace' => 'Law Office', 'position' => 'Assistant', 'floor' => 3, 'room' => 1, 'bed' => 2],
            ['name' => 'Kunthea', 'email' => 'kunthea@dormpay.com', 'student_id' => 'STU010', 'gender' => 'female', 'university' => 'RUPP', 'faculty' => 'IT', 'major' => 'Information Systems', 'year' => 'Year 4', 'study_type' => 'work', 'workplace' => 'Smart Axiata', 'position' => 'Support', 'floor' => 3, 'room' => 2, 'bed' => 1],
            ['name' => 'Sreymom', 'email' => 'sreymom@dormpay.com', 'student_id' => 'STU011', 'gender' => 'female', 'university' => 'Norton', 'faculty' => 'Economics', 'major' => 'Economics', 'year' => 'Year 1', 'study_type' => 'study', 'floor' => 3, 'room' => 2, 'bed' => 2],
            ['name' => 'Davy', 'email' => 'davy@dormpay.com', 'student_id' => 'STU012', 'gender' => 'female', 'university' => 'RUPP', 'faculty' => 'Social Science', 'major' => 'Sociology', 'year' => 'Year 2', 'study_type' => 'study', 'floor' => 4, 'room' => 1, 'bed' => 1],
            ['name' => 'Sreyneang', 'email' => 'sreyneang@dormpay.com', 'student_id' => 'STU013', 'gender' => 'female', 'university' => 'ITC', 'faculty' => 'Engineering', 'major' => 'Chemical Engineering', 'year' => 'Year 3', 'study_type' => 'work_study', 'workplace' => 'Coca-Cola', 'position' => 'Quality Control', 'floor' => 4, 'room' => 1, 'bed' => 2],
            ['name' => 'Makara', 'email' => 'makara@dormpay.com', 'student_id' => 'STU014', 'gender' => 'female', 'university' => 'PUC', 'faculty' => 'Business', 'major' => 'Entrepreneurship', 'year' => 'Year 4', 'study_type' => 'work', 'workplace' => 'NagaWorld', 'position' => 'Hostess', 'floor' => 4, 'room' => 2, 'bed' => 1],
        ];

        $students = [];
        foreach ($studentData as $i => $sd) {
            $user = User::create([
                'name' => $sd['name'],
                'email' => $sd['email'],
                'password' => 'password',
                'role' => 'student',
                'phone' => '+855 12 ' . str_pad((string)(100000 + $i * 111), 6, '0', STR_PAD_LEFT),
            ]);

            // Find bed
            $floorIdx = $sd['floor'] - 1;
            $floor = $floors[$floorIdx];
            $room = $floor->rooms->firstWhere('room_number', (string)($sd['floor'] * 100 + $sd['room']));
            if (!$room) {
                $room = $floor->rooms->first();
            }
            $bed = $room->beds->where('bed_number', sprintf('%02d', $sd['bed']))->first();

            $student = Student::create([
                'user_id' => $user->id,
                'bed_id' => $bed->id,
                'student_id' => $sd['student_id'],
                'full_name' => $sd['name'],
                'gender' => $sd['gender'],
                'university' => $sd['university'],
                'faculty' => $sd['faculty'],
                'major' => $sd['major'],
                'year_of_study' => $sd['year'],
                'study_type' => $sd['study_type'],
                'workplace' => $sd['workplace'] ?? null,
                'position' => $sd['position'] ?? null,
                'emergency_contact_name' => 'Parent of ' . $sd['name'],
                'emergency_contact_phone' => '+855 99 111 222',
                'check_in_date' => now()->subMonths(6),
                'status' => 'active',
            ]);

            $bed->update(['status' => 'occupied']);
            $students[] = $student;

            // Welcome notification
            Notification::create([
                'user_id' => $user->id,
                'title' => 'Welcome to DormPay!',
                'message' => 'Welcome to Dorm A! Your room is ' . $room->code . ' Bed ' . $bed->bed_number,
                'type' => 'general',
            ]);
        }

        // ===== BILLS & PAYMENTS =====
        $months = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September'];
        $currentYear = now()->year;

        foreach ($students as $i => $student) {
            // Generate bills for last 6 months
            for ($m = 5; $m >= 0; $m--) {
                $monthIdx = now()->subMonths($m);
                $monthName = $monthIdx->format('F');
                $billYear = $monthIdx->year;
                $monthYearKey = $monthName . '-' . $billYear;

                // Skip if bill already exists
                if (Bill::where('student_id', $student->id)->where('month', $monthName)->where('year', $billYear)->exists()) {
                    continue;
                }

                // Follow the price list: the seeded rooms are shared by two
                // students, so each pays the shared room rate, per-person water
                // and half of the room's electricity.
                $electricity = rand(5, 20);
                $share = BillingCalculator::shareFor($student, ['electricity' => $electricity]);
                $total = $share['subtotal'];

                $status = 'paid';
                $amountPaid = $total;
                $remaining = 0;

                // Some students have unpaid bills
                if (($i % 4 == 0) && $m == 0) {
                    $status = 'unpaid';
                    $amountPaid = 0;
                    $remaining = $total;
                } elseif (($i % 5 == 0) && $m == 0) {
                    $status = 'partial';
                    $amountPaid = 50;
                    $remaining = $total - 50;
                }

                $bill = Bill::create([
                    'student_id' => $student->id,
                    'bill_number' => 'BILL-' . strtoupper(substr($monthName, 0, 3)) . $billYear . '-' . str_pad((string)$student->id, 4, '0', STR_PAD_LEFT),
                    'month' => $monthName,
                    'year' => $billYear,
                    'monthly_rent' => $share['monthly_rent'],
                    'electricity' => $share['electricity'],
                    'water' => $share['water'],
                    'internet' => $share['internet'],
                    'cleaning_fee' => $share['cleaning_fee'],
                    'other_charges' => 0,
                    'discounts' => 0,
                    'late_fees' => 0,
                    'previous_balance' => 0,
                    'amount_paid' => $amountPaid,
                    'total_due' => $total,
                    'remaining_balance' => $remaining,
                    'status' => $status,
                    'due_date' => $monthIdx->copy()->startOfMonth()->addDays(10),
                ]);

                // Create payment for paid bills
                if ($amountPaid > 0) {
                    Payment::create([
                        'bill_id' => $bill->id,
                        'student_id' => $student->id,
                        'payment_number' => 'PAY-' . strtoupper(uniqid()),
                        'amount' => $amountPaid,
                        'currency' => 'USD',
                        'exchange_rate' => 1,
                        'payment_method' => ['cash', 'aba', 'wing'][$i % 3],
                        'status' => 'completed',
                        'paid_at' => $monthIdx->copy()->startOfMonth()->addDays(rand(1, 10)),
                        'reference_number' => 'REF-' . strtoupper(uniqid()),
                    ]);
                }
            }
        }

        // ===== MAINTENANCE REQUESTS =====
        $maintenanceItems = [
            ['title' => 'Air conditioner not working', 'description' => 'AC unit in room is not cooling at all', 'priority' => 'high', 'status' => 'submitted', 'student_idx' => 0],
            ['title' => 'Leaking faucet', 'description' => 'Water is dripping from bathroom faucet', 'priority' => 'normal', 'status' => 'in_progress', 'student_idx' => 1],
            ['title' => 'Broken window lock', 'description' => 'Window lock is broken and cannot close properly', 'priority' => 'urgent', 'status' => 'submitted', 'student_idx' => 2],
            ['title' => 'Light bulb needs replacement', 'description' => 'Ceiling light is flickering', 'priority' => 'low', 'status' => 'fixed', 'student_idx' => 3],
            ['title' => 'Wifi router issue', 'description' => 'Internet keeps disconnecting', 'priority' => 'normal', 'status' => 'in_progress', 'student_idx' => 4],
            ['title' => 'Toilet flush problem', 'description' => 'Toilet is not flushing properly', 'priority' => 'high', 'status' => 'submitted', 'student_idx' => 5],
        ];

        foreach ($maintenanceItems as $item) {
            $student = $students[$item['student_idx']];
            $room = $student->bed->room;
            $created_at = now()->subDays(rand(1, 10));

            MaintenanceRequest::create([
                'student_id' => $student->id,
                'room_id' => $room->id,
                'bed_id' => $student->bed_id,
                'title' => $item['title'],
                'description' => $item['description'],
                'priority' => $item['priority'],
                'status' => $item['status'],
                'assigned_to' => $item['status'] === 'in_progress' ? $leader1->id : null,
                'resolution_notes' => $item['status'] === 'fixed' ? 'Replaced the bulb and checked all wiring' : null,
                'resolved_at' => $item['status'] === 'fixed' ? now()->subDays(2) : null,
                'created_at' => $created_at,
                'updated_at' => $created_at,
            ]);
        }

        // ===== ANNOUNCEMENTS =====
        $announcements = [
            ['title' => 'Welcome to the New Semester!', 'content' => 'We are excited to welcome all students for the new semester. Please ensure all bills are paid by the 10th of each month.', 'audience' => 'all', 'days_ago' => 5],
            ['title' => 'Dorm Maintenance Day', 'content' => 'There will be scheduled maintenance on the water system this Saturday from 10am-2pm. Please store water in advance.', 'audience' => 'all', 'days_ago' => 3],
            ['title' => 'Boys Floor 2 - Room Inspection', 'content' => 'Room inspection will be conducted on Friday. Please ensure your rooms are clean and organized.', 'audience' => 'specific_floor', 'floor_idx' => 1, 'days_ago' => 2],
            ['title' => 'Fire Safety Training', 'content' => 'Mandatory fire safety training for all new students. Please meet at the lobby at 5pm on Monday.', 'audience' => 'students', 'days_ago' => 1],
        ];

        foreach ($announcements as $ann) {
            $announcement = Announcement::create([
                'title' => $ann['title'],
                'content' => $ann['content'],
                'audience' => $ann['audience'],
                'floor_id' => $ann['audience'] === 'specific_floor' ? $floors[$ann['floor_idx']]->id : null,
                'created_by' => $admin->id,
                'is_published' => true,
                'published_at' => now()->subDays($ann['days_ago']),
                'created_at' => now()->subDays($ann['days_ago']),
                'updated_at' => now()->subDays($ann['days_ago']),
            ]);

            // Notify all students
            foreach ($students as $student) {
                Notification::create([
                    'user_id' => $student->user_id,
                    'title' => $announcement->title,
                    'message' => $announcement->content,
                    'type' => 'announcement',
                    'created_at' => $announcement->created_at,
                    'updated_at' => $announcement->created_at,
                ]);
            }
        }

        // ===== DOCUMENTS (placeholders) =====
        $docs = [
            ['title' => 'Dorm Agreement 2026', 'category' => 'agreement', 'description' => 'Standard dorm agreement for all students'],
            ['title' => 'Dorm Rules & Regulations', 'category' => 'rules', 'description' => 'Official rules for Dorm A residents'],
            ['title' => 'Payment Guidelines', 'category' => 'important', 'description' => 'How to make payments via different methods'],
        ];

        foreach ($docs as $doc) {
            Document::create([
                'title' => $doc['title'],
                'file_path' => 'documents/placeholder.txt',
                'file_type' => 'txt',
                'category' => $doc['category'],
                'student_id' => null,
                'uploaded_by' => $admin->id,
                'description' => $doc['description'],
            ]);
        }

        // ===== RENT DUE NOTIFICATIONS =====
        foreach ($students as $i => $student) {
            if ($i % 4 == 0) {
                Notification::create([
                    'user_id' => $student->user_id,
                    'title' => 'Rent Due Reminder',
                    'message' => 'Your rent for this month is due. Current balance: $' . number_format($student->bills()->whereIn('status', ['unpaid', 'partial', 'overdue'])->sum('remaining_balance'), 2),
                    'type' => 'rent_due',
                ]);
            }
        }

        $this->command->info('Database seeded successfully!');
        $this->command->info('Admin login: admin@dormpay.com / password');
        $this->command->info('Leader login: leader1@dormpay.com / password');
        $this->command->info('Student login: dara@dormpay.com / password');
    }
}