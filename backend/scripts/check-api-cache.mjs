/**
 * Checks that the dashboard asks the API once per question, before anything ships.
 *
 * The problem this exists for: pages were asking for the same thing more than
 * once - two components mounting together each wanted the settings, a tab was
 * filled in before anybody clicked it, a page remounted by a route change asked
 * again while its first request was still in the air - and a phone on a slow
 * connection paid for every one of them.
 *
 * `useApi()` now shares a request that is already in flight, can remember an
 * answer for a short while when the caller asks for it (`cacheFor`), and forgets
 * everything the moment anything writes. The real functions are lifted straight
 * out of `resources/js/composables/useApi.js` (no copies, so this cannot drift)
 * and handed a fake `$fetch` that counts what leaves the browser:
 *
 *   1. two callers asking the same thing make one request, and both get the answer
 *   2. the same question written in a different order is the same question
 *   3. `cacheFor` answers from memory, hands out copies, and expires
 *   4. a read without `cacheFor` is asked every time
 *   5. a write forgets what was remembered
 *   6. a different signed-in person is a different question
 *   7. a failed read is neither remembered nor left in flight
 *   8. writes are never merged, and every request carries the bearer token
 *
 * Run with: npm run check:api
 */
import fs from 'node:fs';

const file = new URL('../resources/js/composables/useApi.js', import.meta.url);
const source = fs.readFileSync(file, 'utf8');

// The module exactly as it is, minus the three things only a bundler answers:
// the `~` import, `export`, and `import.meta.client` / `.server`.
const body = source
    .replace(/^import .*$/gm, '')
    .replace(/^export (function|const|let)/gm, '$1')
    .replace(/import\.meta\.server/g, 'false')
    .replace(/import\.meta\.client/g, 'true');

/** A clock the test can move, so `cacheFor` can be watched expiring. */
const clock = { now: 1000000 };
function FakeDate() {}
FakeDate.now = () => clock.now;

/**
 * A fresh module instance with a counting `$fetch`.
 *
 * `token` is an object so a test can sign somebody else in between two calls.
 */
function makeApi(token = { value: 'token-a' }) {
    const calls = [];
    let responder = () => Promise.resolve({ ok: true });

    const fakeFetch = (path, options = {}) => {
        calls.push({ path, options });
        return responder(path, options);
    };

    const module = new Function(
        'STORAGE', 'useRuntimeConfig', 'useAuthStore', 'navigateTo', '$fetch', 'localStorage', 'Date',
        `${body}
        return { useApi, forgetApiAnswers, authToken };`,
    )(
        { token: 'dormpay-token', currency: 'dormpay-currency', redirect: 'dormpay-redirect' },
        () => ({ public: { apiBase: 'https://api.test/api' } }),
        () => ({ clear() {} }),
        async () => {},
        fakeFetch,
        { getItem: () => token.value, setItem() {}, removeItem() {} },
        FakeDate,
    );

    return {
        ...module,
        calls,
        token,
        answer: (value) => {
            responder = () => Promise.resolve(value);
        },
        fail: (error) => {
            responder = () => Promise.reject(error);
        },
        /** Hold the next answer open, so two callers overlap. */
        holdOpen: () => {
            let release;
            responder = () => new Promise((resolve) => {
                release = resolve;
            });
            return (value) => {
                release(value);
                return settle();
            };
        },
    };
}

const results = [];
const check = (name, ok, extra = '') => {
    results.push({ name, ok });
    console.log(`${ok ? 'PASS' : 'FAIL'}  ${name}${extra ? '  -> ' + extra : ''}`);
};

const settle = () => new Promise((resolve) => setImmediate(resolve));

// 1 + 2. One question in flight, asked twice.
{
    const api = makeApi();
    const release = api.holdOpen();

    const first = api.useApi().get('/bills');
    const second = api.useApi().get('/bills');
    const third = api.useApi().get('/bills');

    await settle();
    const counted = api.calls.length;
    const [a, b, c] = await Promise.all([first, second, third, release([{ id: 7 }])]);

    check('two callers asking the same thing make one request', counted === 1, `${counted} request(s)`);
    check('...and both are given the same answer', a?.[0]?.id === 7 && b?.[0]?.id === 7 && c?.[0]?.id === 7);

    // The same query, written in the other order, is the same question.
    const api2 = makeApi();
    const release2 = api2.holdOpen();
    const one = api2.useApi().get('/students', { query: { page: 2, role: 'student' } });
    const two = api2.useApi().get('/students', { query: { role: 'student', page: 2 } });
    await settle();
    const counted2 = api2.calls.length;
    await Promise.all([one, two, release2([])]);
    check('the same query in another order is the same question', counted2 === 1, `${counted2} request(s)`);
}

// 3. `cacheFor`.
{
    const api = makeApi();
    api.answer({ dorm_name: 'DormPay', khr_exchange_rate: 4100 });

    const first = await api.useApi().get('/app-settings', { cacheFor: 60000 });
    first.dorm_name = 'Changed by a caller';

    const second = await api.useApi().get('/app-settings', { cacheFor: 60000 });
    check('a read that asked for cacheFor is answered from memory', api.calls.length === 1, `${api.calls.length} request(s)`);
    check('...with a copy a caller cannot change for the next one', second.dorm_name === 'DormPay', `got ${second.dorm_name}`);

    clock.now += 60001;
    await api.useApi().get('/app-settings', { cacheFor: 60000 });
    check('...and it is asked again once it is older than cacheFor', api.calls.length === 2, `${api.calls.length} request(s)`);
}

// 4. No `cacheFor`, no memory: a bell or a list must be current.
{
    const api = makeApi();
    api.answer({ unread_count: 0 });
    await api.useApi().get('/notifications/unread-count');
    await api.useApi().get('/notifications/unread-count');
    check('a read without cacheFor is asked every time', api.calls.length === 2, `${api.calls.length} request(s)`);
}

// 5. A write forgets.
{
    const api = makeApi();
    api.answer({ dorm_name: 'DormPay' });
    await api.useApi().get('/app-settings', { cacheFor: 60000 });
    await api.useApi().post('/settings', { dorm_name: 'New name' });
    await api.useApi().get('/app-settings', { cacheFor: 60000 });
    check('a write forgets what was remembered', api.calls.length === 3, `${api.calls.length} request(s)`);
}

// 6. The token is part of the key.
{
    const token = { value: 'token-a' };
    const api = makeApi(token);
    api.answer({ user: { id: 1 } });
    await api.useApi().get('/me', { cacheFor: 60000 });
    token.value = 'token-b';
    await api.useApi().get('/me', { cacheFor: 60000 });
    check('a different signed-in person is a different question', api.calls.length === 2, `${api.calls.length} request(s)`);

    const beforeSignOut = api.calls.length;
    api.forgetApiAnswers();
    await api.useApi().get('/me', { cacheFor: 60000 });
    check('signing out forgets everything', api.calls.length === beforeSignOut + 1, `${api.calls.length} request(s)`);
}

// 7. A failure is not an answer.
{
    const api = makeApi();
    api.fail(Object.assign(new Error('server said no'), { status: 500 }));

    await api.useApi().get('/bills', { cacheFor: 60000 }).catch(() => {});
    await api.useApi().get('/bills', { cacheFor: 60000 }).catch(() => {});
    check('a failed read is neither remembered nor left in flight', api.calls.length === 2, `${api.calls.length} request(s)`);

    api.answer([{ id: 1 }]);
    const recovered = await api.useApi().get('/bills', { cacheFor: 60000 });
    check('...and the next read still reaches the API', api.calls.length === 3 && recovered[0].id === 1);
}

// 8. Writes are never merged, and the token still travels.
{
    const api = makeApi();
    api.answer({ ok: true });
    await Promise.all([
        api.useApi().post('/bills', { amount: 1 }),
        api.useApi().post('/bills', { amount: 1 }),
    ]);
    check('two writes are two requests', api.calls.length === 2, `${api.calls.length} request(s)`);
    check(
        'every request still carries the bearer token',
        api.calls.every((call) => call.options.headers.Authorization === 'Bearer token-a'),
    );
    check(
        'and the API base URL still comes from the runtime config',
        api.calls.every((call) => call.options.baseURL === 'https://api.test/api'),
    );
}

const failed = results.filter((r) => !r.ok);
console.log(`\n${results.length - failed.length}/${results.length} passed`);
if (failed.length) process.exit(1);
