/**
 * Checks the student registration, and the queue behind it, before either ships.
 *
 * Two people are involved and only one of them can see the result:
 *
 *   - a student fills in /register, and never sees a dashboard - only a
 *     "waiting for approval" screen. If the rules here disagreed with
 *     `AuthController::register`, the application would be rejected by the API
 *     after the form, with a message under a field they cannot find.
 *   - an admin works through /dashboard/approvals, and the two buttons there
 *     are the only way an account ever becomes usable.
 *
 * The form comes in three steps: the account, the studies and what the student
 * keeps at the dorm, then the identity card, the Facebook account and the
 * password. The second step follows one answer - study, work, or both - and
 * asks for the university, the major and the year only of somebody who
 * studies, leaving the workplace and the position optional for anybody who
 * works. Whatever is left blank is still asked for afterwards, so this also
 * checks that the profile and the dashboard say so.
 *
 * So this runs the real module - not a copy - and reads the pages as text:
 *
 *   1. the blank form is refused, and says which fields are missing
 *   2. a believable application passes; a short password, a mismatched
 *      confirmation and an unreadable email do not
 *   3. both sides of the identity card are files, and neither is optional; a
 *      declared vehicle needs a model and two photos, and a motorcycle a plate
 *   4. the payload mirrors `full_name` into `name`, drops the confirmation and
 *      carries the photos that belong to the application
 *   5. the page posts to /register in three steps, shows the waiting screen,
 *      and never signs anybody in
 *   6. the route, the login link, the sidebar entry and the approve/reject
 *      calls are wired, and both pages read the identity card
 *
 * Run with: npm run check:register
 */
import fs from 'node:fs';

const results = [];

function check(label, ok, detail = '') {
    results.push({ ok, label, detail });
    console.log(`${ok ? 'PASS' : 'FAIL'}  ${label}${detail ? `  (${detail})` : ''}`);
}

const root = new URL('../', import.meta.url);
const read = (path) => fs.readFileSync(new URL(path, root), 'utf8');

const {
    ageFromDob,
    emptyRegistration,
    IDENTITY_CARD_SIDES,
    registrationFieldErrors,
    registrationFormData,
    studiesAt,
    STUDY_FIELDS,
    STUDY_TYPES,
    STUDY_YEARS,
    validateRegistration,
    VEHICLE_PHOTOS,
    VEHICLE_TYPES,
    wantsVehicle,
    WORK_FIELDS,
    worksAt,
} = await import(new URL('../resources/js/utils/registration.js', import.meta.url));

/* ------------------------------------------------------------------ fixtures */

/** An application that should be accepted, with anything overridden on top. */
function validApplication(overrides = {}) {
    return {
        ...emptyRegistration(),
        full_name: 'Sok Dara',
        email: 'dara@example.com',
        phone: '012 345 678',
        date_of_birth: '2005-03-14',
        // The three a student who studies is asked for, answered.
        university: 'RUPP',
        major: 'Information Technology',
        year_of_study: 'Year 2',
        password: 'secret123',
        password_confirmation: 'secret123',
        emergency_contact_name: 'Sok Chanthou',
        emergency_contact_phone: '098 765 432',
        facebook: 'facebook.com/sok.dara',
        identity_card_number: '010 234 567',
        ...overrides,
    };
}

/** The three a student who studies is asked for, left blank. */
const blankStudies = () => ({ university: '', major: '', year_of_study: '' });

/** A photo, as a file input would hand it over. */
function photo(name) {
    return new File([new Uint8Array([0xff, 0xd8, 0xff, 0xd9])], name, { type: 'image/jpeg' });
}

/** Both sides of the identity card, as the two pickers hand them over. */
const twoSides = () => ({
    identity_card_front: photo('front.jpg'),
    identity_card_back: photo('back.jpg'),
});

/** The two photographs a declared vehicle has to bring with it. */
const twoVehiclePhotos = () => ({
    vehicle_photo_1: photo('bike-1.jpg'),
    vehicle_photo_2: photo('bike-2.jpg'),
});

/** An application that keeps a motorcycle at the dorm. */
function motorcycleApplication(overrides = {}) {
    return validApplication({
        vehicle_type: 'motorcycle',
        vehicle_plate: '1A-2345',
        vehicle_model: 'Honda Dream, black',
        ...overrides,
    });
}

const fieldsOf = (errors) => Object.keys(errors).sort();

/* --------------------------------------------------------- 1. the blank form */

check(
    'a blank form has every field the page binds to',
    [
        'full_name',
        'email',
        'phone',
        'password',
        'password_confirmation',
        'gender',
        'date_of_birth',
        'identity_card_number',
        'facebook',
    ].every((field) => field in emptyRegistration()),
    `${Object.keys(emptyRegistration()).length} fields`,
);

const blank = validateRegistration(emptyRegistration());
check('a blank application is refused', Object.keys(blank).length > 0, fieldsOf(blank).join(', '));
check('the name is required', 'full_name' in blank);
check('the identity card number is required', 'identity_card_number' in blank);
check(
    'both sides of the identity card are required',
    IDENTITY_CARD_SIDES.every((side) => side.key in blank),
    IDENTITY_CARD_SIDES.map((side) => side.key).join(', '),
);
check('the email is required', 'email' in blank);
check('the phone is required', 'phone' in blank);
check('the date of birth is required', 'date_of_birth' in blank);
check(
    'the person to call and their phone are required',
    'emergency_contact_name' in blank && 'emergency_contact_phone' in blank,
    fieldsOf(blank).join(', '),
);
check('the Facebook account is required', 'facebook' in blank);
check('the password is required', 'password' in blank);
check('a blank form does not ask for a vehicle photo', !('vehicle_photo_1' in blank));
check('a blank form declares no vehicle', !('vehicle_type' in blank) && !('vehicle_plate' in blank));

check(
    'the form carries the whole record the office keeps',
    [
        'study_type',
        'university',
        'major',
        'year_of_study',
        'workplace',
        'position',
        'vehicle_type',
        'vehicle_plate',
        'vehicle_model',
        'emergency_contact_name',
        'emergency_contact_phone',
    ].every((field) => field in emptyRegistration()),
    `${Object.keys(emptyRegistration()).length} fields`,
);

check(
    'the faculty is no longer asked for on the register',
    !('faculty' in emptyRegistration()) && !registrationFormData(validApplication(), {}).has('faculty'),
);

check("the register number stays the API's to give", !('student_id' in emptyRegistration()));

/* ------------------------------------------------------ 2. the identity card */

const valid = validateRegistration(validApplication(), twoSides());
check('a complete application passes', Object.keys(valid).length === 0, fieldsOf(valid).join(', '));

check(
    'one side of the card is not both',
    'identity_card_back' in validateRegistration(validApplication(), { identity_card_front: photo('front.jpg') }),
);
check(
    'the back alone does not stand in for the front',
    'identity_card_front' in validateRegistration(validApplication(), { identity_card_back: photo('back.jpg') }),
);
check('a photo of the student is not asked for', !('photo' in validateRegistration(validApplication(), twoSides())));
check(
    'the sides are the two fields the API validates',
    IDENTITY_CARD_SIDES.map((side) => side.key).join(',') === 'identity_card_front,identity_card_back',
);
check(
    'a number of spaces is not a number',
    'identity_card_number' in validateRegistration(validApplication({ identity_card_number: '   ' }), twoSides()),
);

/* ------------------------------------- 3. studies, vehicle and the contact */

check(
    'the study types are the ones the API accepts',
    STUDY_TYPES.map((option) => option.key).join(',') === 'study,work,work_study',
);
check(
    'the vehicle types are the ones the API accepts',
    VEHICLE_TYPES.map((option) => option.key).join(',') === 'none,motorcycle,bicycle',
);
check('the register offers six years of study', STUDY_YEARS.length === 6 && STUDY_YEARS[0] === 'Year 1');
check(
    'a made-up study type is refused',
    'study_type' in validateRegistration(validApplication({ study_type: 'nap' }), twoSides()),
);
check(
    'a made-up vehicle is refused',
    'vehicle_type' in validateRegistration(validApplication({ vehicle_type: 'car' }), twoSides()),
);
check(
    'wantsVehicle believes only a real vehicle',
    !wantsVehicle({ vehicle_type: 'none' }) &&
        wantsVehicle({ vehicle_type: 'motorcycle' }) &&
        wantsVehicle({ vehicle_type: 'bicycle' }),
);
check(
    'nobody has to keep a vehicle',
    !VEHICLE_PHOTOS.some((slot) => slot.key in validateRegistration(validApplication(), twoSides())),
);

const strippedBike = validateRegistration(motorcycleApplication({ vehicle_plate: '', vehicle_model: '' }), twoSides());
check(
    'a motorcycle must be identified',
    ['vehicle_plate', 'vehicle_model', 'vehicle_photo_1', 'vehicle_photo_2'].every((field) => field in strippedBike),
    fieldsOf(strippedBike).join(', '),
);
check(
    'a motorcycle with its plate, model and two photos passes',
    Object.keys(validateRegistration(motorcycleApplication(), { ...twoSides(), ...twoVehiclePhotos() })).length === 0,
);

const bicycle = (overrides = {}) => validApplication({ vehicle_type: 'bicycle', vehicle_model: 'City bike', ...overrides });
check(
    'a bicycle needs no plate',
    !('vehicle_plate' in validateRegistration(bicycle(), { ...twoSides(), ...twoVehiclePhotos() })),
);
check(
    'a bicycle still needs both photographs',
    VEHICLE_PHOTOS.every((slot) => slot.key in validateRegistration(bicycle(), twoSides())),
);
/* ------------------------------------- what the student said they do */

/*
| The form asks one question first - study, work, or both - and the sections
| that follow are read off the answer. These checks hold the three answers
| apart: somebody who works alone is never asked where they study, and somebody
| who studies is asked for all three of the university, the major and the year.
*/
check(
    'studiesAt() is study or both, and nothing else',
    studiesAt({ study_type: 'study' }) &&
        studiesAt({ study_type: 'work_study' }) &&
        !studiesAt({ study_type: 'work' }),
);
check(
    'worksAt() is work or both, and nothing else',
    worksAt({ study_type: 'work' }) &&
        worksAt({ study_type: 'work_study' }) &&
        !worksAt({ study_type: 'study' }),
);

const workingOnly = validApplication({ study_type: 'work' });
const workingOnlyErrors = validateRegistration(workingOnly, twoSides());

check(
    'a student who only works is asked for no university, major or year',
    STUDY_FIELDS.every((field) => !(field in workingOnlyErrors)),
    fieldsOf(workingOnlyErrors).join(', ') || 'no errors',
);
check(
    'study only has to name all three',
    STUDY_FIELDS.every(
        (field) => field in validateRegistration(validApplication({ study_type: 'study', ...blankStudies() }), twoSides()),
    ),
    fieldsOf(validateRegistration(validApplication({ study_type: 'study', ...blankStudies() }), twoSides())).join(', '),
);
check(
    'study and work has to name all three as well',
    STUDY_FIELDS.every(
        (field) =>
            field in validateRegistration(validApplication({ study_type: 'work_study', ...blankStudies() }), twoSides()),
    ),
);
check(
    'one blank among the three is still refused',
    STUDY_FIELDS.every(
        (field) => field in validateRegistration(validApplication({ [field]: '   ' }), twoSides()),
    ),
);
check(
    'the three answered are accepted',
    Object.keys(validateRegistration(validApplication(), twoSides())).length === 0,
    fieldsOf(validateRegistration(validApplication(), twoSides())).join(', ') || 'no errors',
);
check(
    'the workplace and the position are optional for anybody who works',
    ['work', 'work_study'].every((studyType) =>
        WORK_FIELDS.every(
            (field) => !(field in validateRegistration(validApplication({ study_type: studyType }), twoSides())),
        ),
    ),
);
check(
    'the person to call is not optional',
    ['emergency_contact_name', 'emergency_contact_phone'].every(
        (field) => field in validateRegistration(validApplication({ [field]: '   ' }), twoSides()),
    ),
);
check(
    'the phone number is not optional',
    'phone' in validateRegistration(validApplication({ phone: '' }), twoSides()),
);
check(
    'the Facebook account is not optional',
    'facebook' in validateRegistration(validApplication({ facebook: '  ' }), twoSides()),
);

/* ------------------------------------------------ 4. passwords and addresses */

check(
    'a five-character password is refused',
    'password' in validateRegistration(validApplication({ password: '12345', password_confirmation: '12345' }), twoSides()),
);
check(
    'a six-character password is accepted',
    !('password' in validateRegistration(validApplication({ password: '123456', password_confirmation: '123456' }), twoSides())),
);
check(
    'a mismatched confirmation is refused',
    'password_confirmation' in validateRegistration(validApplication({ password_confirmation: 'secret124' }), twoSides()),
);
check('an address without an @ is refused', 'email' in validateRegistration(validApplication({ email: 'dara.example.com' }), twoSides()));
check('an address without a domain is refused', 'email' in validateRegistration(validApplication({ email: 'dara@example' }), twoSides()));
check(
    'an ordinary address is accepted',
    !('email' in validateRegistration(validApplication({ email: 'dara.sok+1@example.co.uk' }), twoSides())),
);
check('a name of spaces is not a name', 'full_name' in validateRegistration(validApplication({ full_name: '   ' }), twoSides()));

/* -------------------------------------------------------------- 4. the dates */

check('a missing date of birth has no age', ageFromDob(null) === null);
check('nonsense in the date box has no age', ageFromDob('not-a-date') === null);
check('age counts the birthday that has happened', ageFromDob('2010-05-01', new Date('2026-05-02T00:00:00')) === 16);
check('age waits for the birthday that has not', ageFromDob('2010-05-01', new Date('2026-04-30T00:00:00')) === 15);
check('a date in the future has no age', ageFromDob('2030-01-01', new Date('2026-01-01T00:00:00')) === null);
check(
    'a date in the future is refused',
    'date_of_birth' in validateRegistration(validApplication({ date_of_birth: '2030-01-01' }), twoSides()),
);
check(
    'a believable date is accepted',
    !('date_of_birth' in validateRegistration(validApplication({ date_of_birth: '2005-03-14' }), twoSides())),
);

/* ------------------------------------------------------------ 5. the payload */

const payload = registrationFormData(validApplication(), { ...twoSides(), photo: photo('me.jpg') });

check('the payload carries the full name', payload.get('full_name') === 'Sok Dara');
check('the payload mirrors the name into `name`', payload.get('name') === 'Sok Dara');
check('the confirmation never leaves the browser', !payload.has('password_confirmation'));
check('the password travels once', payload.get('password') === 'secret123');
check('the identity card number travels', payload.get('identity_card_number') === '010 234 567');
check(
    'both sides of the card travel',
    payload.get('identity_card_front') instanceof File && payload.get('identity_card_back') instanceof File,
);
check('the photo of the student travels', payload.get('photo') instanceof File);
check('no register number travels - the API gives it', !payload.has('student_id'));
check(
    'a vehicle nobody declared sends no plate and no photos',
    ['vehicle_plate', 'vehicle_model', 'vehicle_photo_1', 'vehicle_photo_2'].every((key) => !payload.has(key)),
);
check(
    'the studies travel with the application',
    payload.has('study_type') &&
        payload.has('university') &&
        payload.has('major') &&
        payload.has('year_of_study'),
);
check(
    'a student who only works sends no university, major or year',
    STUDY_FIELDS.every(
        (field) => !registrationFormData(validApplication({ study_type: 'work' }), twoSides()).has(field),
    ),
);
check(
    'a student who only studies sends no workplace and no position',
    WORK_FIELDS.every(
        (field) => !registrationFormData(validApplication({ study_type: 'study' }), twoSides()).has(field),
    ),
);
check(
    'study and work sends both halves of the record',
    [...STUDY_FIELDS, ...WORK_FIELDS].every((field) =>
        registrationFormData(
            validApplication({ study_type: 'work_study', workplace: 'ABC Construction', position: 'Intern' }),
            twoSides(),
        ).has(field),
    ),
);
check(
    'the answer to "what you do" always travels, whatever it is',
    ['study', 'work', 'work_study'].every(
        (studyType) =>
            registrationFormData(validApplication({ study_type: studyType }), twoSides()).get('study_type') ===
            studyType,
    ),
);
check(
    'the emergency contact travels',
    payload.has('emergency_contact_name') && payload.has('emergency_contact_phone'),
);

const vehiclePayload = registrationFormData(motorcycleApplication({ university: 'RUPP' }), {
    ...twoSides(),
    ...twoVehiclePhotos(),
});
check(
    'a declared vehicle travels with its plate, its model and its photos',
    vehiclePayload.get('vehicle_plate') === '1A-2345' &&
        vehiclePayload.get('vehicle_model') === 'Honda Dream, black' &&
        vehiclePayload.get('vehicle_photo_1') instanceof File &&
        vehiclePayload.get('vehicle_photo_2') instanceof File,
);
check('what the student typed travels as typed', vehiclePayload.get('university') === 'RUPP');

const barePayload = registrationFormData(validApplication(), twoSides());
check('the photo of the student is optional', !barePayload.has('photo'));
check(
    'a blank field still travels as an empty string, never as undefined',
    registrationFormData(emptyRegistration(), twoSides()).get('facebook') === '',
);
check('an answered Facebook account travels', registrationFormData(validApplication({ facebook: 'facebook.com/dara' }), twoSides()).get('facebook') === 'facebook.com/dara');

/* --------------------------------------------------------- 6. the API's words */

check(
    'a field error is flattened to its first message',
    registrationFieldErrors({ data: { errors: { identity_card_number: ['This identity card is already on the register.'] } } })
        .identity_card_number === 'This identity card is already on the register.',
);
check(
    'a string error is kept as it is',
    registrationFieldErrors({ data: { errors: { email: 'The email has already been taken.' } } }).email ===
        'The email has already been taken.',
);
check('no errors means no errors', Object.keys(registrationFieldErrors({ data: { message: 'Nope' } })).length === 0);
check('a network failure has no field to blame', Object.keys(registrationFieldErrors(new Error('offline'))).length === 0);

/* ------------------------------------------------- 7. the pages, as they ship */

const page = read('resources/js/pages/register.vue');
const approvals = read('resources/js/pages/dashboard/approvals/index.vue');
const profile = read('resources/js/pages/dashboard/profile/index.vue');
const dashboard = read('resources/js/pages/dashboard/index.vue');
const routerSource = read('resources/js/router/index.js');
const login = read('resources/js/pages/login.vue');
const authLayout = read('resources/js/layouts/auth.vue');
const constants = read('resources/js/utils/constants.js');
const sidebar = read('resources/js/components/AppSidebarNav.vue');
const icons = read('resources/js/utils/icons.js');
const controller = read('app/Http/Controllers/Api/AuthController.php');

// Either quote style: an editor may reformat the page, and the address it posts
// to is what matters, not the character around it.
check('the page posts the application to /register', /api\.post\(["']\/register["']/.test(page));
check("the payload is the module's, not a second copy", page.includes('registrationFormData(form, files)'));
check('the photos are chosen, never typed', page.includes('type="file"'));
check('success turns the page into the waiting screen', /submitted\.value = true/.test(page) && page.includes('v-if="submitted"'));
check('the page never signs anybody in', !page.includes('setAuth'));
check('the first wrong field is brought into view', page.includes('function focusField'));
check('signing in is one link away', page.includes('to="/login"'));

[
    'full_name',
    'email',
    'phone',
    'password',
    'gender',
    'date_of_birth',
    'identity_card_number',
    'facebook',
    'study_type',
    'university',
    'major',
    'year_of_study',
    'workplace',
    'position',
    'vehicle_type',
    'vehicle_plate',
    'vehicle_model',
    'emergency_contact_name',
    'emergency_contact_phone',
].forEach((field) => check(`the form asks for ${field}`, page.includes(`form.${field}`)));

check('the form asks for no faculty', !page.includes('faculty') && !page.includes('field-faculty'));

/* The five the office cannot work without are drawn without "(optional)", and
   so are the three a student who studies is asked for. The workplace and the
   position keep their mark: nobody has to have a job to live in the dorm. The
   closing tag is written as `</label\n>`, so the pattern allows the space. */
const labelFor = (field) => {
    const found = page.match(new RegExp(`<label[^>]*for="reg-${field}"[\\s\\S]*?</label\\s*>`));

    return found ? found[0].replace(/\s+/g, ' ').trim() : '';
};

['phone', 'date_of_birth', 'emergency_contact_name', 'emergency_contact_phone', 'facebook'].forEach(
    (field) =>
        check(
            `the page marks ${field} as required`,
            Boolean(labelFor(field)) && !labelFor(field).includes('(optional)'),
            labelFor(field) || 'no label found',
        ),
);

check(
    'the studies are required, so their labels carry no optional mark',
    STUDY_FIELDS.every((field) => Boolean(labelFor(field)) && !labelFor(field).includes('(optional)')),
    STUDY_FIELDS.map((field) => labelFor(field) || 'no label found').join(' · '),
);
check(
    'the workplace and the position keep their optional mark',
    WORK_FIELDS.every((field) => labelFor(field).includes('(optional)')),
    WORK_FIELDS.map((field) => labelFor(field) || 'no label found').join(' · '),
);
check(
    'the studies are drawn only for a student who studies',
    page.includes('v-if="studiesAt(form)"') && page.includes('v-if="worksAt(form)"'),
);
check(
    'choosing what you do drops the errors of the questions that left',
    page.includes('@click="chooseStudyType(option.key)"') &&
        /function chooseStudyType\(type\)[\s\S]{0,600}STUDY_FIELDS[\s\S]{0,200}WORK_FIELDS/.test(page),
);
check(
    'the year of study is picked from the app list, not the system one',
    page.includes('<AppSelect') && !/<select[\s>]/.test(page),
    /<select[\s>]/.test(page) ? 'a native select is left on the page' : 'no native select',
);

check(
    'both sides of the card are drawn from the module',
    page.includes('v-for="side in IDENTITY_CARD_SIDES"'),
);
check('the form asks for no dorm register number', !page.includes('form.student_id'));
check(
    'the vehicle photographs and the card sides are drawn from one list each',
    page.includes('v-for="photo in VEHICLE_PHOTOS"') && page.includes('v-for="side in IDENTITY_CARD_SIDES"'),
);
check(
    'a vehicle nobody keeps hides its plate, its model and its photos',
    page.includes('wantsVehicle(form)') && page.includes('function chooseVehicle'),
);
check(
    'each section heading keeps its icon centred in a chip',
    (page.match(/class="icon-chip icon-chip-sm/g) || []).length === 3,
    `${(page.match(/class="icon-chip icon-chip-sm/g) || []).length} chips`,
);
check(
    'the password is the last thing asked for',
    page.indexOf('id="field-password"') > page.indexOf('id="field-facebook"'),
);
check(
    'the password sits on the last step, after the identity card',
    /key: ["']finish["'],[\s\S]{0,500}["']password["'],/.test(page),
);
check('the waiting screen no longer promises a second form', !page.includes('Your profile asks for the rest'));

check('the sign-in page offers the register page', /to="\/register"/.test(login));
check('the register route is for visitors', /path: adminPath\('\/register'\),[\s\S]{0,520}middleware: 'guest'/.test(routerSource));
check(
    'both pages share the one auth card',
    /path: adminPath\('\/register'\),[\s\S]{0,520}layout: 'auth'/.test(routerSource) && !authLayout.includes('wide'),
);
check('the card is contained, not a full screen', authLayout.includes('max-w-4xl') && authLayout.includes('rounded-3xl'));
check(
    'the application is asked in three steps, in order',
    (page.match(/v-show="step === \d"/g) || []).join(',') ===
        'v-show="step === 0",v-show="step === 1",v-show="step === 2"',
);
check(
    'a step will not move on while its own fields are wrong',
    page.includes('function nextStep') && page.includes('currentStep.value.fields.filter'),
);
check(
    'a wrong field opens the step that holds it',
    page.includes('steps.findIndex((item) => item.fields.includes(field))') && page.includes('await showProblem('),
);
check('the last step ends with the one primary action', page.includes('Send my application'));

check(
    'the approvals route needs a session',
    // The route table writes its addresses through adminPath() (utils/constants.js),
    // so the path is scrambled; what this holds is that the page is behind `auth`.
    /path: adminPath\('\/dashboard\/approvals'\),[\s\S]{0,220}middleware: 'auth'/.test(routerSource),
);
check('the office sees Approvals in the menu', /label: 'Approvals', to: '\/dashboard\/approvals'/.test(constants));
check('a super admin sees it too', (constants.match(/to: '\/dashboard\/approvals'/g) || []).length === 2);
check('the icon is in the map the sidebar reads', icons.includes('UserCheck,'));
check('the sidebar keeps it under Management', sidebar.includes("'/dashboard/approvals'"));
check('the queue is read from the API', approvals.includes("api.get('/students/pending')"));
check('approve and reject are one endpoint each', /api\.put\(`\/students\/\$\{entry\.id\}\/\$\{verdict\}`\)/.test(approvals));
check('rejecting asks first', approvals.includes('await confirm.ask('));
check('a decided row leaves the queue', approvals.includes('.filter((row) => row.id !== entry.id)'));
check(
    'only the office may open the page',
    approvals.includes('auth.isAdmin') && approvals.includes("navigateTo('/dashboard')"),
);
check(
    'the whole application can be read before deciding',
    approvals.includes('function application(entry)') && approvals.includes('function photos(entry)'),
);
check('a student cannot approve themselves', !page.includes('/approve'));

check(
    'the office reads the identity card the student photographed',
    approvals.includes('mediaUrl(entry.identity_card_front)') && approvals.includes('mediaUrl(entry.identity_card_back)'),
);
check('the office reads the identity card number', approvals.includes('entry.identity_card_number'));
check('the queue can be searched by identity card', /\[\s*entry\.full_name,\s*entry\.student_id,\s*entry\.identity_card_number/.test(approvals));

/* ----------------------------------- 8. the rest of the record, after approval */

check('the API generates the register number itself', controller.includes('private function nextStudentId'));
check(
    'the API validates the identity card and its two sides',
    controller.includes("'identity_card_front' => 'required|file|max:10240|photo'") &&
        controller.includes("'identity_card_back' => 'required|file|max:10240|photo'") &&
        controller.includes("'identity_card_number' => 'required|string|max:50"),
);

check(
    'the API takes the studies and the vehicle the form asks for',
    controller.includes("'study_type' => 'nullable|in:study,work,work_study'") &&
        controller.includes("'vehicle_type' => 'required|in:none,motorcycle,bicycle'") &&
        controller.includes("'vehicle_plate' => 'required_if:vehicle_type,motorcycle") &&
        controller.includes("'vehicle_photo_1' => 'required_unless:vehicle_type,none"),
);
check(
    'the API insists on the studies exactly when the student studies',
    STUDY_FIELDS.every((field) =>
        controller.includes(`'${field}' => 'required_if:study_type,study,work_study`),
    ),
    STUDY_FIELDS.map((field) => `'${field}'`).join(', '),
);
check(
    'the API leaves the workplace and the position optional',
    WORK_FIELDS.every((field) => controller.includes(`'${field}' => 'nullable|string|max:255'`)),
);

check(
    'the studies, the vehicle and the contact reach the student row',
    controller.includes("'university' => $request->university") &&
        controller.includes("'vehicle_photo_1' => $vehiclePhotos[0]") &&
        controller.includes("'emergency_contact_phone' => $request->emergency_contact_phone"),
);
check(
    'the API insists on the same five answers as the page',
    controller.includes("'phone' => 'required|string") &&
        controller.includes("'date_of_birth' => 'required|date") &&
        controller.includes("'emergency_contact_name' => 'required|string") &&
        controller.includes("'emergency_contact_phone' => 'required|string") &&
        controller.includes("'facebook' => 'required|string"),
);
check(
    'the Facebook account reaches the student row as typed',
    controller.includes("'facebook' => trim((string) $request->facebook)"),
);
check(
    'the vehicle photographs are stored beside the identity card',
    controller.includes("MediaStorage::put($request->file('vehicle_photo_1'), 'vehicles')"),
);

check(
    'the profile carries the identity card and its photos',
    profile.includes('studentForm.identity_card_number') &&
        profile.includes('IDENTITY_SLOTS') &&
        profile.includes("body.append('identity_card_front'"),
);
check('the profile carries the Facebook account', profile.includes('studentForm.facebook'));
check(
    'the profile says what is still missing',
    profile.includes('student.value?.profile_completion') && profile.includes('completion.percent'),
);
check('the profile takes the student to the first missing field', profile.includes('function fillNext'));
check(
    'the dashboard keeps asking until the profile is complete',
    dashboard.includes('completion && !completion.complete') && dashboard.includes('to="/dashboard/profile"'),
);

/* -------------------------------- 9. a photo is shown before it is uploaded */

/*
| AppAvatar and the profile page put `mediaUrl()` into an <img src>, and the
| register page hands it the picture the visitor has just picked - a file that
| exists nowhere yet but in the browser, addressed by a `blob:` URL.
|
| The bug this guards against is invisible in the markup: joining that address
| to the API origin still produces a string that looks like a URL
| (`https://.../blob:https://...#9d1f`), so nothing throws - the picture simply
| never loads, and the avatar falls back to the alt text behind it. So the body
| of mediaUrl() is lifted out of the real file and run, rather than read.
*/
const mediaUrlBody = read('resources/js/composables/useFormat.js').match(
    /function mediaUrl\(path\) \{([\s\S]*?)\n    \}/,
);

check('mediaUrl() is still a function a check can run', Boolean(mediaUrlBody));

const mediaUrl = new Function('config', 'path', mediaUrlBody?.[1] ?? "return '';");
const config = { public: { apiBase: 'https://api.gscdorm.com/api' } };

check(
    'a photo the visitor has just picked keeps its blob: address',
    mediaUrl(config, 'blob:https://gscdorm.com/9d1f-4c2a') === 'blob:https://gscdorm.com/9d1f-4c2a',
    mediaUrl(config, 'blob:https://gscdorm.com/9d1f-4c2a'),
);
check(
    'a Cloudinary address is left alone',
    mediaUrl(config, 'https://res.cloudinary.com/dormpay/image/upload/a.jpg') ===
        'https://res.cloudinary.com/dormpay/image/upload/a.jpg',
);
check(
    'a path on the API disk still gets the API origin',
    mediaUrl(config, 'storage/avatars/a.jpg') === 'https://api.gscdorm.com/storage/avatars/a.jpg' &&
        mediaUrl(config, '/storage/avatars/a.jpg') === 'https://api.gscdorm.com/storage/avatars/a.jpg',
    mediaUrl(config, '/storage/avatars/a.jpg'),
);
check('no photo at all is no address', mediaUrl(config, '') === '' && mediaUrl(config, null) === '');
check(
    'the register page shows the picked photo in the avatar',
    page.includes(':photo="preview.photo"') && page.includes('preview[key] = URL.createObjectURL(file)'),
);
check(
    'and an iPhone photo is converted first, so the box is never blank',
    page.includes('readablePhoto(file)') &&
        page.includes('files[key] = ready.file') &&
        page.includes('preparing[photo.key]') &&
        page.includes('unreadable[side.key]'),
    'a HEIC is a WebP by the time it is previewed and by the time it is sent',
);
check(
    'the profile page converts the same way, before it previews or saves',
    profile.includes("import { readablePhoto } from '~/utils/heic'") &&
        profile.includes('const ready = await readablePhoto(file)') &&
        profile.includes('remember(ready.file)'),
);
check(
    'the profile page shows a picked photo before it is saved',
    profile.includes('const avatarPhoto = computed(() => previews.photo || form.photo)') &&
        profile.includes("return pickInto('photo', file || null)"),
);
check(
    'a picked identity card or vehicle photo is shown too',
    profile.includes('previews[slot.key] || mediaUrl(student?.[slot.key])'),
);
check(
    'the addresses of the previews are released when the page goes',
    profile.includes('onBeforeUnmount(clearPreviews)') && profile.includes('URL.revokeObjectURL(previews[key])'),
);

const failed = results.filter((entry) => !entry.ok);

console.log(`\n${results.length - failed.length}/${results.length} passed`);

if (failed.length) process.exit(1);
