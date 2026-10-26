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
        'electricity_rate' => 0.25 ?? 00,  // per unit (kWh)
        // Suggested prices only: these are never added to an invoice by
        // themselves, the office types them in when they apply. They are read
        // per person, while the invoice page types the total for the room and
        // divides it between the occupants.
        'internet_fee' => 0.0,       // per person
        'cleaning_fee' => 0.0,       // per person
    ];

    /** A discount that is only good for the month it was given for. */
    public const SCOPE_MONTH = 'month';

    /** A discount that follows the student into every month, arrears included. */
    public const SCOPE_ALL = 'all';

    /**
     * The lines a discount can be given on, in the order it walks them.
     *
     * A discount is no longer one rule over the whole invoice: the office gives
     * it cost by cost - "$2 off the rent and 10% off the electricity, side by
     * side". These are the costs of an ordinary month, and this is the order a
     * fixed amount is spent in when one rule is given to several of them.
     */
    public const ITEMS = [
        'monthly_rent' => 'Rent',
        'water' => 'Water',
        'electricity' => 'Electricity',
        'internet' => 'Internet',
        'cleaning_fee' => 'Cleaning fee',
        'other_charges' => 'Other charges',
    ];

    /** Only the comprehensive discount reaches these two, and it takes them last. */
    public const EXTRA_ITEMS = [
        'late_fees' => 'Late fees',
        'previous_balance' => 'Previous balance (arrears)',
    ];

    /** Every line a discount can reach: the month's own lines first. */
    public const ALL_ITEMS = self::ITEMS + self::EXTRA_ITEMS;

    /**
     * The bills of the room as a whole, besides the electricity: the office
     * types one figure for the room and it is divided between its occupants.
     *
     * Keyed by the line an invoice carries, with the words the note on the
     * invoice reads and the key the typed room total travels under (see
     * roomBills()).
     */
    public const SHARED_FEES = [
        'internet' => ['label' => 'Internet', 'total' => 'internet_total'],
        'cleaning_fee' => ['label' => 'Cleaning fee', 'total' => 'cleaning_total'],
        'other_charges' => ['label' => 'Other charges', 'total' => 'other_total'],
    ];

    private static ?array $cachedRates = null;

    /** @return array<string, float> */
    public static function rates(): array
    {
        if (self::$cachedRates !== null) {
            return self::$cachedRates;
        }

        $stored = Setting::whereIn('key', array_keys(self::DEFAULTS))->pluck('value', 'key');

        $rates = [];
        foreach (self::DEFAULTS as $key => $default) {
            $value = $stored[$key] ?? null;
            $rates[$key] = ($value === null || $value === '') ? $default : (float) $value;
        }

        return self::$cachedRates = $rates;
    }

    /** The students who hold a bed in this room - the people who share its bills. */
    public static function occupants(Room $room): Collection
    {
        if ($room->relationLoaded('beds')) {
            $students = collect();
            foreach ($room->beds as $bed) {
                if ($bed->relationLoaded('student') && $bed->student) {
                    $student = $bed->student;
                    $student->setRelation('bed', $bed);
                    $students->push($student);
                }
            }
            if ($students->isNotEmpty() || $room->beds->every(fn ($b) => $b->relationLoaded('student'))) {
                return $students->sortBy('bed_id')->values();
            }
        }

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
     * share, the per-person water and the room's own fees.
     *
     * The electricity, the internet, the cleaning and the other charges are
     * bills of the room as a whole: the office types one figure for it and it is
     * divided between its occupants to the cent, the odd cent landing on the
     * last of them (see split()). One student alone in the room therefore pays
     * the whole of each of them.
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
        // types them into the invoice; the settings just suggest a price. What
        // is typed is the room's bill, so it is divided like the electricity.
        $internet = self::split(self::perPerson($utilities['internet'] ?? null, 0.0), $count);
        $cleaning = self::split(self::perPerson($utilities['cleaning'] ?? null, 0.0), $count);
        $other = self::split(self::perPerson($utilities['other'] ?? null, 0.0), $count);

        return $students->values()->map(function (Student $student, int $index) use ($rent, $rates, $electricity, $internet, $cleaning, $other, $count, $private) {
            $amounts = self::monthAmounts([
                'monthly_rent' => $rent,
                'water' => $rates['water_rate'],
                'electricity' => $electricity[$index],
                'internet' => $internet[$index],
                'cleaning_fee' => $cleaning[$index],
                'other_charges' => $other[$index],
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
                'internet' => $internet[$index],
                'cleaning_fee' => $cleaning[$index],
                'other_charges' => $other[$index],
                // What the room as a whole was charged, so the note on an
                // invoice can say how the fee was shared out.
                'internet_total' => round(array_sum($internet), 2),
                'cleaning_total' => round(array_sum($cleaning), 2),
                'other_total' => round(array_sum($other), 2),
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

    /** How the office reads one cost: "Rent". */
    public static function itemLabel(string $key): string
    {
        return self::ALL_ITEMS[$key] ?? $key;
    }

    /** One rule written out as the office reads it: "Rent $2.00" / "Water 10%". */
    public static function ruleText(string $key, array $rule): string
    {
        $what = $key === 'all' ? 'Every cost' : self::itemLabel($key);

        return $what . ' ' . self::label($rule['type'], (float) $rule['value']);
    }

    /**
     * The rules of one discount, in one shape, whatever was saved.
     *
     *   ['monthly_rent' => ['type' => 'amount', 'value' => 2.0, 'note' => '...']]
     *
     * The key is the cost the rule belongs to: a rule is spent on that cost and
     * on no other. A rule keyed "all" is the older way of saying "every cost" -
     * it is spent down the lines in the order of ITEMS, which is how every
     * discount used to come off.
     *
     * Nothing that could not take money off is kept: "no discount", a value of
     * zero, and a percentage over 100 are all dropped.
     *
     * @param  mixed  $rules  a rules map, a single rule, or nothing at all
     * @param  array<string, mixed>|null  $legacy  the row's own type/value/note
     * @return array<string, array{type: string, value: float, note: ?string}>
     */
    public static function normaliseRules(mixed $rules, ?array $legacy = null): array
    {
        // The pages hand in the map; an older caller - and a discount saved
        // before the costs were split up - hands in one rule for the whole
        // invoice.
        $raw = is_array($rules) ? (array_key_exists('type', $rules) ? ['all' => $rules] : $rules) : [];

        // A caller that hands in no rules at all - an older form, or a row saved
        // before the costs were split up - means one rule over every cost. A map
        // handed in empty is a map the office emptied: it clears the discount,
        // and must not be filled in from those columns again.
        if ($rules === null && $legacy) {
            $raw = ['all' => $legacy];
        }

        $clean = [];
        foreach ($raw as $key => $rule) {
            if (! is_array($rule) || ($key !== 'all' && ! array_key_exists($key, self::ALL_ITEMS))) {
                continue;
            }

            $type = (string) ($rule['type'] ?? 'none');
            $value = round((float) ($rule['value'] ?? 0), 2);

            if (! in_array($type, ['amount', 'percent'], true) || $value <= 0) {
                continue;
            }

            $clean[$key] = [
                'type' => $type,
                // All of it is as far as a percentage reaches; a fixed amount is
                // capped at the money really there when it is spent.
                'value' => $type === 'percent' ? min($value, 100.0) : $value,
                'note' => ($rule['note'] ?? null) ?: null,
            ];
        }

        return $clean;
    }

    /** The whole discount in one line: "Rent $2.00, Electricity 10%". */
    public static function rulesLabel(array $rules): string
    {
        if ($rules === []) {
            return 'no discount';
        }

        return implode(', ', array_map(
            fn (array $rule, string $key) => self::ruleText($key, $rule),
            array_values($rules),
            array_keys($rules)
        ));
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
     * What one discount takes off each of the lines it reaches, in order.
     *
     * A percentage comes off every line it is given on its own. A fixed amount
     * is money that is spent line by line down the list: what one line cannot
     * take is passed to the next, so $15 off the rent reaches the water when the
     * rent itself is only $10. A rule keyed "all" spends in the same way, which
     * is how a discount saved before the costs were split up still comes off
     * everything.
     *
     * A line is never pushed below zero: every rule stops at the money really
     * there.
     *
     * @param  array<string, array{type: string, value: float}>  $rules
     * @param  array<string, float>  $lines  the amounts it may touch, in order
     * @return array<string, float>  what comes off each of them
     */
    public static function rulesOff(array $rules, array $lines): array
    {
        $off = self::noOffsets($lines);
        $spent = [];

        foreach ($lines as $key => $amount) {
            $amount = round((float) $amount, 2);
            // The rule of this very cost, or the one over every cost.
            $slot = array_key_exists($key, $rules) ? $key : 'all';
            $rule = $amount > 0 ? ($rules[$slot] ?? null) : null;

            if (! $rule) {
                continue;
            }

            if ($rule['type'] === 'percent') {
                $off[$key] = self::amountOff('percent', (float) $rule['value'], $amount);

                continue;
            }

            $left = round((float) $rule['value'] - ($spent[$slot] ?? 0.0), 2);
            $off[$key] = self::amountOff('amount', max($left, 0.0), $amount);
            $spent[$slot] = round(($spent[$slot] ?? 0.0) + $off[$key], 2);
        }

        return $off;
    }

    /**
     * A sum typed straight on one invoice, spent down the lines the same way.
     * It belongs to no cost in particular, so it walks them in the order of
     * ITEMS - the rent first, the arrears never.
     *
     * @param  array<string, float>  $lines
     * @return array<string, float>
     */
    public static function spreadOff(float $value, array $lines): array
    {
        return self::rulesOff(['all' => ['type' => 'amount', 'value' => round($value, 2)]], $lines);
    }

    /**
     * Every line of a set, with nothing taken off it.
     *
     * @param  array<string, float>  $lines
     * @return array<string, float>
     */
    private static function noOffsets(array $lines): array
    {
        return array_map(fn () => 0.0, $lines);
    }

    /**
     * Line by line: what is left of them once a set of offsets came off.
     *
     * @param  array<string, float>  $lines
     * @param  array<string, float>  $offsets
     * @return array<string, float>
     */
    private static function lessOffsets(array $lines, array $offsets): array
    {
        $left = [];

        foreach ($lines as $key => $amount) {
            $left[$key] = round((float) $amount - (float) ($offsets[$key] ?? 0), 2);
        }

        return $left;
    }

    /**
     * Line by line: what several discounts together took off.
     *
     * @param  array<string, float>  $lines
     * @param  array<string, float>  ...$sets
     * @return array<string, float>
     */
    private static function totalOffsets(array $lines, array ...$sets): array
    {
        $total = [];

        foreach (array_keys($lines) as $key) {
            $total[$key] = round(array_sum(array_map(
                fn (array $set) => (float) ($set[$key] ?? 0),
                $sets
            )), 2);
        }

        return $total;
    }

    /**
     * What a room-wide discount takes off one occupant's own invoice, cost by
     * cost.
     *
     * A percentage is a share of whatever is left on that occupant's invoice, so
     * the rule is handed to them as it is. A fixed amount, on the other hand, is
     * what the whole room saves on that cost: the office types it against the
     * room's total for the month, and the occupants divide it exactly the way
     * they divide the electricity bill. Typing $60 off the rent of a room of six
     * therefore takes $10 off each of them, never $60 off each of them.
     *
     * As with every discount, an occupant's own share of a line is capped at
     * what that line comes to, so no bill is ever pushed below zero.
     *
     * @param  array<string, float>  $lines  this occupant's own lines, in order
     * @return array<string, float>  what comes off each of them
     */
    public static function roomOffsets(?MonthlyDiscount $row, Student $student, array $lines): array
    {
        if (! $row || $row->itemRules() === []) {
            return self::noOffsets($lines);
        }

        $ids = self::occupantIds($student->bed?->room_id);
        $index = $ids ? array_search($student->id, $ids, true) : false;
        // A student nobody shares a room with (or with no bed at all) carries the
        // whole amount: there is nobody to divide it between.
        $count = ($ids && $index !== false) ? count($ids) : 1;
        $position = ($ids && $index !== false) ? (int) $index : 0;

        // A fixed amount was agreed against the room as a whole, so every
        // occupant is handed their own share of it; a percentage is theirs to
        // apply to their own line and is handed over untouched.
        $mine = [];
        foreach ($row->itemRules() as $key => $rule) {
            $mine[$key] = $rule['type'] === 'amount'
                ? ['type' => 'amount', 'value' => self::split((float) $rule['value'], $count)[$position]]
                : $rule;
        }

        return self::rulesOff($mine, $lines);
    }

    /**
     * What one occupant's share of a room-wide fixed amount comes to, for the
     * pages that have to say it out loud ("$60.00 off the room, $10.00 each").
     *
     * The fixed amounts of every cost are added up first - the office reads them
     * as one figure off the room. A percentage has no such share: it is a share
     * of whatever is left on the bill, so a discount that carries one answers
     * null.
     */
    public static function roomShareFor(?MonthlyDiscount $row, int $occupants): ?float
    {
        if (! $row || $occupants < 1) {
            return null;
        }

        $fixed = [];
        foreach ($row->itemRules() as $rule) {
            if ($rule['type'] !== 'amount') {
                return null;
            }

            $fixed[] = (float) $rule['value'];
        }

        if ($fixed === []) {
            return null;
        }

        return self::split(array_sum($fixed), $occupants)[0];
    }

    /**
     * The fixed amounts of a room-wide discount, cost by cost: what the room as
     * a whole was given off that cost, and what one occupant's share of it comes
     * to ("Rent: $12.00 off the room, $2.00 each").
     *
     * @return array<string, array{item: string, label: string, room: float, each: float}>
     */
    public static function roomItemShares(?MonthlyDiscount $row, int $occupants): array
    {
        if (! $row || $occupants < 1) {
            return [];
        }

        $shares = [];
        foreach ($row->itemRules() as $key => $rule) {
            if ($rule['type'] !== 'amount') {
                continue;
            }

            $shares[$key] = [
                'item' => $key,
                'label' => self::itemLabel($key),
                'room' => round((float) $rule['value'], 2),
                'each' => round(self::split((float) $rule['value'], $occupants)[0], 2),
            ];
        }

        return $shares;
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
     *   the month's own lines (rent, water, electricity, the fees on them),
     *   each cost on its own:
     *     - the room-wide discount for that month   (cost by cost; a fixed
     *                                                 amount is what the whole
     *                                                 room saves, so it is
     *                                                 divided between the
     *                                                 occupants first)
     *     - the student's individual discount for it (cost by cost)
     *     - a one-off amount typed straight on the invoice
     *   + the late fees + everything still owed from earlier months (arrears)
     *     - the student's comprehensive discount, the one that reaches the
     *       arrears and the late fees as well
     *
     * Every figure it has always answered it still answers; the cost by cost
     * view is added on top of them:
     *
     *   lines      one row per cost: what it came to, what came off it, and what
     *              is left of it
     *   item_offs  what the discount took off each cost, in the same shape
     *
     * The two of them add up to what the invoice prints: the offsets are the
     * discount, and the net of the lines is the total.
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
        // the month, then the sum typed on the invoice. Each of them is capped
        // at what is left of the very line it is given on, so none of them can
        // reach the arrears and no line is ever pushed below zero. A fixed
        // room-wide amount is divided between the occupants first: it is what
        // the whole room saves (see roomOffsets).
        $roomOffs = self::roomOffsets($roomRow, $student, $amounts);
        $afterRoom = self::lessOffsets($amounts, $roomOffs);

        $studentOffs = $studentRow
            ? self::rulesOff($studentRow->itemRules(), $afterRoom)
            : self::noOffsets($amounts);
        $afterStudent = self::lessOffsets($afterRoom, $studentOffs);

        // A sum typed straight on the invoice belongs to no cost in particular:
        // it is spent down what is left of the month, the rent first.
        $oneOffs = self::spreadOff(min(max($oneOff, 0.0), self::monthBase($afterStudent)), $afterStudent);

        $monthOffs = self::totalOffsets($amounts, $roomOffs, $studentOffs, $oneOffs);
        $monthOff = round(array_sum($monthOffs), 2);
        $afterMonth = round($monthBase - $monthOff, 2);

        // Everything the invoice is made of, the arrears included: this is what
        // the student's comprehensive discount looks at, and it is the one
        // discount of the three that reaches the late fees and the arrears.
        // The one-off is already gone from it - afterMonth is what is left of
        // the month once every month discount has had its turn.
        $rest = self::lessOffsets($afterStudent, $oneOffs) + [
            'late_fees' => round($lateFees, 2),
            'previous_balance' => round($arrears, 2),
        ];
        $personalBase = round(array_sum($rest), 2);
        $personalOffs = self::rulesOff($student->itemRules(), $rest);
        $personalOff = round(array_sum($personalOffs), 2);
        $off = round($monthOff + $personalOff, 2);

        // What came off each cost in the end. The month's discounts and the
        // comprehensive one land on the same line, so the costs add up to the
        // discount the way the invoice prints it, and the student can follow
        // each cost from what it was charged down to what is left of it.
        $itemOffs = self::totalOffsets($rest, $monthOffs, $personalOffs);

        // What each cost came to and what is left of it, for the invoices and
        // the pages that print them cost by cost.
        $lines = [];
        foreach ($amounts as $key => $amount) {
            $itemOff = (float) ($itemOffs[$key] ?? 0);
            $lines[] = [
                'key' => $key,
                'label' => self::itemLabel($key),
                'amount' => round((float) $amount, 2),
                'off' => $itemOff,
                'net' => round((float) $amount - $itemOff, 2),
            ];
        }
        foreach (self::EXTRA_ITEMS as $key => $label) {
            $amount = round((float) ($rest[$key] ?? 0), 2);
            $itemOff = (float) ($itemOffs[$key] ?? 0);
            $lines[] = [
                'key' => $key,
                'label' => $label,
                'amount' => $amount,
                'off' => $itemOff,
                'net' => round($amount - $itemOff, 2),
            ];
        }

        return [
            'amounts' => $amounts,                 // the month's own lines
            'month_base' => $monthBase,
            'room_discount' => round(array_sum($roomOffs), 2),
            'student_month_discount' => round(array_sum($studentOffs), 2),
            'one_off_discount' => round(array_sum($oneOffs), 2),
            'month_discount' => $monthOff,         // the part that is this month only
            'after_month' => $afterMonth,
            'late_fees' => round($lateFees, 2),
            'arrears' => round($arrears, 2),
            'personal_base' => $personalBase,      // everything, the arrears included
            'personal_discount' => $personalOff,
            'discount' => $off,
            'total' => round($personalBase - $personalOff, 2),
            // Cost by cost: what came off each line, and each line itself.
            // Both together add up to what the invoice prints: the offsets are
            // the discount, and the net of the lines is the total.
            'item_offs' => $itemOffs,
            'lines' => $lines,
            'room_row' => $roomRow,
            'student_row' => $studentRow,
            // The rules behind the first two, so whatever writes the discount
            // down (see discountSentences) can name the costs it was given on.
            // The comprehensive one belongs to the student, not to the month.
            'room_rules' => $roomRow?->itemRules() ?? [],
            'student_rules' => $student->itemRules(),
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
     * invoice itself says which of the three discounts came off it, on which
     * cost, how much, and why the office gave it.
     *
     * @return array<int, string>
     */
    public static function discountSentences(array $story): array
    {
        $lines = [];
        $reasons = [];

        if (($story['room_discount'] ?? 0) > 0) {
            $lines[] = 'Room-wide discount ' . self::rulesLabel($story['room_rules'] ?? [])
                . ' = $' . number_format((float) $story['room_discount'], 2) . ' each (this month only).';
            if ($story['room_row']?->discount_note) {
                $reasons[] = 'room: ' . $story['room_row']->discount_note;
            }
        }

        if (($story['student_month_discount'] ?? 0) > 0) {
            $lines[] = 'Individual discount ' . self::rulesLabel($story['student_row']?->itemRules() ?? [])
                . ' = $' . number_format((float) $story['student_month_discount'], 2) . ' (this month only).';
            if ($story['student_row']?->discount_note) {
                $reasons[] = 'individual: ' . $story['student_row']->discount_note;
            }
        }

        if (($story['one_off_discount'] ?? 0) > 0) {
            $lines[] = 'Discount $' . number_format((float) $story['one_off_discount'], 2) . ' typed on this invoice.';
        }

        if (($story['personal_discount'] ?? 0) > 0) {
            // The student's own discount, which is the one that reaches the late
            // fees and the arrears as well.
            $lines[] = 'Comprehensive discount ' . self::rulesLabel($story['student_rules'] ?? [])
                . ' = $' . number_format((float) $story['personal_discount'], 2)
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

        // The room's other bills, when the office charged any of them: the note
        // says how they were shared out, so the fee on the invoice is clear.
        foreach (self::SHARED_FEES as $key => $item) {
            $each = (float) ($share[$key] ?? 0);

            if ($each <= 0) {
                continue;
            }

            // The typed total is carried along by roomBills(); a share that got
            // here another way falls back on the occupants' own figures.
            $total = (float) ($share[$item['total']] ?? round($each * max(1, (int) $share['occupants']), 2));

            $note .= ' ' . $item['label'] . ' $' . number_format($total, 2);
            $note .= $share['occupants'] > 1
                ? ' divided between ' . $share['occupants'] . ' = $' . number_format($each, 2) . ' each.'
                : ' - the whole amount belongs to this student.';
        }

        // Only an invoice that carries a discount gets these lines.
        foreach ($discountLines as $line) {
            $note .= ' ' . $line;
        }

        return $note;
    }
}
