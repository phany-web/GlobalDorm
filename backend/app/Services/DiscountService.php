<?php

namespace App\Services;

use App\Models\Bill;
use App\Models\MonthlyDiscount;
use App\Models\Room;
use App\Models\Student;

/**
 * The two discounts that only last one month, and the invoices they change.
 *
 *   individual  - one student, one month: the rent, the water, the electricity
 *                 and the other fees of that single month (target = student).
 *   room-wide   - the whole room, the same one month, on the same lines
 *                 (target = room). Its percentage is each occupant's own share
 *                 of it; a fixed amount is what the room saves as a whole, so
 *                 the occupants divide it the way they divide the electricity
 *                 bill (BillingCalculator::roomOffsets).
 *
 * Both of them are given cost by cost: "$5 off the rent, 10% off the water",
 * saved as one rule per cost in the row's rules (see
 * BillingCalculator::normaliseRules). A discount given before the costs were
 * split up carries no rules at all and is read as one rule over every cost,
 * which is exactly what it always meant.
 *
 * The third discount the office can give - the comprehensive one that also
 * reaches the late fees and the arrears - belongs to the student, so it has to
 * follow them into every month and stays on the student itself
 * (students.discount_*, saved by StudentController).
 *
 * Saving a discount only changes what future invoices come to; putting it on an
 * invoice that is already open is a separate, deliberate step (apply_to_bill),
 * and an invoice the student has already settled is never touched.
 */
class DiscountService
{
    /**
     * Save - or clear - the discount of one student for one month, cost by cost.
     *
     * @param  array<string, mixed>  $rules  one rule per cost; anything that
     *                                       takes nothing off is dropped, and
     *                                       an empty map clears the discount
     */
    public static function saveStudentMonthDiscount(
        Student $student,
        string $month,
        int $year,
        array $rules,
        ?string $note,
        ?int $userId
    ): ?MonthlyDiscount {
        return self::save(
            ['target' => MonthlyDiscount::TARGET_STUDENT, 'student_id' => $student->id],
            $month,
            $year,
            $rules,
            $note,
            $userId
        );
    }

    /**
     * Save - or clear - the discount of a whole room for one month. Every
     * student living in the room gets it on their own invoice for that month:
     * the rules themselves, cost by cost - a percentage off their own share of
     * that cost, or their share of the fixed amount the room was given for it.
     */
    public static function saveRoomMonthDiscount(
        Room $room,
        string $month,
        int $year,
        array $rules,
        ?string $note,
        ?int $userId
    ): ?MonthlyDiscount {
        return self::save(
            ['target' => MonthlyDiscount::TARGET_ROOM, 'room_id' => $room->id],
            $month,
            $year,
            $rules,
            $note,
            $userId
        );
    }

    /** The month's discount of one student, when it has one. */
    public static function studentMonthDiscount(Student $student, string $month, int $year): ?MonthlyDiscount
    {
        return MonthlyDiscount::query()
            ->forStudent($student->id)
            ->forMonth($month, $year)
            ->first();
    }

    /** The month's discount of one room, when it has one. */
    public static function roomMonthDiscount(Room $room, string $month, int $year): ?MonthlyDiscount
    {
        return MonthlyDiscount::query()
            ->forRoom($room->id)
            ->forMonth($month, $year)
            ->first();
    }

    /**
     * Write the row, or take it away again.
     *
     * "No discount" and a value of zero mean the same thing to the office, so
     * both of them simply delete the row: an invoice can only ever find a
     * discount that is really there. A map with nothing left in it after the
     * rules that take nothing off were dropped counts as neither: the discount
     * is gone.
     *
     * The rules are kept as they were given. The row's own type and value
     * columns - the way a discount was saved and read before it went cost by
     * cost - keep the first of them, so a reader that still looks at them finds
     * something true rather than nothing at all.
     *
     * @param  array<string, mixed>  $holder  what the row belongs to
     * @param  array<string, mixed>  $rules  one rule per cost
     */
    private static function save(
        array $holder,
        string $month,
        int $year,
        array $rules,
        ?string $note,
        ?int $userId
    ): ?MonthlyDiscount {
        $row = MonthlyDiscount::query()->where($holder)->forMonth($month, $year)->first();
        $rules = BillingCalculator::normaliseRules($rules);

        if ($rules === []) {
            $row?->delete();

            return null;
        }

        // Each rule carries its own reason; the row also keeps one plain note,
        // which is what the pages that print the discount as a single line
        // show when the office did not type one.
        $first = reset($rules);
        $firstNote = $first['note'] ?? null;
        foreach ($rules as $rule) {
            $firstNote ??= $rule['note'] ?? null;
        }

        $fields = [
            'discount_type' => $first['type'],
            'discount_value' => round((float) $first['value'], 2),
            'rules' => $rules,
            'discount_note' => $note ?: $firstNote,
            'created_by' => $userId,
            'month' => $month,
            'year' => $year,
        ];

        if ($row) {
            $row->update($fields);

            return $row->fresh();
        }

        return MonthlyDiscount::create($holder + $fields);
    }

    /**
     * Put the discounts as they now stand on one open invoice.
     *
     * The invoice is worked out again from its own figures - the rent, the
     * utilities and the fees that were charged for it - plus the room-wide and
     * individual discounts of its month and the student's comprehensive one.
     * The arrears and the late fees it carries stay exactly as they were.
     *
     * The discount is written down cost by cost as it now stands (see
     * BillingCalculator::story), so the invoice itself can print every cost with
     * the discount that was given on it.
     *
     * An invoice that owes nothing (paid, or settled in full) is left alone: it
     * stays exactly as the student paid it.
     */
    public static function refreshInvoice(Bill $bill): Bill
    {
        if ((float) $bill->remaining_balance <= 0) {
            return $bill;
        }

        $student = $bill->student ?: Student::find($bill->student_id);

        if (! $student) {
            return $bill;
        }

        $story = BillingCalculator::story(
            $student,
            [
                'monthly_rent' => (float) $bill->monthly_rent,
                'water' => (float) $bill->water,
                'electricity' => (float) $bill->electricity,
                'internet' => (float) $bill->internet,
                'cleaning_fee' => (float) $bill->cleaning_fee,
                'other_charges' => (float) $bill->other_charges,
            ],
            $bill->month,
            (int) $bill->year,
            (float) $bill->previous_balance,
            (float) $bill->late_fees
        );

        $amountPaid = (float) $bill->amount_paid;
        $remaining = max(0, round($story['total'] - $amountPaid, 2));

        $bill->update([
            'discounts' => $story['discount'],
            'month_discounts' => $story['month_discount'],
            'personal_discount' => $story['personal_discount'],
            'discount_lines' => $story['lines'],
            'total_due' => $story['total'],
            'remaining_balance' => $remaining,
            'status' => $remaining <= 0 ? 'paid' : ($amountPaid > 0 ? 'partial' : 'unpaid'),
        ]);

        return $bill->fresh();
    }

    /** The invoice one student has open for a month, brought up to date. */
    public static function refreshStudentInvoice(Student $student, string $month, int $year): ?Bill
    {
        $bill = Bill::where('student_id', $student->id)
            ->where('month', $month)
            ->where('year', $year)
            ->first();

        return $bill ? self::refreshInvoice($bill) : null;
    }

    /**
     * The same for a room-wide discount: the invoice of every occupant of the
     * room for that month is brought up to date.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function refreshRoomInvoices(Room $room, string $month, int $year): array
    {
        $studentIds = BillingCalculator::occupants($room)->pluck('id');

        $bills = Bill::whereIn('student_id', $studentIds)
            ->where('month', $month)
            ->where('year', $year)
            ->get();

        return $bills->map(function (Bill $bill) {
            // An invoice the student has already settled is not rewritten.
            $settled = (float) $bill->remaining_balance <= 0;
            $fresh = $settled ? $bill : self::refreshInvoice($bill);

            return [
                'bill_id' => $fresh->id,
                'bill_number' => $fresh->bill_number,
                'student_id' => $fresh->student_id,
                'status' => $fresh->status,
                'total_due' => (float) $fresh->total_due,
                'discounts' => (float) $fresh->discounts,
                // Cost by cost, as the invoice now carries it.
                'discount_lines' => $fresh->discountLines(),
                'unchanged' => $settled,
            ];
        })->all();
    }
}
