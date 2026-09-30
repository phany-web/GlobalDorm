<?php

namespace App\Services;

use App\Models\MonthlyDiscount;
use App\Models\Room;
use App\Models\Setting;
use App\Models\Student;
use Illuminate\Support\Collection;

/**
 * The dorm's price list and the discounts that come off it, kept in one place.
 *
 * A room costs a fixed amount for the month. One student living there alone
 * carries that whole amount, while two or more occupants pay a lower rate
 * each. Water is always charged per person, and the room's electricity bill is
 * divided between the occupants.
 *
 * Internet, cleaning and other charges are never added on their own: the office
 * types them into the invoice when they apply, and the settings only
 * hold the price they usually charge.
 *
 * On top of the price list come the three discounts the office can give:
 *
 *   room-wide (one month)   - a discount for the whole room, off the rent, the
 *                             water, the electricity and the other fees of one
 *                             single month (monthly_discounts, target = room).
 *                             A percentage is each occupant's own share of it,
 *                             while a fixed amount is agreed against the room
 *                             as a whole (the office types what the room saves)
 *                             and is therefore divided between its occupants,
 *                             exactly like the electricity bill.
 *   individual (one month)  - the same, for one student only, on their own
 *                             invoice (monthly_discounts, target = student).
 *   comprehensive (student) - the student's own discount, which is not tied to
 *                             a month and reaches every cost on their invoice,
 *                             the arrears included (students.discount_*).
 *
 * story() adds the three of them up in that order, and it is the only place
 * that decides what a bill comes to - every other part of the app asks it.
 *
 * Every rate comes from the settings table, so the office can adjust the price
 * list from Admin -> Settings without a code change.
 */
class BillingCalculator
{
    /** Setting key => value used when the setting is missing. */
    public const DEFAULTS = [
        'room_rate_solo' => 60.0,    // whole room, charged to a single occupant
        'room_rate_shared' => 10.0,  // per person once 2+ beds are occupied
        'water_rate' => 2.5,         // per person
        'electricity_rate' => 0.25,  // per unit (kWh)
        // Suggested prices only: these are never added to an invoice by
        // themselves, the office types them in when they apply.
        'internet_fee' => 0.0,       // per person
        'cleaning_fee' => 0.0,       // per person
    ];

    /** A discount that is only good for the month it was given for. */
    public const SCOPE_MONTH = 'month';

    /** A discount that follows the student into every month, arrears included. */
    public const SCOPE_ALL = 'all';

    /** @return array<string, float> */
    public static function rates(): array
    {
        $stored = Setting::whereIn('key', array_keys(self::DEFAULTS))->pluck('value', 'key');

        $rates = [];
        foreach (self::DEFAULTS as $key => $default) {
            $value = $stored[$key] ?? null;
            $rates[$key] = ($value === null || $value === '') ? $default : (float) $value;
        }

        return $rates;
    }

    /** The students who hold a bed in this room - the people who share its bills. */
    public static function occupants(Room $room): Collection
    {
        return Student::with(['user', 'bed'])
            ->whereHas('bed', fn ($query) => $query->where('room_id', $room->id))
            ->orderBy('bed_id')
            ->get();
    }

    /**
     * The ids of a room's occupants, in the same order the invoices are made in
     * (see occupants()).
     *
     * The room-wide discount of a month is divided between them, so the sharing
     * has to hand out the shares in one agreed order. The list is read once per
     * room for the whole request: generating the invoices of a room asks for it
     * once for every occupant otherwise.
     *
     * @var array<int, array<int, int>>
     */
    private static array $occupantIds = [];

    /** @return array<int, int> */
    public static function occupantIds(?int $roomId): array
    {
        if (! $roomId) {
            return [];
        }

        return self::$occupantIds[$roomId] ??= Student::whereHas('bed', fn ($query) => $query->where('room_id', $roomId))
            ->orderBy('bed_id')
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /**
     * Divide an amount into $parts shares that add up to the amount exactly, so
     * the students together pay the whole bill. The odd cent lands on the last
     * student of the room.
     *
     * @return array<int, float>
     */
    public static function split(float $amount, int $parts): array
    {
        if ($parts < 1) {
            return [];
        }

        $cents = (int) round($amount * 100);
        $each = intdiv($cents, $parts);
        $shares = array_fill(0, $parts, $each);
        $shares[$parts - 1] += $cents - ($each * $parts);

        return array_map(fn (int $share) => round($share / 100, 2), $shares);
    }

    /** The room's electricity cost: a typed amount wins over kWh x rate. */
    public static function electricityAmount(array $utilities, ?array $rates = null): float
    {
        $rates ??= self::rates();

        if (isset($utilities['electricity']) && $utilities['electricity'] !== '') {
            return round((float) $utilities['electricity'], 2);
        }

        if (isset($utilities['units']) && $utilities['units'] !== '') {
            return round((float) $utilities['units'] * $rates['electricity_rate'], 2);
        }

        return 0.0;
    }

    /**
     * One row per occupant of the room, already split between them: the rent
     * share, the per-person water and whatever the office typed in.
     *
     * This is the room side of an invoice only - no discount and no arrears, so
     * the split never has to know which month it is for. story() turns one of
     * these rows into the money the student owes.
     *
     * @param  array{units?: mixed, electricity?: mixed, internet?: mixed, cleaning?: mixed, other?: mixed}  $utilities
     * @return array<int, array<string, mixed>>
     */
    public static function roomBills(Room $room, array $utilities = []): array
    {
        $rates = self::rates();
        $students = self::occupants($room);
        $count = $students->count();

        if ($count === 0) {
            return [];
        }

        $electricity = self::split(self::electricityAmount($utilities, $rates), $count);
        $capacity = (int) $room->capacity;

        // A room that holds one bed is a private room: whoever lives there pays
        // the whole room rate. One student alone in a shared room pays the
        // per-bed rate instead - but in both cases the electricity bill and
        // every other fee are theirs alone, because there is nobody to split
        // them with.
        $private = $capacity <= 1;
        $rent = ($count >= 2 || ! $private) ? $rates['room_rate_shared'] : $rates['room_rate_solo'];
        // Internet, cleaning and other charges are only billed when the office
        // types them into the invoice; the settings just suggest a price.
        $internet = self::perPerson($utilities['internet'] ?? null, 0.0);
        $cleaning = self::perPerson($utilities['cleaning'] ?? null, 0.0);
        $other = self::perPerson($utilities['other'] ?? null, 0.0);

        return $students->values()->map(function (Student $student, int $index) use ($rent, $rates, $electricity, $internet, $cleaning, $other, $count, $private) {
            $amounts = self::monthAmounts([
                'monthly_rent' => $rent,
                'water' => $rates['water_rate'],
                'electricity' => $electricity[$index],
                'internet' => $internet,
                'cleaning_fee' => $cleaning,
                'other_charges' => $other,
            ]);

            return [
                'student' => $student,
                'student_id' => $student->id,
                'student_name' => $student->full_name,
                'bed_number' => $student->bed?->bed_number,
                'occupants' => $count,
                'private' => $private,
                'monthly_rent' => $rent,
                'water' => $rates['water_rate'],
                'electricity' => $electricity[$index],
                'internet' => $internet,
                'cleaning_fee' => $cleaning,
                'other_charges' => $other,
                // The month's own lines, ready for story(): the rent, the
                // utilities and the fees that come with them.
                'amounts' => $amounts,
                'subtotal' => self::monthBase($amounts),
            ];
        })->all();
    }

    /* -----------------------------------------------------------------------
       The discounts
       --------------------------------------------------------------------- */

    /**
     * How the office reads a discount at a glance: "$5.00" or "10%".
     *
     * @param  string|null  $type  none | amount | percent
     */
    public static function label(?string $type, float $value): string
    {
        if (! in_array($type, ['amount', 'percent'], true) || $value <= 0) {
            return 'no discount';
        }

        return $type === 'percent'
            ? rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.') . '%'
            : '$' . number_format($value, 2);
    }

    /**
     * The month's own lines, in one shape: the rent, the utilities and the fees
     * that sit next to them. The arrears and the late fees are not part of it -
     * story() adds those on their own.
     *
     * @param  array<string, mixed>  $amounts
     * @return array<string, float>
     */
    public static function monthAmounts(array $amounts): array
    {
        return [
            'monthly_rent' => round((float) ($amounts['monthly_rent'] ?? 0), 2),
            'water' => round((float) ($amounts['water'] ?? 0), 2),
            'electricity' => round((float) ($amounts['electricity'] ?? 0), 2),
            'internet' => round((float) ($amounts['internet'] ?? 0), 2),
            'cleaning_fee' => round((float) ($amounts['cleaning_fee'] ?? 0), 2),
            'other_charges' => round((float) ($amounts['other_charges'] ?? 0), 2),
        ];
    }

    /** What the month's own lines add up to, before any discount. */
    public static function monthBase(array $amounts): float
    {
        return round(array_sum(self::monthAmounts($amounts)), 2);
    }

    /**
     * What a discount takes off an amount.
     *
     * A fixed amount is capped at the amount it applies to, and a percentage
     * can never be more than the whole of it, so a discount only ever lowers
     * what is owed - it is never a credit and can never push a bill below zero.
     */
    public static function amountOff(?string $type, float $value, float $base): float
    {
        if ($base <= 0 || $value <= 0) {
            return 0.0;
        }

        return match ($type) {
            'amount' => round(min($base, $value), 2),
            'percent' => round(min($base, $base * $value / 100), 2),
            default => 0.0,
        };
    }

    /**
     * What a room-wide discount takes off one occupant's own invoice.
     *
     * A percentage is a share of whatever is left on that invoice, so it is
     * simply applied to it. A fixed amount, on the other hand, is what the whole
     * room saves: the office types it against the room's total for the month,
     * and the occupants divide it exactly the way they divide the electricity
     * bill. Typing $60 off a room of six therefore takes $10 off each of them,
     * never $60 off each of them.
     *
     * As with every discount, an occupant's own share is capped at what their
     * invoice comes to, so no bill is ever pushed below zero.
     */
    public static function roomOffFor(?MonthlyDiscount $row, Student $student, float $base): float
    {
        if (! $row || ! $row->hasValue()) {
            return 0.0;
        }

        if ($row->discount_type !== 'amount') {
            return self::amountOff($row->discount_type, (float) $row->discount_value, $base);
        }

        $ids = self::occupantIds($student->bed?->room_id);
        $index = $ids ? array_search($student->id, $ids, true) : false;

        // A student nobody shares a room with (or with no bed at all) carries the
        // whole amount: there is nobody to divide it between.
        if ($index === false) {
            return self::amountOff('amount', (float) $row->discount_value, $base);
        }

        $shares = self::split((float) $row->discount_value, count($ids));

        return self::amountOff('amount', $shares[$index], $base);
    }

    /**
     * What one occupant's share of a room-wide fixed amount comes to, for the
     * pages that have to say it out loud ("$60.00 off the room, $10.00 each").
     *
     * A percentage has no such share - it is a share of whatever is left on the
     * bill - so it answers null.
     */
    public static function roomShareFor(?MonthlyDiscount $row, int $occupants): ?float
    {
        if (! $row || ! $row->hasValue() || $row->discount_type !== 'amount' || $occupants < 1) {
            return null;
        }

        return self::split((float) $row->discount_value, $occupants)[0];
    }

    /**
     * The student's comprehensive discount - the one that reaches every cost on
     * their invoice, the arrears included - taken off an amount.
     */
    public static function discountFor(Student $student, float $base): float
    {
        return self::amountOff($student->discount_type, (float) $student->discount_value, $base);
    }

    /**
     * The month-only discounts that apply to one invoice: the room's own one,
     * and the individual one of the student.
     *
     * Both of them are looked up by the month being invoiced, so a discount the
     * office gave for one month is simply not found for any other month.
     *
     * @return array{room: ?MonthlyDiscount, student: ?MonthlyDiscount}
     */
    public static function monthlyDiscountRows(?int $roomId, ?int $studentId, ?string $month, ?int $year): array
    {
        if (! $month || ! $year || (! $roomId && ! $studentId)) {
            return ['room' => null, 'student' => null];
        }

        $rows = MonthlyDiscount::query()
            ->forMonth($month, $year)
            ->where(function ($query) use ($roomId, $studentId) {
                if ($roomId) {
                    $query->orWhere(fn ($room) => $room
                        ->where('target', MonthlyDiscount::TARGET_ROOM)
                        ->where('room_id', $roomId));
                }
                if ($studentId) {
                    $query->orWhere(fn ($student) => $student
                        ->where('target', MonthlyDiscount::TARGET_STUDENT)
                        ->where('student_id', $studentId));
                }
            })
            ->get();

        return [
            'room' => $rows->firstWhere('target', MonthlyDiscount::TARGET_ROOM),
            'student' => $rows->firstWhere('target', MonthlyDiscount::TARGET_STUDENT),
        ];
    }

    /**
     * The money story of one invoice - the only place where the three discounts
     * are added up.
     *
     *   the month's own lines (rent, water, electricity, the fees on them)
     *     - the room-wide discount for that month      (capped at what is left;
     *                                                   a fixed amount divided
     *                                                   between the occupants)
     *     - the student's individual discount for it   (capped at what is left)
     *     - a one-off amount typed straight on the invoice
     *   + the late fees + everything still owed from earlier months (arrears)
     *     - the student's comprehensive discount, the one that reaches the
     *       arrears and the late fees as well
     *
     * @param  array<string, mixed>  $amounts  the month's own lines
     * @param  array{room?: ?MonthlyDiscount, student?: ?MonthlyDiscount}|null  $rows
     * @return array<string, mixed>
     */
    public static function story(
        Student $student,
        array $amounts,
        ?string $month = null,
        ?int $year = null,
        float $arrears = 0.0,
        float $lateFees = 0.0,
        float $oneOff = 0.0,
        ?array $rows = null
    ): array {
        $student->loadMissing('bed.room');
        $rows ??= self::monthlyDiscountRows($student->bed?->room_id, $student->id, $month, $year);

        $roomRow = $rows['room'] ?? null;
        $studentRow = $rows['student'] ?? null;

        $amounts = self::monthAmounts($amounts);
        $monthBase = self::monthBase($amounts);

        // The room's discount comes off first, then the student's own one for
        // the month: each is capped at what is left, so neither of them can
        // reach the arrears, and the bill can never go below zero. A fixed
        // room-wide amount is divided between the occupants (see roomOffFor).
        $roomOff = self::roomOffFor($roomRow, $student, $monthBase);
        $leftAfterRoom = round($monthBase - $roomOff, 2);
        $studentOff = $studentRow
            ? self::amountOff($studentRow->discount_type, (float) $studentRow->discount_value, $leftAfterRoom)
            : 0.0;
        $oneOff = round(min(max($oneOff, 0.0), max(round($leftAfterRoom - $studentOff, 2), 0.0)), 2);

        $monthDiscount = round($roomOff + $studentOff + $oneOff, 2);
        $afterMonth = round($monthBase - $monthDiscount, 2);

        // Everything the invoice is made of, the arrears included: this is what
        // the student's comprehensive discount looks at.
        $personalBase = round($afterMonth + $lateFees + $arrears, 2);
        $personalOff = self::discountFor($student, $personalBase);
        $discount = round($monthDiscount + $personalOff, 2);

        return [
            'amounts' => $amounts,                 // the month's own lines
            'month_base' => $monthBase,
            'room_discount' => $roomOff,
            'student_month_discount' => $studentOff,
            'one_off_discount' => $oneOff,
            'month_discount' => $monthDiscount,    // the part that is this month only
            'after_month' => $afterMonth,
            'late_fees' => round($lateFees, 2),
            'arrears' => round($arrears, 2),
            'personal_base' => $personalBase,      // everything, the arrears included
            'personal_discount' => $personalOff,
            'discount' => $discount,
            'total' => round($personalBase - $personalOff, 2),
            'room_row' => $roomRow,
            'student_row' => $studentRow,
        ];
    }

    /** What one student owes for the month, before any discount. */
    public static function shareFor(Student $student, array $utilities = []): array
    {
        $student->loadMissing('bed.room');
        $room = $student->bed?->room;

        if (! $room) {
            // No bed yet: the standard room rate plus the per-person fees.
            return ['student' => $student, 'student_id' => $student->id] + self::fallbackShare(self::rates(), $utilities);
        }

        foreach (self::roomBills($room, $utilities) as $share) {
            if ($share['student_id'] === $student->id) {
                return $share;
            }
        }

        return ['student' => $student, 'student_id' => $student->id] + self::fallbackShare(self::rates(), $utilities);
    }

    /** Rates for the odd case where a student has no bed at all. */
    private static function fallbackShare(array $rates, array $utilities): array
    {
        $internet = self::perPerson($utilities['internet'] ?? null, 0.0);
        $cleaning = self::perPerson($utilities['cleaning'] ?? null, 0.0);
        $other = self::perPerson($utilities['other'] ?? null, 0.0);
        $amounts = self::monthAmounts([
            'monthly_rent' => $rates['room_rate_solo'],
            'water' => $rates['water_rate'],
            'electricity' => 0.0,
            'internet' => $internet,
            'cleaning_fee' => $cleaning,
            'other_charges' => $other,
        ]);

        return [
            'student_name' => null,
            'bed_number' => null,
            'occupants' => 1,
            'no_bed' => true,
            'private' => false,
            'monthly_rent' => $rates['room_rate_solo'],
            'water' => $rates['water_rate'],
            'electricity' => 0.0,
            'internet' => $internet,
            'cleaning_fee' => $cleaning,
            'other_charges' => $other,
            'amounts' => $amounts,
            'subtotal' => self::monthBase($amounts),
        ];
    }

    /** A per-person fee: what the office typed, otherwise the saved default. */
    private static function perPerson($value, float $default): float
    {
        return ($value === null || $value === '') ? $default : round((float) $value, 2);
    }

    /**
     * The lines that explain the discounts on an invoice.
     *
     * They are written into the bill's notes when it is generated, so the
     * invoice itself says which of the three discounts came off it, how much,
     * and why the office gave it.
     *
     * @return array<int, string>
     */
    public static function discountSentences(array $story): array
    {
        $lines = [];
        $reasons = [];

        if (($story['room_discount'] ?? 0) > 0) {
            $lines[] = 'Room-wide discount $' . number_format((float) $story['room_discount'], 2) . ' (this month only).';
            if ($story['room_row']?->discount_note) {
                $reasons[] = 'room: ' . $story['room_row']->discount_note;
            }
        }

        if (($story['student_month_discount'] ?? 0) > 0) {
            $lines[] = 'Individual discount $' . number_format((float) $story['student_month_discount'], 2) . ' (this month only).';
            if ($story['student_row']?->discount_note) {
                $reasons[] = 'individual: ' . $story['student_row']->discount_note;
            }
        }

        if (($story['one_off_discount'] ?? 0) > 0) {
            $lines[] = 'Discount $' . number_format((float) $story['one_off_discount'], 2) . ' typed on this invoice.';
        }

        if (($story['personal_discount'] ?? 0) > 0) {
            $lines[] = 'Comprehensive discount $' . number_format((float) $story['personal_discount'], 2)
                . ' (all costs, arrears included).';
        }

        if ($reasons) {
            $lines[] = 'Reason: ' . implode('; ', $reasons) . '.';
        }

        return $lines;
    }

    /**
     * Short readable note stored on the generated bills.
     *
     * @param  array<int, string>  $discountLines  what came off the bill (see discountSentences)
     */
    public static function noteFor(array $share, float $electricityTotal, array $discountLines = []): string
    {
        if ($share['occupants'] >= 2) {
            $note = 'Shared room: ' . $share['occupants'] . ' students, $' . number_format($share['monthly_rent'], 2) . ' rent each.';
        } elseif (! empty($share['no_bed'])) {
            $note = 'No bed assigned: the standard $' . number_format($share['monthly_rent'], 2) . ' room rate.';
        } elseif (! empty($share['private'])) {
            $note = 'Private room (one bed): the whole $' . number_format($share['monthly_rent'], 2) . ' room rate.';
        } else {
            $note = 'One student alone in a shared room: the $' . number_format($share['monthly_rent'], 2) . ' per-bed rate.';
        }

        $note .= ' Water $' . number_format($share['water'], 2) . ' per person.';
        $note .= $share['occupants'] > 1
            ? ' Electricity $' . number_format($electricityTotal, 2) . ' divided between '
                . $share['occupants'] . ' = $' . number_format($share['electricity'], 2) . ' each.'
            : ' Electricity $' . number_format($electricityTotal, 2) . ' - the whole bill belongs to this student.';

        // Only an invoice that carries a discount gets these lines.
        foreach ($discountLines as $line) {
            $note .= ' ' . $line;
        }

        return $note;
    }
}
