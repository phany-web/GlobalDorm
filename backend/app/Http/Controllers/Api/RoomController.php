<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Bill;
use App\Models\Room;
use App\Models\Student;
use App\Services\BillingCalculator;
use App\Services\DiscountService;
use Illuminate\Http\Request;

class RoomController extends Controller
{
    public function index()
    {
        $rooms = Room::with(['floor.building.dorm', 'beds'])->get();
        return response()->json($rooms);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'floor_id' => 'required|exists:floors,id',
            'room_number' => 'required|string|max:255',
            'code' => 'nullable|string|unique:rooms',
            'capacity' => 'required|integer|min:1',
            'monthly_rent' => 'nullable|numeric|min:0',
            'description' => 'nullable|string',
        ]);

        if (empty($data['code'])) {
            $data['code'] = null;
        }

        $room = Room::create($data);
        return response()->json($room, 201);
    }

    public function show(Room $room)
    {
        $room->load(['floor.building.dorm', 'beds.student.user']);
        return response()->json($room);
    }

    public function update(Request $request, Room $room)
    {
        $data = $request->validate([
            'floor_id' => 'sometimes|exists:floors,id',
            'room_number' => 'sometimes|string|max:255',
            'code' => 'nullable|string|unique:rooms,code,' . $room->id,
            'capacity' => 'sometimes|integer|min:1',
            'monthly_rent' => 'nullable|numeric|min:0',
            'description' => 'nullable|string',
            'is_active' => 'nullable|boolean',
        ]);

        $room->update($data);
        return response()->json($room);
    }

    /**
     * The discount a whole room carries for one month.
     *
     * The office reaches this from the Create Invoice page, where the room is
     * picked. It comes off every occupant's invoice for that month - the rent,
     * the water, the electricity and the other fees - while their arrears and
     * the late fees stay where they are.
     */
    public function discount(Request $request, Room $room)
    {
        $month = $request->query('month') ?: now()->format('F');
        $year = (int) ($request->query('year') ?: now()->year);

        $row = DiscountService::roomMonthDiscount($room, $month, $year);
        $occupants = BillingCalculator::occupants($room);

        return response()->json([
            'room' => [
                'room_id' => $room->id,
                'room_number' => $room->room_number,
                'floor' => $room->floor?->name,
                'capacity' => (int) $room->capacity,
                'private' => (int) $room->capacity <= 1,
                'occupants_count' => $occupants->count(),
            ],
            'month' => $month,
            'year' => $year,
            'discount_type' => $row?->discount_type ?? 'none',
            'discount_value' => (float) ($row?->discount_value ?? 0),
            'discount_note' => $row?->discount_note,
            'label' => $row?->label(),
            // The discount cost by cost: which costs it was given on, and what
            // it is on each of them.
            'rules' => $row?->itemRules() ?? [],
            // A fixed amount is off the room as a whole, so the page is told
            // what one occupant's share of each of them comes to. A percentage
            // has no such share and answers null.
            'per_occupant' => BillingCalculator::roomShareFor($row, $occupants->count()),
            'item_shares' => BillingCalculator::roomItemShares($row, $occupants->count()),
            // Who it will reach, and what they still owe from earlier months.
            'occupants' => $occupants->map(fn (Student $student) => [
                'student_id' => $student->id,
                'name' => $student->full_name,
                'bed_number' => $student->bed?->bed_number,
                'outstanding' => (float) Bill::where('student_id', $student->id)
                    ->where('remaining_balance', '>', 0)
                    ->sum('remaining_balance'),
                'existing_bill' => Bill::where('student_id', $student->id)
                    ->where('month', $month)
                    ->where('year', $year)
                    ->value('id'),
            ])->all(),
        ]);
    }

    /**
     * Save - or take away - the room-wide discount of one month.
     *
     * Putting it on the invoices of that month is a step of its own
     * (apply_to_bill), and the ones the students have already settled are left
     * exactly as they were paid.
     */
    public function updateDiscount(Request $request, Room $room)
    {
        $data = $request->validate([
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
            'month' => 'required|string',
            'year' => 'required|integer',
            'apply_to_bill' => 'nullable|boolean',
        ]);

        $rules = $data['rules'] ?? null;
        $legacy = [
            'type' => $data['discount_type'] ?? 'none',
            'value' => (float) ($data['discount_value'] ?? 0),
            'note' => $data['discount_note'] ?? null,
        ];

        // A percentage is a share of what it applies to, so 100% is as far as it
        // goes; a fixed amount is capped at the amount it applies to instead.
        $typed = $rules === null ? [$legacy] : array_values(array_filter((array) $rules, 'is_array'));
        foreach ($typed as $rule) {
            if (($rule['type'] ?? 'none') === 'percent' && (float) ($rule['value'] ?? 0) > 100) {
                return response()->json(['message' => 'A percentage discount cannot be more than 100%'], 422);
            }
        }

        $row = DiscountService::saveRoomMonthDiscount(
            $room,
            (string) $data['month'],
            (int) $data['year'],
            // The rules as they were given, cleaned up: what takes nothing off
            // is dropped, and an empty map means the discount is gone.
            BillingCalculator::normaliseRules($rules, $legacy),
            $data['discount_note'] ?? null,
            $request->user()->id
        );

        $bills = $request->boolean('apply_to_bill')
            ? DiscountService::refreshRoomInvoices($room, (string) $data['month'], (int) $data['year'])
            : [];

        $occupants = BillingCalculator::occupants($room)->count();
        // A fixed amount is agreed against the room as a whole, so it is divided
        // between its occupants: the office is told what one share comes to.
        $perOccupant = BillingCalculator::roomShareFor($row, $occupants);

        if (! $row) {
            $message = 'Room-wide discount removed for Room ' . $room->room_number
                . ' in ' . $data['month'] . ' ' . $data['year'] . '.';
        } else {
            $message = 'Room-wide discount ' . $row->label() . ' saved for Room ' . $room->room_number
                . ' - ' . $data['month'] . ' ' . $data['year'] . ' only. ';

            // Every fixed amount is what the room saves as a whole, so it is
            // divided between the occupants: the office is told what each of
            // them saves on each cost.
            $shares = BillingCalculator::roomItemShares($row, $occupants);
            if ($shares === []) {
                $message .= 'Every student there pays that much less on the costs it was given on.';
            } else {
                $message .= 'The fixed amounts come off the room as a whole, so '
                    . ($occupants === 1 ? 'the student there saves ' : 'each of the ' . $occupants . ' students there saves ')
                    . implode(' and ', array_map(
                        fn (array $share) => $share['label'] . ' $' . number_format($share['each'], 2),
                        $shares
                    )) . ' a month.';
            }
        }

        return response()->json([
            'message' => $message,
            'discount_type' => $row?->discount_type ?? 'none',
            'discount_value' => (float) ($row?->discount_value ?? 0),
            'discount_note' => $row?->discount_note,
            'label' => $row?->label(),
            // The rules as they were saved, and what one occupant's share of
            // each fixed amount comes to.
            'rules' => $row?->itemRules() ?? [],
            'per_occupant' => $perOccupant,
            'item_shares' => BillingCalculator::roomItemShares($row, $occupants),
            'occupants_count' => $occupants,
            'bills' => $bills,
        ]);
    }

    public function destroy(Room $room)
    {
        $room->delete();
        return response()->json(['message' => 'Room deleted']);
    }
}