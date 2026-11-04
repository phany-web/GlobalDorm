/*
|--------------------------------------------------------------------------
| Dates
|--------------------------------------------------------------------------
| One question a page asks about a date, and that a guard can check without a
| browser: which month of the year is this calendar day in?
|
| `new Date('2005-03-01')` is midnight UTC. West of Greenwich that is still 28
| February, so a resident born on the 1st would fall out of "March" there - and
| a birthday list that quietly loses people is worse than no list at all. The
| month is therefore taken off the written date, and any other spelling goes
| through a date built at local midnight, which no clock can push across a
| month boundary.
*/

/**
 * '2005-03-14' -> '03'. Anything unreadable -> ''.
 *
 * Two digits, because that is what the filters compare against and what a
 * `<input type="month">` hands back.
 */
export function monthOfDate(value) {
    const written = /^(\d{4})-(\d{1,2})(?:-|$)/.exec(String(value ?? '').trim());

    if (written) {
        const month = Number(written[2]);

        return month >= 1 && month <= 12 ? String(month).padStart(2, '0') : '';
    }

    const parsed = new Date(`${String(value ?? '').slice(0, 10)}T00:00:00`);

    return Number.isNaN(parsed.getTime()) ? '' : String(parsed.getMonth() + 1).padStart(2, '0');
}
