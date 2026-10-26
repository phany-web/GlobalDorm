<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Bed;
use App\Models\Bill;
use App\Models\MonthlyDiscount;
use App\Models\Student;
use App\Models\User;
use App\Services\BillingCalculator;
use App\Services\DiscountService;
use App\Services\StudentExport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class StudentController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $query = Student::with(['user', 'bed.room.floor.building.dorm'])
            ->orderBy('created_at', 'desc');

        if ($user && $user->role === 'leader') {
            $floorIds = $user->floors()->pluck('floors.id');
            $query->whereHas('bed.room.floor', function ($q) use ($floorIds) {
                $q->whereIn('floors.id', $floorIds);
            });
        }

        return response()->json($query->get());
    }

    /**
     * The whole register as a spreadsheet: every student, every field.
     *
     * The route lives in the admin-only group, so whoever reaches this may read
     * everything. The button on the Students page calls it, and `?lang=km`
     * gives the office the same file with Khmer headings.
     */
    public function export(Request $request)
    {
        $students = Student::with(['user', 'bed.room.floor.building.dorm'])
            ->orderBy('created_at', 'desc')
            ->get();

        $path = StudentExport::xlsx($students, (string) $request->query('lang', 'en'));

        return response()
            ->download($path, StudentExport::filename(), [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])
            ->deleteFileAfterSend(true);
    }

    /**
     * Students whose user account is still waiting for admin confirmation.
     * Oldest first - the admin works through this queue in order.
     */
    public function pending()
    {
        $students = Student::with(['user', 'bed.room.floor.building.dorm'])
            ->whereHas('user', fn ($query) => $query->where('approval_status', 'pending'))
            ->orderBy('created_at', 'asc')
            ->get();

        return response()->json([
            'data' => $students,
            'count' => $students->count(),
        ]);
    }

    /**
     * Confirm a self-registered student so they can sign in.
     */
    public function approve(Request $request, Student $student)
    {
        $student->user->approve($request->user());

        return response()->json([
            'message' => $student->user->name.' has been approved and can now sign in.',
            'data' => $student->fresh()->load(['user', 'bed.room.floor.building.dorm']),
        ]);
    }

    /**
     * Reject a self-registered student.
     */
    public function reject(Request $request, Student $student)
    {
        $student->user->reject($request->user());

        return response()->json([
            'message' => $student->user->name.' has been rejected.',
            'data' => $student->fresh()->load(['user', 'bed.room.floor.building.dorm']),
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            // `name` is the login name shown in the account list; an admin who
            // only fills in the profile falls back to the student's full name.
            'name' => 'nullable|string|max:255',
            'email' => 'required|email|unique:users',
            'password' => 'required|min:6',
            'phone' => 'nullable|string',
            'student_id' => 'required|string|unique:students',
            'full_name' => 'required|string|max:255',
            'gender' => 'required|in:male,female',
            'university' => 'nullable|string',
            'faculty' => 'nullable|string',
            'major' => 'nullable|string',
            'year_of_study' => 'nullable|string',
            'study_type' => 'nullable|in:study,work,work_study',
            'workplace' => 'nullable|string',
            'position' => 'nullable|string',
            'bed_id' => 'nullable|exists:beds,id',
            'date_of_birth' => 'nullable|date',
            'vehicle_type' => 'nullable|in:none,motorcycle,bicycle',
            'vehicle_plate' => 'nullable|string|max:50',
            'vehicle_model' => 'nullable|string|max:255',
            'emergency_contact_name' => 'nullable|string',
            'emergency_contact_phone' => 'nullable|string',
        ]);

        $user = User::create([
            'name' => $request->filled('name') ? $request->name : $request->full_name,
            'email' => $request->email,
            'password' => $request->password,
            'role' => 'student',
            'phone' => $request->phone,
            // The office created this account, so it can be used straight away.
            // Only self-registered students wait in the approval queue.
            'approval_status' => 'approved',
            'approved_at' => now(),
            'approved_by' => $request->user()?->id,
        ]);

        $student = Student::create([
            'user_id' => $user->id,
            'student_id' => $request->student_id,
            'full_name' => $request->full_name,
            'gender' => $request->gender,
            'date_of_birth' => $request->date_of_birth,
            'university' => $request->university,
            'faculty' => $request->faculty,
            'major' => $request->major,
            'year_of_study' => $request->year_of_study,
            'study_type' => $request->study_type ?? 'study',
            'workplace' => $request->workplace,
            'position' => $request->position,
            'bed_id' => $request->bed_id,
            // A plate only belongs to a motorcycle, and the photos are added
            // later from the profile page.
            'vehicle_type' => $request->vehicle_type ?? 'none',
            'vehicle_plate' => $request->vehicle_type === 'motorcycle' ? $request->vehicle_plate : null,
            'vehicle_model' => $request->vehicle_type && $request->vehicle_type !== 'none' ? $request->vehicle_model : null,
            'emergency_contact_name' => $request->emergency_contact_name,
            'emergency_contact_phone' => $request->emergency_contact_phone,
            'check_in_date' => now(),
            'status' => 'active',
        ]);

        if ($request->bed_id) {
            Bed::where('id', $request->bed_id)->update(['status' => 'occupied']);
        }

        $student->load(['user', 'bed.room.floor.building.dorm']);
        return response()->json($student, 201);
    }

    public function show(Request $request, Student $student)
    {
        $user = $request->user();
        if ($user && $user->role === 'leader') {
            $floorIds = $user->floors()->pluck('floors.id');
            $student->loadMissing('bed.room');
            $floorId = $student->bed?->room?->floor_id;
            if ($floorId && !$floorIds->contains($floorId)) {
                return response()->json(['message' => 'Unauthorized. This resident is not on your assigned floors.'], 403);
            }
        }

        $student->load(['user', 'bed.room.floor.building.dorm', 'bills', 'payments']);
        return response()->json($student);
    }

    public function update(Request $request, Student $student)
    {
        $request->validate([
            'name' => 'sometimes|string|max:255',
            'email' => 'sometimes|email|unique:users,email,' . $student->user_id,
            'password' => 'nullable|string|min:6',
            'phone' => 'nullable|string',
            'student_id' => 'sometimes|string|unique:students,student_id,' . $student->id,
            'full_name' => 'sometimes|string|max:255',
            'gender' => 'sometimes|in:male,female',
            'university' => 'nullable|string',
            'faculty' => 'nullable|string',
            'major' => 'nullable|string',
            'year_of_study' => 'nullable|string',
            'study_type' => 'sometimes|in:study,work,work_study',
            'workplace' => 'nullable|string',
            'position' => 'nullable|string',
            'bed_id' => 'nullable|exists:beds,id',
            'date_of_birth' => 'nullable|date',
            'vehicle_type' => 'nullable|in:none,motorcycle,bicycle',
            'vehicle_plate' => 'nullable|string|max:50',
            'vehicle_model' => 'nullable|string|max:255',
            'emergency_contact_name' => 'nullable|string',
            'emergency_contact_phone' => 'nullable|string',
            'status' => 'sometimes|in:active,inactive,graduated',
        ]);

        // The login account travels with the profile: the office can correct
        // the login name, the email address and the password from here.
        $userFields = $request->only(['name', 'phone']);

        if ($request->filled('email')) {
            $userFields['email'] = $request->email;
        }

        if ($request->filled('password')) {
            $userFields['password'] = $request->password;
        }

        if ($userFields) {
            $student->user->update($userFields);
        }

        $oldBedId = $student->bed_id;
        $student->update($request->except(['name', 'phone', 'email', 'password']));

        if ($request->has('bed_id') && $request->bed_id !== $oldBedId) {
            if ($oldBedId) {
                Bed::where('id', $oldBedId)->update(['status' => 'available']);
            }
            if ($request->bed_id) {
                Bed::where('id', $request->bed_id)->update(['status' => 'occupied']);
            }
        }

        // Keep the vehicle fields consistent with the chosen type.
        if ($request->has('vehicle_type')) {
            $type = $request->input('vehicle_type');

            if ($type !== 'motorcycle') {
                $student->vehicle_plate = null;
            }

            if ($type === 'none') {
                foreach (['vehicle_photo_1', 'vehicle_photo_2'] as $slot) {
                    if ($student->{$slot}) {
                        $path = ltrim(str_replace('/storage/', '', $student->{$slot}), '/');
                        if (! str_starts_with((string) $student->{$slot}, 'http') && Storage::disk('public')->exists($path)) {
                            Storage::disk('public')->delete($path);
                        }
                        $student->{$slot} = null;
                    }
                }
            }

            $student->save();
        }

        $student->load(['user', 'bed.room.floor.building.dorm']);
        return response()->json($student);
    }

    /**
     * The three discounts of one student for one month, together with the bill
     * they change.
     *
     * The office opens this from the student list on the Create Invoice page:
     * they see what the month costs first, then decide what to take off and how
     * long it should last. When the month has already been invoiced the invoice
     * supplies the figures - it knows the real electricity reading - and before
     * that they come from the room rules.
     */
    public function discount(Request $request, Student $student)
    {
        $month = $request->query('month') ?: now()->format('F');
        $year = (int) ($request->query('year') ?: now()->year);

        $student->loadMissing('bed.room.floor');

        $bill = Bill::where('student_id', $student->id)
            ->where('month', $month)
            ->where('year', $year)
            ->first();

        if ($bill) {
            $amounts = [
                'monthly_rent' => (float) $bill->monthly_rent,
                'water' => (float) $bill->water,
                'electricity' => (float) $bill->electricity,
                'internet' => (float) $bill->internet,
                'cleaning_fee' => (float) $bill->cleaning_fee,
                'other_charges' => (float) $bill->other_charges,
            ];
            $lateFees = (float) $bill->late_fees;
            // What the invoice already carries over from earlier months.
            $arrears = (float) $bill->previous_balance;
            $source = 'bill';
        } else {
            // Not invoiced yet: the rent, the water and the extras follow the
            // price list, and the electricity is added when the month is
            // invoiced.
            $share = BillingCalculator::shareFor($student);
            $amounts = $share['amounts'];
            $lateFees = 0.0;
            $arrears = (float) Bill::where('student_id', $student->id)
                ->where('remaining_balance', '>', 0)
                ->sum('remaining_balance');
            $source = 'room_rules';
        }

        $room = $this->roomOf($student);

        // The month's three discounts: the room-wide one, the student's own one
        // for the month, and their comprehensive one.
        $rows = BillingCalculator::monthlyDiscountRows($room['room_id'] ?? null, $student->id, $month, $year);
        $story = BillingCalculator::story($student, $amounts, $month, $year, $arrears, $lateFees, 0.0, $rows);

        return response()->json([
            'student' => $student,
            'room' => $room,
            'rates' => BillingCalculator::rates(),
            'month' => $month,
            'year' => $year,
            'source' => $source,
            'bill' => $bill,
            // The month line by line, plus what still stands on the bill from
            // earlier months.
            'amounts' => $amounts + [
                'late_fees' => $lateFees,
                'previous_balance' => $arrears,
                'discounts' => $story['discount'],
            ],
            'month_base' => $story['month_base'],
            // Everything the invoice is made of, before any discount. The
            // three of them together are what comes off this.
            'base' => round($story['month_base'] + $lateFees + $arrears, 2),
            // The month cost by cost: what each cost came to, what came off it,
            // and what is left of it.
            'lines' => $story['lines'],
            'item_offs' => $story['item_offs'],
            // The month-only discounts, exactly as they are saved.
            'month_discounts' => [
                'room' => $this->discountRow($rows['room'] ?? null),
                'student' => $this->discountRow($rows['student'] ?? null),
            ],
            // The comprehensive discount, saved on the student itself, cost by
            // cost.
            'personal' => [
                'discount_type' => $student->discount_type ?: 'none',
                'discount_value' => (float) $student->discount_value,
                'discount_note' => $student->discount_note,
                'label' => $student->hasDiscount() ? $student->discountLabel() : null,
                'rules' => $student->itemRules(),
            ],
            // What each of the three takes off this invoice.
            'breakdown' => [
                'room' => $story['room_discount'],
                'individual' => $story['student_month_discount'],
                'personal' => $story['personal_discount'],
            ],
            'discount' => $story['discount'],
            'total' => $story['total'],
        ]);
    }

    /** One saved month discount, in the shape the pages read. */
    private function discountRow(?MonthlyDiscount $row): ?array
    {
        if (! $row) {
            return null;
        }

        return [
            'id' => $row->id,
            'discount_type' => $row->discount_type,
            'discount_value' => (float) $row->discount_value,
            'discount_note' => $row->discount_note,
            'month' => $row->month,
            'year' => (int) $row->year,
            'label' => $row->label(),
            // The discount cost by cost, which is how the pages show it.
            'rules' => $row->itemRules(),
        ];
    }

    /**
     * Save one of the two personal discounts of a student, and put it on the
     * invoice that is already open for the month when the office asks for that.
     *
     *   scope = month - the individual discount: this student, this one month
     *                   only, on the rent, the utilities and the other fees of
     *                   that month. The arrears are not touched.
     *   scope = all   - the comprehensive discount: saved on the student, so
     *                   every invoice from now on uses it and it reaches every
     *                   cost, the late fees and the arrears included.
     *
     * The room-wide discount - the whole room, one month - belongs to the room,
     * so it is set there: see RoomController::updateDiscount.
     */
    public function updateDiscount(Request $request, Student $student)
    {
        $data = $request->validate([
            'scope' => 'nullable|in:month,all',
            // The page sends one rule per cost: {"monthly_rent": {"type":
            // "amount", "value": 5}}. A caller that only knows the older shape
            // sends discount_type/discount_value, and those then count for every
            // cost, exactly as they always did.
            'rules' => 'nullable|array',
            'rules.*.type' => 'nullable|in:none,amount,percent',
            'rules.*.value' => 'nullable|numeric|min:0|max:100000',
            'rules.*.note' => 'nullable|string|max:255',
            'discount_type' => 'nullable|in:none,amount,percent',
            'discount_value' => 'nullable|numeric|min:0|max:100000',
            'discount_note' => 'nullable|string|max:255',
            'month' => 'nullable|string',
            'year' => 'nullable|integer',
            'apply_to_bill' => 'nullable|boolean',
        ]);

        // Saving the student's own discount is the default, so an older caller
        // that does not send a scope still means "all costs, every month".
        $scope = $data['scope'] ?? BillingCalculator::SCOPE_ALL;

        $rules = $data['rules'] ?? null;
        $legacy = [
            'type' => $data['discount_type'] ?? 'none',
            'value' => (float) ($data['discount_value'] ?? 0),
            'note' => $data['discount_note'] ?? null,
        ];

        // A percentage is a share of what it applies to, so 100% is as far as it
        // goes. A fixed amount may be larger - it is capped at what it applies
        // to.
        $typed = $rules === null ? [$legacy] : array_values(array_filter((array) $rules, 'is_array'));
        foreach ($typed as $rule) {
            if (($rule['type'] ?? 'none') === 'percent' && (float) ($rule['value'] ?? 0) > 100) {
                return response()->json(['message' => 'A percentage discount cannot be more than 100%'], 422);
            }
        }

        // The rules as they were given, cleaned up: what takes nothing off is
        // dropped, and an empty map means the discount is gone.
        $saved = BillingCalculator::normaliseRules($rules, $legacy);
        $month = (string) ($data['month'] ?? '');
        $year = (int) ($data['year'] ?? 0);
        $row = null;

        if ($scope === BillingCalculator::SCOPE_MONTH) {
            if (! $month || ! $year) {
                return response()->json(['message' => 'Say which month this discount is for'], 422);
            }

            $row = DiscountService::saveStudentMonthDiscount(
                $student,
                $month,
                $year,
                $saved,
                $data['discount_note'] ?? null,
                $request->user()->id
            );

            $message = $row
                ? 'Individual discount ' . $row->label() . ' saved for ' . $student->full_name
                    . ' - ' . $month . ' ' . $year . ' only.'
                : 'Individual discount removed for ' . $student->full_name . ' in ' . $month . ' ' . $year . '.';
        } else {
            // The comprehensive discount lives on the student, so the whole map
            // of rules is kept there: it follows them into every month, and it
            // is the one that reaches the late fees and the arrears as well. The
            // student's own type and value columns keep the first of the rules,
            // for anything that still reads them the old way.
            $first = $saved === [] ? null : reset($saved);

            $student->update([
                'discount_type' => $first['type'] ?? 'none',
                'discount_value' => $first ? round((float) $first['value'], 2) : 0.0,
                'discount_note' => $data['discount_note'] ?? null,
                'discount_rules' => $saved ?: null,
            ]);

            $student = $student->fresh();

            $message = $student->hasDiscount()
                ? 'Comprehensive discount ' . $student->discountLabel()
                    . ' saved - every invoice for ' . $student->full_name . ' uses it, the arrears included.'
                : 'Comprehensive discount removed for ' . $student->full_name . '.';
        }

        // Putting it on an invoice that is already open is a step of its own,
        // and an invoice the student has already settled is never touched.
        $bill = null;
        if ($request->boolean('apply_to_bill') && $month && $year) {
            $bill = DiscountService::refreshStudentInvoice($student, $month, $year);
        }

        return response()->json([
            'message' => $message,
            'scope' => $scope,
            'discount' => $this->discountRow($row),
            'student' => $student->load(['user', 'bed.room.floor.building.dorm']),
            'bill' => $bill,
        ]);
    }

    /** Where the student lives, and who shares the room with them. */
    private function roomOf(Student $student): ?array
    {
        $room = $student->bed?->room;

        if (! $room) {
            return null;
        }

        $occupants = BillingCalculator::occupants($room);

        // The student's own place in the room, in the order the invoices are
        // made in: the pages need it to hand them their share of a fixed
        // room-wide discount the way BillingCalculator does.
        $position = $occupants->search(fn (Student $mate) => $mate->id === $student->id);

        return [
            'room_id' => $room->id,
            'room_number' => $room->room_number,
            'floor' => $room->floor?->name,
            'capacity' => (int) $room->capacity,
            'private' => (int) $room->capacity <= 1,
            'room_rate' => (float) $room->monthly_rent,
            'bed_number' => $student->bed?->bed_number,
            'occupants_count' => $occupants->count(),
            'occupant_index' => $position === false ? 0 : (int) $position,
            'occupants' => $occupants->map(fn (Student $mate) => [
                'student_id' => $mate->id,
                'name' => $mate->full_name,
                'bed_number' => $mate->bed?->bed_number,
                'discounted' => $mate->hasDiscount(),
                'discount_label' => $mate->hasDiscount() ? $mate->discountLabel() : null,
                'discount_rules' => $mate->itemRules(),
            ])->all(),
        ];
    }

    public function destroy(Student $student)
    {
        if ($student->bed_id) {
            Bed::where('id', $student->bed_id)->update(['status' => 'available']);
        }
        $student->user->delete();
        $student->delete();
        return response()->json(['message' => 'Student deleted']);
    }
}