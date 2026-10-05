export const ROLES = { ADMIN: 'admin', LEADER: 'leader', STUDENT: 'student' };
export const DEFAULT_KHR_RATE = 4100;
export const TIMEZONE = 'Asia/Phnom_Penh';
export const PAYMENT_METHODS = [
  { value: 'aba', label: 'ABA Bank' },
  { value: 'wing', label: 'Wing' },
  { value: 'piay', label: 'Piay Pay' },
  { value: 'cash', label: 'Cash' },
  { value: 'bank_transfer', label: 'Bank Transfer' },
  { value: 'credit_card', label: 'Credit Card' },
];

/**
 * ABA PayWay colours from the merchant guidelines: Deep Blue #005E7B,
 * Red #E1232E, White, and the #697386 grey for helper/description text.
 */
export const PAYWAY_COLOURS = {
  blue: '#005E7B',
  red: '#E1232E',
  white: '#FFFFFF',
  helper: '#697386',
};

/**
 * The QR code a student scans while paying.
 *
 * Keys are PAYMENT_METHODS values, so only the methods listed here show a QR
 * panel in the payment sheet - add `wing` or `piay` the same way once you have
 * their codes.
 *
 * `image` is served straight from Laravel's public/ folder; the ABA KHQR that
 * ships with the app lives at `backend/public/payway/qrcode.png`. It may also be
 * an absolute URL (https://...) if the file lives somewhere else. When the image
 * is missing the panel says so instead of showing a broken picture.
 *
 * `accountName` is printed under the code. Leave it empty to use the dorm name
 * from the admin settings instead.
 */
export const PAYMENT_QR = {
  aba: { image: '/payway/qrcode.png', accountName: '', bakong: true, logo: '/payway/bakong.png' },
};

/**
 * Brand marks for the payment option cards (PayWay guidelines section 3).
 *
 * A method listed here shows this badge instead of the generic icon. Drop a real
 * logo in `public/payway/` (300x300, JPG/PNG, max 3 MB) and set `logo` to its
 * URL - the card then shows the file, at a minimum height of 20px inside a 10px
 * clear space.
 */
export const PAYWAY_BRANDS = {
  aba: { badge: 'KHQR', logo: '', colour: 'blue', accent: 'red' },
};

/**
 * The "We accept:" row (guidelines section 4): 10px clear space around every
 * logo, 4px between them, labels in #697386. A brand without a `logo` file is
 * shown as a name chip, so filling these in later needs no code change.
 */
export const PAYWAY_ACCEPTED = [
  { label: 'ABA KHQR', logo: '', colour: 'blue' },
  { label: 'Visa', logo: '' },
  { label: 'Mastercard', logo: '' },
  { label: 'UnionPay', logo: '' },
  { label: 'JCB', logo: '' },
  { label: 'Alipay', logo: '' },
  { label: 'WeChat Pay', logo: '' },
];

/**
 * The merchant logo shown on the checkout and on the payment receipt
 * (guidelines section 6): 300x300, rendered at least 40px high. Set this to
 * '/payway/logo.png' once the file exists - empty simply hides it.
 */
export const PAYWAY_MERCHANT_LOGO = '';

/**
 * The brand mark shown across the app: the auth pages, the sidebar and the
 * invoice letterhead. It is served straight from Laravel's public/ folder, so
 * replacing the file - or pointing this at another path - swaps the logo
 * everywhere at once.
 */
export const APP_LOGO = '/Logo/GlobalLogo.png';
