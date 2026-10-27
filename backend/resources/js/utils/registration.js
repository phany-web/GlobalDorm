/*
|--------------------------------------------------------------------------
| A student's own registration
|--------------------------------------------------------------------------
| The form on /register asks for the whole record in three steps: the account,
| the studies and what the student keeps at the dorm, and finally the identity
| card, the Facebook account and the password. Four of the fields are
| photographs, so the application is sent as multipart.
|
| The rules live here rather than in the page so they can be read (and tested)
| without a browser: see scripts/check-register.mjs. The field names are the
| ones `AuthController::register` validates, so what this file refuses is what
| the API would have refused anyway - the visitor just finds out before the
| round trip. `password_confirmation` is the one exception: it is believed
| here, checked once, and never sent, because the API has no use for it.
*/

const EMAIL = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

/** A blank application, in the shape the page binds to. */
export function emptyRegistration() {
    return {
        // 1. The account
        full_name: '',
        email: '',
        phone: '',
        gender: 'male',
        date_of_birth: '',

        // 2. Studies, work, vehicle and the person to call
        study_type: 'study',
        university: '',
        faculty: '',
        major: '',
        year_of_study: '',
        workplace: '',
        position: '',
        vehicle_type: 'none',
        vehicle_plate: '',
        vehicle_model: '',
        emergency_contact_name: '',
        emergency_contact_phone: '',

        // 3. The identity card, Facebook and the password
        identity_card_number: '',
        facebook: '',
        password: '',
        password_confirmation: '',
    };
}

/**
 * The two sides of the identity card.
 *
 * One list, so the form, the payload and the checks all agree on the order,
 * the labels and the field names the API validates.
 */
export const IDENTITY_CARD_SIDES = [
    { key: 'identity_card_front', label: 'Front side', hint: 'The side with your photograph' },
    { key: 'identity_card_back', label: 'Back side', hint: 'The side with the number and the stamps' },
];

/** The two pictures the gate keeps of a motorcycle or a bicycle. */
export const VEHICLE_PHOTOS = [
    { key: 'vehicle_photo_1', label: 'First photo', hint: 'The whole vehicle, plate readable' },
    { key: 'vehicle_photo_2', label: 'Second photo', hint: 'Another angle, next to its parking spot' },
];

/** What the student does all day - the office files study and work apart. */
export const STUDY_TYPES = [
    { key: 'study', label: 'Study only' },
    { key: 'work', label: 'Work only' },
    { key: 'work_study', label: 'Study & work' },
];

export const VEHICLE_TYPES = [
    { key: 'none', label: 'None' },
    { key: 'motorcycle', label: 'Motorcycle' },
    { key: 'bicycle', label: 'Bicycle' },
];

/** Study years, as the register writes them. */
export const STUDY_YEARS = ['Year 1', 'Year 2', 'Year 3', 'Year 4', 'Year 5', 'Year 6'];

/** True when the application has a vehicle to photograph and to plate. */
export function wantsVehicle(form) {
    return form.vehicle_type === 'motorcycle' || form.vehicle_type === 'bicycle';
}

/**
 * How old somebody is, in whole years.
 *
 * `null` means "this date is not believable": unreadable, in the future, or
 * older than the dorm has ever housed.
 */
export function ageFromDob(dateOfBirth, today = new Date()) {
    if (!dateOfBirth) return null;

    const dob = new Date(`${String(dateOfBirth).slice(0, 10)}T00:00:00`);
    if (Number.isNaN(dob.getTime())) return null;

    let age = today.getFullYear() - dob.getFullYear();
    const months = today.getMonth() - dob.getMonth();
    if (months < 0 || (months === 0 && today.getDate() < dob.getDate())) age -= 1;

    return age >= 0 && age < 130 ? age : null;
}

/**
 * Everything wrong with the application, keyed by field.
 *
 * An empty object means it is ready to send. Only what the API insists on is
 * insisted on here: the account with its phone number and date of birth, the
 * person to call and their phone, the identity card and its two photographs,
 * the Facebook account, the password, and - once a vehicle is declared - its
 * plate, its model and its two photographs. The studies and the workplace may
 * still be left blank and answered from the profile page.
 */
export function validateRegistration(form, files = {}) {
    const errors = {};

    // 1. The account
    if (!String(form.full_name ?? '').trim()) {
        errors.full_name = 'Enter your full name, as it is written on your identity card.';
    }

    const email = String(form.email ?? '').trim();
    if (!email) errors.email = 'Enter your email address.';
    else if (!EMAIL.test(email)) errors.email = 'That does not look like an email address.';

    // The office calls this number when something happens at the dorm, so it is
    // asked for here rather than left for the profile page.
    if (!String(form.phone ?? '').trim()) {
        errors.phone = 'Enter a phone number the office can call.';
    }

    if (String(form.password ?? '').length < 6) {
        errors.password = 'Use at least 6 characters.';
    }

    if (String(form.password ?? '') !== String(form.password_confirmation ?? '')) {
        errors.password_confirmation = 'The two passwords do not match.';
    }

    // Required, and a date that cannot be true is still worth naming: the age
    // the office reads on the register comes from here.
    if (!String(form.date_of_birth ?? '').trim()) {
        errors.date_of_birth = 'Enter your date of birth.';
    } else if (ageFromDob(form.date_of_birth) === null) {
        errors.date_of_birth = 'Check this date: it must be in the past.';
    }

    if (form.gender !== 'male' && form.gender !== 'female') {
        errors.gender = 'Choose male or female.';
    }

    // 2. Studies and what the student keeps here
    if (!STUDY_TYPES.some((option) => option.key === form.study_type)) {
        errors.study_type = 'Say whether you study, work, or both.';
    }

    if (!VEHICLE_TYPES.some((option) => option.key === form.vehicle_type)) {
        errors.vehicle_type = 'Choose none, motorcycle or bicycle.';
    }

    // A declared vehicle has to be identifiable at the gate: a plate, a model
    // and two pictures, exactly what the API asks for.
    if (wantsVehicle(form)) {
        if (form.vehicle_type === 'motorcycle' && !String(form.vehicle_plate ?? '').trim()) {
            errors.vehicle_plate = 'A motorcycle at the gate needs its plate number.';
        }

        if (!String(form.vehicle_model ?? '').trim()) {
            errors.vehicle_model = 'Say what you ride, for example Honda Dream.';
        }

        VEHICLE_PHOTOS.forEach((photo) => {
            if (!files[photo.key]) errors[photo.key] = `Add the ${photo.label.toLowerCase()} of your vehicle.`;
        });
    }

    // Somebody to call when the student cannot be reached. A name without a
    // number is not an answer, so both halves are asked for.
    if (!String(form.emergency_contact_name ?? '').trim()) {
        errors.emergency_contact_name = 'Say who we should call in an emergency.';
    }

    if (!String(form.emergency_contact_phone ?? '').trim()) {
        errors.emergency_contact_phone = 'Enter the phone number of the person to call.';
    }

    // 3. The identity card, Facebook and the password
    if (!String(form.identity_card_number ?? '').trim()) {
        errors.identity_card_number = 'Enter the number printed on your identity card.';
    }

    // Photographed, not typed: the office has to see the card the number
    // belongs to before it lets the account in.
    IDENTITY_CARD_SIDES.forEach((side) => {
        if (!files[side.key]) errors[side.key] = `Add a photo of the ${side.label.toLowerCase()} of your card.`;
    });

    // The account the office writes to when the phone does not answer.
    if (!String(form.facebook ?? '').trim()) {
        errors.facebook = 'Enter the Facebook account the office can reach you on.';
    }

    return errors;
}

/**
 * The application as the API wants it: multipart, because of the photos.
 *
 * `name` is duplicated from `full_name` on purpose - it is the login name the
 * office sees in the account list, and nobody types it twice.
 */
export function registrationFormData(form, files = {}) {
    const body = new FormData();
    const withVehicle = wantsVehicle(form);

    Object.entries(form).forEach(([key, value]) => {
        if (key === 'password_confirmation') return;

        // Do not send the plate of a bicycle, or leftovers of a vehicle the
        // student unselected: the API would keep them.
        if (!withVehicle && ['vehicle_plate', 'vehicle_model'].includes(key)) return;

        body.append(key, value ?? '');
    });

    body.append('name', String(form.full_name ?? '').trim());

    if (files.photo) body.append('photo', files.photo);

    IDENTITY_CARD_SIDES.forEach((side) => {
        if (files[side.key]) body.append(side.key, files[side.key]);
    });

    if (withVehicle) {
        VEHICLE_PHOTOS.forEach((photo) => {
            if (files[photo.key]) body.append(photo.key, files[photo.key]);
        });
    }

    return body;
}

/**
 * Laravel's `errors: { field: ['first message'] }`, flattened.
 *
 * The same keys as above, so a message that only the server knows about
 * (an identity card already on the register, say) lands under the right input
 * instead of in a banner at the top of the page.
 */
export function registrationFieldErrors(error) {
    const data = error?.data ?? error?.response?._data ?? null;
    const source = data?.errors;
    const errors = {};

    if (!source || typeof source !== 'object') return errors;

    Object.entries(source).forEach(([field, messages]) => {
        const first = Array.isArray(messages) ? messages[0] : messages;
        if (typeof first === 'string' && first) errors[field] = first;
    });

    return errors;
}
