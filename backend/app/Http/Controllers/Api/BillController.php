<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Bill;
use App\Models\MonthlyDiscount;
use App\Models\Room;
use App\Models\Student;
use App\Services\BillingCalculator;
use Illuminate\Http\Request;

class BillController extends Controller
{
    public function index(Request $request)
    {
        $query = Bill::with(['student.user', 'student.bed.room', 'user']);

        // Students only see their own bills
        if ($request->user()->role === 'student') {
            $studentId = $request->user()->student?->id;
            $userId = $request->user()->id;
            $query->where(function ($q) use ($studentId, $userId) {
                if ($studentId) {
                    $q->where('student_id', $studentId);
                }
                $q->orWhere('user_id', $userId);
            });
        }

        // Leaders see bills for students on their assigned floors or their own bills
        if ($request->user()->role === 'leader') {
            $floorIds = $request->user()->floors()->pluck('floors.id');
            $userId = $request->user()->id;
            $query->where(function ($q) use ($floorIds, $userId) {
                $q->whereHas('student.bed.room', fn ($sub) => $sub->whereIn('floor_id', $floorIds))
                  ->orWhere('user_id', $userId);
            });
        }

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        if ($request->has('month')) {
            $query->where('month', $request->month);
        }

        if ($request->has('year')) {
            $query->where('year', $request->year);
        }

        $bills = $query->orderBy('created_at', 'desc')->get();
        return response()->json($bills);
    }

    /**
     * Occupancy per room plus the saved price list, so the office can see what
     * every student will be charged before the monthly bills are generated.
     *
     * The three discounts travel with it, for the month being looked at: the
     * room-wide one, each student's individual one, and their comprehensive
     * one - so the Create Invoice page can show what every bill will come to
     * before it is made.
     */
    public function roomSummary(Request $request)
    {
        $month = $request->query('month');
        $year = (int) $request->query('year');

        // The month-only discounts of the month being looked at, read once:
        // one row per room, one row per student. A month nobody was discounted
        // in simply has no rows at all.
        $hasMonth = $month && $year;
        $roomRows = $hasMonth
            ? MonthlyDiscount::forMonth($month, $year)->where('target', MonthlyDiscount::TARGET_ROOM)->get()->keyBy('room_id')
            : collect();
        $studentRows = $hasMonth
            ? MonthlyDiscount::forMonth($month, $year)->where('target', MonthlyDiscount::TARGET_STUDENT)->get()->keyBy('student_id')
            : collect();

        $castType = \Illuminate\Support\Facades\DB::connection()->getDriverName() === 'mysql' ? 'UNSIGNED' : 'INTEGER';

        $roomsCollection = Room::with(['floor', 'beds.student.user'])
            ->orderBy('floor_id')
            ->orderByRaw("CAST(room_number AS {$castType})")
            ->get();

        $allStudentIds = $roomsCollection->flatMap(fn ($r) => BillingCalculator::occupants($r)->pluck('id'))->unique();

        $outstandingMap = $allStudentIds->isNotEmpty()
            ? Bill::whereIn('student_id', $allStudentIds)
                ->where('remaining_balance', '>', 0)
                ->groupBy('student_id')
                ->selectRaw('student_id, SUM(remaining_balance) as total')
                ->pluck('total', 'student_id')
            : collect();

        $existingBillsMap = ($hasMonth && $allStudentIds->isNotEmpty())
            ? Bill::whereIn('student_id', $allStudentIds)
                ->where('month', $month)
                ->where('year', $year)
                ->pluck('id', 'student_id')
            : collect();

        $rooms = $roomsCollection
            ->map(function (Room $room) use ($month, $year, $roomRows, $studentRows, $outstandingMap, $existingBillsMap) {
                $roomRow = $roomRows[$room->id] ?? null;
                $occupants = BillingCalculator::occupants($room);

                return [
                    'room_id' => $room->id,
                    'room_number' => $room->room_number,
                    'floor' => $room->floor?->name,
                    'capacity' => (int) $room->capacity,
                    'standard_rent' => (float) $room->monthly_rent,
                    'occupants_count' => $occupants->count(),
                    'month_discount_type' => $roomRow?->discount_type ?? 'none',
                    'month_discount_value' => (float) ($roomRow?->discount_value ?? 0),
                    'month_discount_note' => $roomRow?->discount_note,
                    'month_discount_label' => $roomRow?->label(),
                    'month_discount_rules' => $roomRow?->itemRules() ?? [],
                    'month_discount_shares' => BillingCalculator::roomItemShares($roomRow, $occupants->count()),
                    'occupants' => $occupants->map(function (Student $student) use ($studentRows, $outstandingMap, $existingBillsMap) {
                        $monthRow = $studentRows[$student->id] ?? null;

                        return [
                            'student_id' => $student->id,
                            'name' => $student->full_name,
                            'bed_number' => $student->bed?->bed_number,
                            'month_discount_type' => $monthRow?->discount_type ?? 'none',
                            'month_discount_value' => (float) ($monthRow?->discount_value ?? 0),
                            'month_discount_note' => $monthRow?->discount_note,
                            'month_discount_label' => $monthRow?->label(),
                            'month_discount_rules' => $monthRow?->itemRules() ?? [],
                            'discount_type' => $student->discount_type ?: 'none',
                            'discount_value' => (float) $student->discount_value,
                            'discount_note' => $student->discount_note,
                            'discount_label' => $student->hasDiscount()
                                ? $student->discountLabel()
                                : null,
                            'discount_rules' => $student->itemRules(),
                            'outstanding' => (float) ($outstandingMap[$student->id] ?? 0),
                            'existing_bill' => $existingBillsMap[$student->id] ?? null,
                        ];
                    })->all(),
                ];
            })
            ->filter(fn (array $room) => $room['occupants_count'] > 0)
            ->values();

        return response()->json([
            'rates' => BillingCalculator::rates(),
            'month' => $month,
            'year' => $year,
            'rooms' => $rooms,
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'student_id' => 'required|exists:students,id',
            'month' => 'required|string',
            'year' => 'required|integer',
            'monthly_rent' => 'nullable|numeric|min:0',
            'electricity' => 'nullable|numeric|min:0',
            'water' => 'nullable|numeric|min:0',
            'internet' => 'nullable|numeric|min:0',
            'cleaning_fee' => 'nullable|numeric|min:0',
            'other_charges' => 'nullable|numeric|min:0',
            'discounts' => 'nullable|numeric|min:0',
            'late_fees' => 'nullable|numeric|min:0',
            'due_date' => 'required|date',
            'notes' => 'nullable|string',
            // Electricity is read for the whole room and split between its
            // occupants: either the units used or the amount on the bill.
            'room_electricity_total' => 'nullable|numeric|min:0',
            'units' => 'nullable|numeric|min:0',
            // Set by the Create Invoice page: the room rules decide the rent
            // share, the water fee and the electricity split.
            'follow_room_rules' => 'nullable|boolean',
        ]);

        $student = Student::find($request->student_id);

        // The price list: the rent share, the water fee and the electricity
        // split all depend on how many students share the student's room.
        // Internet, cleaning and other charges only count when they are typed,
        // and what is typed is the room's bill, divided between its occupants.
        $share = BillingCalculator::shareFor($student, [
            'electricity' => $request->input('room_electricity_total'),
            'units' => $request->input('units'),
            'internet' => $request->input('internet'),
            'cleaning' => $request->input('cleaning_fee'),
            'other' => $request->input('other_charges'),
        ]);

        // Everything the student still owes from earlier months is carried over
        // (bills for the month being invoiced are not counted twice).
        $previousBalance = (float) Bill::where('student_id', $student->id)
            ->where('remaining_balance', '>', 0)
            ->where(function ($query) use ($request) {
                $query->where('month', '!=', $request->month)->orWhere('year', '!=', $request->year);
            })
            ->sum('remaining_balance');

        // An amount typed in the form wins; a blank field follows the price list.
        // With "follow the room rules" on (what the Create Invoice page sends),
        // the price list wins outright: rent = the whole room rate for a single
        // occupant or the shared rate per person from two up, water per person,
        // and the room's electricity, internet, cleaning and other charges -
        // each typed as one figure for the room - divided between its occupants.
        $followRules = $request->boolean('follow_room_rules');

        $monthlyRent = ($followRules || ! $request->filled('monthly_rent'))
            ? (float) $share['monthly_rent']
            : (float) $request->monthly_rent;
        $electricity = ($followRules || ! $request->filled('electricity'))
            ? (float) $share['electricity']
            : (float) $request->electricity;
        $water = ($followRules || ! $request->filled('water'))
            ? (float) $share['water']
            : (float) $request->water;
        $internet = ($followRules || ! $request->filled('internet'))
            ? (float) $share['internet']
            : (float) $request->internet;
        $cleaningFee = ($followRules || ! $request->filled('cleaning_fee'))
            ? (float) $share['cleaning_fee']
            : (float) $request->cleaning_fee;
        // Other charges follow the room rules the same way; typed without them,
        // the figure is the office's own and stands as it was given.
        $otherCharges = ($followRules || ! $request->filled('other_charges'))
            ? (float) $share['other_charges']
            : (float) $request->other_charges;
        $lateFees = (float) ($request->late_fees ?? 0);
        // A discount typed straight into an invoice is a one-off for that bill
        // only. The three discounts the office sets on the student and on the
        // room are worked out from what is saved, so nothing has to be typed
        // for them.
        $oneOff = (float) ($request->discounts ?? 0);

        // The room-wide discount for the month, the student's individual one
        // for it, and their comprehensive one - which is the only one that
        // reaches the arrears.
        $story = BillingCalculator::story(
            $student,
            [
                'monthly_rent' => $monthlyRent,
                'water' => $water,
                'electricity' => $electricity,
                'internet' => $internet,
                'cleaning_fee' => $cleaningFee,
                'other_charges' => $otherCharges,
            ],
            (string) $request->month,
            (int) $request->year,
            $previousBalance,
            $lateFees,
            $oneOff
        );

        $bill = Bill::create([
            'student_id' => $student->id,
            'bill_number' => 'BILL-' . strtoupper(uniqid()),
            'month' => $request->month,
            'year' => $request->year,
            'monthly_rent' => $monthlyRent,
            'electricity' => $electricity,
            'water' => $water,
            'internet' => $internet,
            'cleaning_fee' => $cleaningFee,
            'other_charges' => $otherCharges,
            'discounts' => $story['discount'],
            'month_discounts' => $story['month_discount'],
            'personal_discount' => $story['personal_discount'],
            // The discount cost by cost, as it stood when the invoice was
            // written, so the page can print each cost with its own discount.
            'discount_lines' => $story['lines'],
            'late_fees' => $lateFees,
            'previous_balance' => $previousBalance,
            'amount_paid' => 0,
            'total_due' => $story['total'],
            'remaining_balance' => $story['total'],
            'status' => $story['total'] > 0 ? 'unpaid' : 'paid',
            'due_date' => $request->due_date,
            'notes' => $request->notes ?? ($share['occupants']
                ? BillingCalculator::noteFor(
                    $share,
                    (float) $share['electricity'] * $share['occupants'],
                    BillingCalculator::discountSentences($story)
                )
                : null),
        ]);

        $bill->load(['student.user', 'student.bed.room.floor.building.dorm']);
        return response()->json($bill, 201);
    }

    /**
     * Create the month's bills for every occupied bed in one go, following the
     * price list: the whole room rate when a student lives alone, the shared
     * per-person rate from two occupants up, per-person water, and the bills of
     * the room as a whole - the electricity, the internet, the cleaning and the
     * other charges the office typed - divided between its occupants.
     *
     * Every discount the office set for that month comes off as it is written:
     * the room-wide one, each student's individual one, and the student's
     * comprehensive one (which is the only one that reaches the arrears that
     * are carried over).
     */
    public function generate(Request $request)
    {
        $data = $request->validate([
            'month' => 'required|string',
            'year' => 'required|integer',
            'due_date' => 'required|date',
            'overwrite' => 'boolean',
            'rooms' => 'required|array|min:1',
            'rooms.*.room_id' => 'required|exists:rooms,id',
            'rooms.*.units' => 'nullable|numeric|min:0',
            'rooms.*.electricity' => 'nullable|numeric|min:0',
            'rooms.*.internet' => 'nullable|numeric|min:0',
            'rooms.*.cleaning' => 'nullable|numeric|min:0',
            'rooms.*.other' => 'nullable|numeric|min:0',
        ]);

        $overwrite = (bool) ($data['overwrite'] ?? false);
        $created = [];
        $updated = [];
        $skipped = [];
        $total = 0.0;

        foreach ($data['rooms'] as $row) {
            $room = Room::find($row['room_id']);
            if (! $room) {
                continue;
            }

            $utilities = [
                'units' => $row['units'] ?? null,
                'electricity' => $row['electricity'] ?? null,
                'internet' => $row['internet'] ?? null,
                'cleaning' => $row['cleaning'] ?? null,
                'other' => $row['other'] ?? null,
            ];
            $electricityTotal = BillingCalculator::electricityAmount($utilities);

            foreach (BillingCalculator::roomBills($room, $utilities) as $share) {
                $student = $share['student'];

                $existing = Bill::where('student_id', $student->id)
                    ->where('month', $data['month'])
                    ->where('year', $data['year'])
                    ->first();

                if ($existing && ! $overwrite) {
                    $skipped[] = [
                        'student_id' => $student->id,
                        'name' => $student->full_name,
                        'bill_number' => $existing->bill_number,
                    ];
                    continue;
                }

                // Anything still unpaid from an earlier month is carried over.
                $previousBalance = (float) Bill::where('student_id', $student->id)
                    ->where('remaining_balance', '>', 0)
                    ->when($existing, fn ($query) => $query->where('id', '!=', $existing->id))
                    ->orderBy('created_at', 'desc')
                    ->value('remaining_balance');

                // The room-wide discount for the month, the student's individual
                // one for it, and their comprehensive one - the last of which
                // reaches the arrears carried here as well.
                $story = BillingCalculator::story(
                    $student,
                    $share['amounts'],
                    (string) $data['month'],
                    (int) $data['year'],
                    $previousBalance
                );

                $payload = [
                    'monthly_rent' => $share['monthly_rent'],
                    'electricity' => $share['electricity'],
                    'water' => $share['water'],
                    'internet' => $share['internet'],
                    'cleaning_fee' => $share['cleaning_fee'],
                    'other_charges' => $share['other_charges'],
                    'discounts' => $story['discount'],
                    'month_discounts' => $story['month_discount'],
                    'personal_discount' => $story['personal_discount'],
                    // Cost by cost, as it stood when the invoice was written.
                    'discount_lines' => $story['lines'],
                    'previous_balance' => $previousBalance,
                    'total_due' => $story['total'],
                    'due_date' => $data['due_date'],
                    'notes' => BillingCalculator::noteFor(
                        $share,
                        $electricityTotal,
                        BillingCalculator::discountSentences($story)
                    ),
                ];

                if ($existing) {
                    $amountPaid = (float) $existing->amount_paid;
                    $remaining = max(0, round($story['total'] - $amountPaid, 2));
                    $existing->update($payload + [
                        'remaining_balance' => $remaining,
                        'status' => $remaining <= 0 ? 'paid' : ($amountPaid > 0 ? 'partial' : 'unpaid'),
                    ]);
                    $updated[] = [
                        'student_id' => $student->id,
                        'name' => $student->full_name,
                        'bill_number' => $existing->bill_number,
                        'total_due' => $story['total'],
                    ];
                } else {
                    $bill = Bill::create($payload + [
                        'student_id' => $student->id,
                        'bill_number' => 'BILL-' . strtoupper(substr($data['month'], 0, 3)) . $data['year'] . '-'
                            . str_pad((string) $student->id, 4, '0', STR_PAD_LEFT),
                        'month' => $data['month'],
                        'year' => $data['year'],
                        'amount_paid' => 0,
                        'remaining_balance' => $story['total'],
                        'status' => $story['total'] > 0 ? 'unpaid' : 'paid',
                    ]);
                    $created[] = [
                        'student_id' => $student->id,
                        'name' => $student->full_name,
                        'bill_number' => $bill->bill_number,
                        'total_due' => $story['total'],
                    ];
                }

                $total = round($total + $story['total'], 2);
            }
        }

        return response()->json([
            'message' => count($created) . ' bill(s) created, ' . count($updated) . ' updated, ' . count($skipped) . ' skipped.',
            'created' => $created,
            'updated' => $updated,
            'skipped' => $skipped,
            'total_due' => $total,
        ], 201);
    }

    public function show(Bill $bill, Request $request)
    {
        // Students can only view their own bills
        if ($request->user()->role === 'student'
            && $bill->student_id !== $request->user()->student?->id
            && $bill->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Not found'], 404);
        }

        // Leaders can only view bills on their assigned floors or their own bills
        if ($request->user()->role === 'leader') {
            if ($bill->user_id !== $request->user()->id) {
                $floorIds = $request->user()->floors()->pluck('floors.id');
                $floorId = $bill->student?->bed?->room?->floor_id;
                if ($floorId && !$floorIds->contains($floorId)) {
                    return response()->json(['message' => 'Not found'], 404);
                }
            }
        }

        $bill->load(['student.user', 'student.bed.room.floor.building.dorm', 'user', 'payments']);
        return response()->json($bill);
    }

    public function update(Request $request, Bill $bill)
    {
        $request->validate([
            'monthly_rent' => 'nullable|numeric|min:0',
            'electricity' => 'nullable|numeric|min:0',
            'water' => 'nullable|numeric|min:0',
            'internet' => 'nullable|numeric|min:0',
            'cleaning_fee' => 'nullable|numeric|min:0',
            'other_charges' => 'nullable|numeric|min:0',
            'discounts' => 'nullable|numeric|min:0',
            'late_fees' => 'nullable|numeric|min:0',
            'due_date' => 'sometimes|date',
            'notes' => 'nullable|string',
        ]);

        $bill->update($request->all());

        // Recalculate total
        $totalDue = $bill->monthly_rent
            + $bill->electricity
            + $bill->water
            + $bill->internet
            + $bill->cleaning_fee
            + $bill->other_charges
            + $bill->late_fees
            + $bill->previous_balance
            - $bill->discounts;

        $remaining = $totalDue - $bill->amount_paid;
        $bill->update([
            'total_due' => $totalDue,
            'remaining_balance' => max(0, $remaining),
            'status' => $remaining <= 0 ? 'paid' : ($bill->amount_paid > 0 ? 'partial' : 'unpaid'),
        ]);

        return response()->json($bill);
    }

    public function destroy(Bill $bill)
    {
        $bill->delete();
        return response()->json(['message' => 'Bill deleted']);
    }

    /**
     * Get live eligible user counts for role-based billing.
     */
    public function quickRoleCounts()
    {
        $activeUsers = \App\Models\User::where('is_suspended', false);

        return response()->json([
            'all' => (clone $activeUsers)->where('role', '!=', 'super_admin')->count(),
            'student' => (clone $activeUsers)->where('role', 'student')->count(),
            'leader' => (clone $activeUsers)->where('role', 'leader')->count(),
            'admin' => (clone $activeUsers)->where('role', 'admin')->count(),
            'super_admin' => (clone $activeUsers)->where('role', 'super_admin')->count(),
        ]);
    }

    /**
     * Quick role-based invoicing for super admin:
     * Simply choose any role (or all), amount of money, and title.
     */
    public function quickRoleBilling(Request $request)
    {
        $data = $request->validate([
            'role' => 'required|string|in:all,student,leader,admin,super_admin',
            'title' => 'required|string|max:255',
            'amount' => 'required|numeric|min:0.01',
            'month' => 'nullable|string',
            'year' => 'nullable|integer',
            'due_date' => 'nullable|date',
            'notes' => 'nullable|string',
            'notify' => 'nullable|boolean',
            'include_super_admin' => 'nullable|boolean',
        ]);

        $role = $data['role'];
        $title = trim($data['title']);
        $amount = round((float) $data['amount'], 2);
        $month = !empty($data['month']) ? $data['month'] : now()->format('F');
        $year = !empty($data['year']) ? (int) $data['year'] : now()->year;
        $dueDate = !empty($data['due_date']) ? $data['due_date'] : now()->addDays(14)->toDateString();
        $notes = !empty($data['notes']) ? $data['notes'] : null;
        $notify = $request->boolean('notify', true);
        $includeSuperAdmin = $request->boolean('include_super_admin', false);

        // Fetch target users
        $query = \App\Models\User::where('is_suspended', false);

        if ($role === 'all') {
            if (!$includeSuperAdmin) {
                $query->where('role', '!=', 'super_admin');
            }
        } else {
            $query->where('role', $role);
        }

        $targetUsers = $query->with('student')->get();

        if ($targetUsers->isEmpty()) {
            return response()->json([
                'message' => 'No active accounts found for the chosen role.',
                'created_count' => 0,
                'bills' => [],
            ], 422);
        }

        $createdBills = [];
        $monthCode = strtoupper(substr($month, 0, 3));

        \Illuminate\Support\Facades\DB::transaction(function () use (
            $targetUsers, $title, $amount, $month, $year, $dueDate, $notes, $notify, $role, $monthCode, &$createdBills
        ) {
            foreach ($targetUsers as $user) {
                $uniqueSuffix = strtoupper(\Illuminate\Support\Str::random(5));
                $billNumber = "BILL-{$monthCode}{$year}-U{$user->id}-{$uniqueSuffix}";

                $bill = Bill::create([
                    'user_id' => $user->id,
                    'student_id' => $user->student?->id,
                    'bill_number' => $billNumber,
                    'title' => $title,
                    'target_role' => $role,
                    'month' => $month,
                    'year' => $year,
                    'monthly_rent' => 0,
                    'electricity' => 0,
                    'water' => 0,
                    'internet' => 0,
                    'cleaning_fee' => 0,
                    'other_charges' => $amount,
                    'discounts' => 0,
                    'month_discounts' => 0,
                    'personal_discount' => 0,
                    'discount_lines' => [
                        [
                            'key' => 'charge',
                            'label' => $title,
                            'amount' => $amount,
                            'off' => 0,
                            'net' => $amount,
                        ],
                    ],
                    'late_fees' => 0,
                    'previous_balance' => 0,
                    'amount_paid' => 0,
                    'total_due' => $amount,
                    'remaining_balance' => $amount,
                    'status' => 'unpaid',
                    'due_date' => $dueDate,
                    'notes' => $notes ?: "Billed by Super Admin: {$title}",
                ]);

                if ($notify) {
                    \App\Models\Notification::create([
                        'user_id' => $user->id,
                        'title' => "New Invoice: {$title}",
                        'message' => "You have a new bill ({$bill->bill_number}) for {$title} amounting to $" . number_format($amount, 2) . ". Due date: {$dueDate}.",
                        'type' => 'rent_due',
                    ]);
                }

                $createdBills[] = [
                    'id' => $bill->id,
                    'bill_number' => $bill->bill_number,
                    'user_id' => $user->id,
                    'user_name' => $user->name,
                    'user_email' => $user->email,
                    'user_role' => $user->role,
                    'amount' => $amount,
                ];
            }
        });

        // Audit Log
        if (class_exists(\App\Models\AuditLog::class)) {
            \App\Models\AuditLog::create([
                'user_id' => $request->user()->id,
                'user_name' => $request->user()->name,
                'user_email' => $request->user()->email,
                'role' => $request->user()->role,
                'action' => 'superadmin_quick_role_billing',
                'category' => 'billing',
                'severity' => 'info',
                'description' => "Super Admin generated quick role billing '{$title}' for role '{$role}' (" . count($createdBills) . " users) totaling $" . number_format($amount * count($createdBills), 2),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'method' => $request->method(),
                'url' => $request->fullUrl(),
                'status' => 'success',
                'status_code' => 201,
                'is_attack' => false,
                'metadata' => [
                    'title' => $title,
                    'target_role' => $role,
                    'amount' => $amount,
                    'count' => count($createdBills),
                    'total' => $amount * count($createdBills),
                ],
            ]);
        }

        return response()->json([
            'message' => 'Successfully generated ' . count($createdBills) . ' invoices for ' . ($role === 'all' ? 'all users' : "role '{$role}'") . '.',
            'count' => count($createdBills),
            'total_amount' => round($amount * count($createdBills), 2),
            'title' => $title,
            'role' => $role,
            'bills' => $createdBills,
        ], 201);
    }
}