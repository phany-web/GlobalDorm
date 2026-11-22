# Bakong KHQR — API reference & payment flow

GSCDorm lets a student settle a bill with **KHQR**, the National Bank of Cambodia
payment standard, from any Cambodian banking app (ABA, Wing, ACLEDA, Bakong,
Sathapana …), or with cash at the desk.

This document is the single reference for the KHQR side:

* the NBC **Bakong Open API** calls we make and what they answer;
* the **EMVCo/KHQR payload** we build and what every tag means;
* the **five HTTP endpoints** our SPA talks to;
* the **step-by-step frontend flow**, including how the sheet notices the money
  landed and the receipt it then hands the payer as a downloadable PDF or image.

Everything here was verified against the live API (`https://api-bakong.nbc.gov.kh`,
account `phany_nang@bkrt`): config, health, QR generation, a "not paid yet" check
and a round-trip decode.

## Where the code lives

| Layer | File |
| --- | --- |
| KHQR payload builder + Bakong Open API client | `backend/app/Services/BakongService.php` |
| Our HTTP API (5 endpoints) | `backend/app/Http/Controllers/Api/BakongController.php` |
| Routes (`/api/bakong/*`, behind `auth:sanctum`) | `backend/routes/api.php` |
| Booking a payment (shared with cash / manual) | `backend/app/Services/PaymentRecorder.php` |
| Payment sheet UI (the KHQR step is just the code + a self-running check) | `backend/resources/js/components/PaySheet.vue` |
| Older NBC stand card (no longer mounted by the sheet, kept for reuse) | `backend/resources/js/components/AppKhqrLabel.vue` |
| Credentials & config | `backend/config/services.php` → `bakong`, values in `backend/.env` |
| 90-day token renewal | `backend/app/Console/Commands/RenewBakongToken.php` |

---

## 1. How a KHQR payment works

A KHQR code is **plain text**: EMVCo TLV fields (a 2-digit tag, a 2-digit length,
the value) ending in a CRC16 checksum. On top of EMVCo, Bakong adds tag `29`
(individual account) or `30` (corporate merchant) and tag `99` (timestamps).

Two consequences shape the whole design:

1. **The server can build the code without asking anybody.** No "create QR" API
   call is needed — `BakongService::buildQr()` assembles the string and its CRC.
   Bakong is only called for the *deeplink* (optional, cosmetic) and for the
   *"has it been paid?"* question.
2. **`md5(payload)` is the handle.** Bakong indexes a paid code by its md5, so
   the browser only needs to send that 32-char hash back. No webhooks, no public
   callback URL, no polling of Bakong from a queue worker.

```mermaid
sequenceDiagram
    autonumber
    participant S as Student (browser)
    participant A as GSCDorm API
    participant B as Bakong Open API

    S->>A: POST /api/bakong/khqr {bill_id, amount, currency}
    A->>A: build EMVCo payload + CRC16, md5(payload)
    A->>B: POST /v1/generate_deeplink_by_qr
    B-->>A: {shortLink}
    A-->>S: {qr, md5, deeplink, amount, expires_at}

    loop every 5 s (1.5 s first, backing off to 30 s): the sheet presses its own "Check now" button
        S->>A: POST /api/bakong/check {md5, bill_id, amount}
        A->>B: POST /v1/check_transaction_by_md5
        B-->>A: responseCode 0 + transaction, or 1 = not found yet
        alt Bakong says paid
            A->>A: PaymentRecorder::record() — booked exactly once
            A-->>S: {paid: true, payment: {...}}
        else not yet
            A-->>S: {paid: false, response_code: 1} (or limited: true - see §5.4)
        end
    end

    S->>S: toast "Payment Received!", sheet closes, register reloads
```

The student's phone never talks to GSCDorm: it scans the code, the banking app
sends the money to the Bakong account in the payload, and Bakong remembers the
transaction under the code's md5. That is the entire integration.

## 2. Configuration

All values live in `backend/.env` and are read through `config/services.php`:

| Variable | Default | Meaning |
| --- | --- | --- |
| `BAKONG_API_URL` | `https://api-bakong.nbc.gov.kh` | Live API. Sandbox is `https://sit-api-bakong.nbc.gov.kh` |
| `BAKONG_TOKENS` | *(none)* | Several bearer tokens, comma separated, tried in order (see *Key rotation* below) |
| `BAKONG_TOKEN` | *(none)* | A single bearer token, **valid 90 days**; appended to `BAKONG_TOKENS` if set |
| `BAKONG_KEY_COOLDOWN_MINUTES` | `60` | How long a refused key is skipped before it is tried again |
| `BAKONG_ACCOUNT_ID` | *(none)* | The receiving Bakong account, e.g. `phany_nang@bkrt` |
| `BAKONG_ACCOUNT_NAME` | `APP_NAME` | Printed on the QR (tag 59), max 25 chars |
| `BAKONG_MERCHANT_CITY` | `Phnom Penh` | Tag 60, max 15 chars |
| `BAKONG_QR_EXPIRE_MINUTES` | `15` | Lifetime written into tag 99 |
| `BAKONG_CA_BUNDLE` | `storage/app/cacert.pem` | TLS store for Windows PHP builds without one |
| `BAKONG_VERIFY_SSL` | `true` | Set `false` **only** on a local machine that cannot get a CA bundle |

### Key rotation

Each token has its own daily request limit (100 calls). Every API call goes
through `BakongService::send()`, which tries the keys in order:

* A key Bakong refuses — "Daily request limit … exceeded", HTTP 429, or
  401/403 (expired / revoked) — is put in the cache as cooling down for
  `BAKONG_KEY_COOLDOWN_MINUTES`, and **the same call is repeated with the next
  key**. The payer never notices.
* Cooling and expired keys (read from the JWT `exp`) are skipped without a request.
* Only when every key is refused does the caller see the limit, so
  `limited: true` still means "nothing more can be checked right now".
* A network error is thrown, not rotated — another key would not help.

`GET /api/bakong/health` returns a `keys` list (available, reason, retry_at,
expires_at per key) read from the cache, without spending requests.
`php artisan bakong:renew-token` renews every key and swaps each in `.env` in place.

`BakongService::isConfigured()` is simply "at least one token **and** an account id".
When it is false, `POST /api/bakong/khqr` answers `503 Bakong is not configured yet`
and the sheet falls back to cash.

> **The token is a secret.** It sits in `.env` (never in git) and authenticates
> every call. Each token lasts 90 days; when the API starts answering
> `Unauthorized`, run:
>
> ```bash
> php artisan bakong:renew-token
> ```
>
> That command calls `/v1/renew_token`, rewrites `BAKONG_TOKEN=` in `.env` and
> clears the config cache. It fails loudly if Bakong refuses.

Two endpoints let you check the wiring **without touching a bill**:

```bash
curl -s -H "Authorization: Bearer <sanctum-token>" -H "Accept: application/json" \
  http://127.0.0.1:8000/api/bakong/config
# {"configured":true,"account_id":"phany_nang@bkrt","account_name":"Global Student Centre","city":"Phnom Penh","expire_minutes":15}

curl -s -H "Authorization: Bearer <sanctum-token>" -H "Accept: application/json" \
  http://127.0.0.1:8000/api/bakong/health
# {"configured":true,"reachable":true,"authenticated":true,"response_code":1,
#  "message":"Transaction could not be found. Please check and try again.",
#  "latency_ms":667,"api_url":"https://api-bakong.nbc.gov.kh"}
```

`authenticated: true` is the important part: the token was accepted.

---

## 3. The Bakong Open API calls we make

Base URL from `BAKONG_API_URL`, authentication `Authorization: Bearer $BAKONG_TOKEN`,
`Accept: application/json`, 15 s timeout, TLS verified through the CA bundle when
one exists. Four calls in total:

### 3.1 `POST /v1/check_transaction_by_md5` — did this code get paid?

```http
POST /v1/check_transaction_by_md5
{ "md5": "a97f9e9bd9ee79e6ba68f288e310fec8" }
```

Not paid yet (the normal answer while the sheet is open):

```json
{ "responseCode": 1, "responseMessage": "Transaction could not be found. Please check and try again.", "data": null }
```

Paid:

```json
{
  "responseCode": 0,
  "responseMessage": "Success",
  "data": {
    "hash": "b026283c9a4d4f0e9a2c...",
    "fromAccountId": "012345678@aba",
    "toAccountId": "phany_nang@bkrt",
    "currency": "USD",
    "amount": 12.5,
    "description": "BILL-OCT2026-0009",
    "createdDate": "2026-10-25T18:09:41Z"
  }
}
```

`BakongService::isPaid()` is exactly `responseCode === 0 && data` — nothing else
counts as money received.

### 3.2 `POST /v1/check_transaction_by_short_hash` — the receipt on the phone

Bank apps show a short hash (e.g. `b026283c`) on the transfer receipt. That path
needs the amount and currency as well:

```http
POST /v1/check_transaction_by_short_hash
{ "hash": "b026283c", "amount": 12.5, "currency": "USD" }
```

Same envelope as 3.1. Used when the student pastes a hash into the sheet's
"Verify" box, and tried **before** the md5 in `POST /api/bakong/check`.

### 3.3 `POST /v1/generate_deeplink_by_qr` — a tap-to-open link

```http
POST /v1/generate_deeplink_by_qr
{ "qr": "00020101021229..." }
```

```json
{ "responseCode": 0, "responseMessage": "Success", "data": { "shortLink": "https://bakong-deeplink.nbc.gov.kh/bakong/PtGCfvs39hv8CeaqB" } }
```

Not used by the sheet any more (the KHQR step shows the code only), but still
returned by `POST /api/bakong/khqr` for any client that wants a tap-to-open link.
If Bakong refuses, `deeplink` is `null` and the QR is still perfectly scannable —
the call is logged as a warning, never fatal.

### 3.4 `GET /v1/renew_token`

```json
{ "responseCode": 0, "responseMessage": "Success", "data": { "token": "eyJhbGciOi..." } }
```

Called by `php artisan bakong:renew-token` only.

### Response codes you will actually see

| `responseCode` | Meaning | What we do |
| --- | --- | --- |
| `0` | Success, `data` holds the transaction | Book the payment |
| `1` | Transaction could not be found | Answer `paid: false`, keep polling |
| `401` / `"Unauthorized"` | Token expired (90 days) | Log it, answer `paid: false`; run `bakong:renew-token` |
| `-1` (ours) | No answer: network error, TLS failure, bad JSON | Same as "not yet" — the poll never crashes the sheet |

`-1` is a GSCDorm sentinel: `BakongService` never throws at the caller, it wraps
every failure into `{responseCode: -1, responseMessage: <reason>, data: null}`.

---

## 4. The KHQR payload we build

`BakongService::buildQr($amount, $currency, $billNumber, $note, $options)` returns
`{qr, md5, amount, currency, account_id, account_name, is_dynamic, created_at, expires_at}`.

A real payload from `buildQr(12.5, 'USD', 'BILL-OCT2026-0009')` — 175 characters,
one tag per line (`tag length value`; lengths are the 2-digit counts from the
string itself, the timestamp digits are shown as placeholders):

```
000201                                      tag 00, len 02, "01"
010212                                      tag 01, len 02, "12"  → dynamic
2919 0015 phany_nang@bkrt                   tag 29, len 19 → sub 00, len 15 = account
5204 5999                                   tag 52, len 04 = MCC
5303 840                                    tag 53, len 03 = USD
5405 12.50                                  tag 54, len 05 = amount
5802 KH                                     tag 58, len 02 = Cambodia
5921 Global Student Centre                  tag 59, len 21 = merchant (max 25)
6010 Phnom Penh                             tag 60, len 10 = city (max 15)
6221 0117 BILL-OCT2026-0009                 tag 62, len 21 → sub 01, len 17 = bill no.
9934 0013 <created-ms> 0113 <expires-ms>    tag 99, len 34 → sub 00 / sub 01 (13-digit ms)
6304 047F                                   tag 63, len 04 = CRC16 of everything before it
```

When a note is passed (`POST /api/bakong/khqr` sends the student's name), tag 62
gains sub-tag `08` — purpose of transaction, ≤25 chars — and its length grows to
match (`6221` → e.g. `6231`). Everything else stays identical.

| Tag | Meaning | What we write |
| --- | --- | --- |
| `00` | Payload format indicator | `01` |
| `01` | Point of initiation | `11` = static (amount left open), `12` = dynamic (amount fixed) |
| `29` | Individual / solo merchant | sub `00` = Bakong account id, sub `02` = acquiring bank (optional) |
| `30` | Corporate merchant | sub `00` = account id, sub `01` = merchant id, sub `02` = acquiring bank |
| `52` | Merchant category code | `5999` (miscellaneous retail, as in the NBC sample) |
| `53` | Transaction currency | `840` = USD, `116` = KHR |
| `54` | Transaction amount | `1`, `12.50`, `15000` — omitted for a static code |
| `58` | Country code | `KH` |
| `59` | Merchant name | `BAKONG_ACCOUNT_NAME`, cut to 25 chars |
| `60` | Merchant city | `BAKONG_MERCHANT_CITY`, cut to 15 chars |
| `62` | Additional data | `01` bill number, `02` phone, `03` store label, `07` terminal, `08` purpose |
| `99` | Timestamps (Bakong extension) | sub `00` = created (ms), sub `01` = expires (ms) |
| `63` | CRC16-CCITT | 4 uppercase hex chars, computed over everything **including** `6304` |

Notes worth remembering:

* **Currency choice changes the number, not the code structure.** USD is rounded
  to cents, KHR to whole riel. `amountText()` writes whole dollars without a
  decimal point (`60.00` → `60`), and keeps two decimals when there are cents
  (`12.5` → `12.50`), the way the official SDK does.
* **Static vs dynamic.** A code with no amount (`is_static`) omits tag 54 and lets
  the payer type the sum in their app; GSCDorm always builds dynamic codes for
  bills because the amount is known. Passing `is_static: true` (or an amount
  `<= 0`) builds a static one.
* **Tag 30 vs 29.** Supplying a `merchant_id` switches to tag 30 (corporate). Our
  `.env` only sets an account id, so GSCDorm issues individual (tag 29) codes.
* **Expiry is inside the code.** Tag 99 sub `01` is `now + BAKONG_QR_EXPIRE_MINUTES`
  (15 by default). After that a bank app may refuse the scan even though nothing
  on our side expired — build a new code (see §6).
* **The CRC is the self-check.** `POST /api/bakong/decode` recomputes it, so a
  "bank app says the code is invalid" report can be settled in one call.
* **`md5` is derived, not stored.** `md5($qr)` is recomputed on every request from
  the same string, which is why the SPA can send it back and Bakong recognises it.

---

## 5. The GSCDorm KHQR API

All five routes sit behind `auth:sanctum` + the `suspended` middleware in
`backend/routes/api.php`, so every call needs the SPA's bearer token:

```http
Authorization: Bearer <sanctum token>
Accept: application/json
```

| Method | Path | Who | Purpose |
| --- | --- | --- | --- |
| `GET` | `/api/bakong/config` | any signed-in user | Is Bakong wired up, on which account |
| `GET` | `/api/bakong/health` | any signed-in user | Is Bakong reachable, is the token still valid |
| `POST` | `/api/bakong/khqr` | owner of the bill (staff: any) | Build a KHQR for one bill |
| `POST` | `/api/bakong/check` | owner of the bill (staff: any) | Has it been paid? Books it once |
| `POST` | `/api/bakong/decode` | any signed-in user | Read a KHQR string back |

Students are scoped by `guardBill()`: `403 You can only pay your own bills` for
somebody else's bill, `404 Bill not found` when the id does not exist.

### 5.1 `GET /api/bakong/config`

No parameters.

```json
{
  "configured": true,
  "account_id": "phany_nang@bkrt",
  "account_name": "Global Student Centre",
  "city": "Phnom Penh",
  "expire_minutes": 15
}
```

The sheet calls this once when it opens and simply hides the KHQR option when
`configured` is false (cash still works).

### 5.2 `GET /api/bakong/health`

Asks Bakong for the transaction behind an all-zero md5: "not found" is a healthy
answer, it proves the token was accepted.

```json
{
  "configured": true,
  "reachable": true,
  "authenticated": true,
  "response_code": 1,
  "message": "Transaction could not be found. Please check and try again.",
  "latency_ms": 667,
  "api_url": "https://api-bakong.nbc.gov.kh"
}
```

| Field | Meaning |
| --- | --- |
| `reachable` | Bakong answered with JSON (any code) |
| `authenticated` | `responseCode` was `0` or `1`, i.e. the token was accepted |
| `response_code` | Raw Bakong code, `null` if there was no answer |
| `latency_ms` | Round-trip to NBC, useful when students say the sheet is slow |

### 5.3 `POST /api/bakong/khqr`

Builds a fresh code. Calling it again simply mints **another** code (new md5, new
timestamps) — that is how "regenerate" works everywhere in the UI.

| Field | Type | Required | Notes |
| --- | --- | --- | --- |
| `bill_id` | integer | yes | must exist in `bills` |
| `amount` | number | no | defaults to the whole `remaining_balance` |
| `currency` | `USD` \| `KHR` | no | default `USD` |
| `exchange_rate` | number | no | KHR per USD, default from settings (`khr_exchange_rate`, else 4100) |

```http
POST /api/bakong/khqr
{ "bill_id": 54, "amount": 1, "currency": "USD" }
```

`200 OK` (real response):

```json
{
  "qr": "00020101021229190015phany_nang@bkrt5204599953038405405…6304047F",
  "md5": "a97f9e9bd9ee79e6ba68f288e310fec8",
  "amount": 1,
  "currency": "USD",
  "account_id": "phany_nang@bkrt",
  "account_name": "Global Student Centre",
  "is_dynamic": true,
  "created_at": "2026-10-25T18:09:01+00:00",
  "expires_at": "2026-10-25T18:24:01+00:00",
  "deeplink": "https://bakong-deeplink.nbc.gov.kh/bakong/PtGCfvs39hv8CeaqB",
  "bill_id": 54,
  "bill_number": "BILL-OCT2026-0009",
  "student_name": "Chantrea",
  "exchange_rate": 1,
  "amount_usd": 1,
  "remaining_balance": 17.5
}
```

What the SPA does with each key: `qr` → rendered to a PNG data URL with `qrcode`,
and that image is the only thing the KHQR step shows; `md5` → sent back to
`/check` on every poll. `amount`, `currency`, `account_name`, `bill_number`,
`expires_at` and `deeplink` are still in the body (useful for support and for any
future card), but the reduced step prints none of them.

Errors: `422` when `amount_usd > remaining_balance + 0.01` ("The amount is more
than what is left on this bill"), `503` when Bakong is not configured.

### 5.4 `POST /api/bakong/check`

The polling endpoint. Send the QR's `md5` (auto-detect) **or** the transaction
`hash` from a bank receipt (manual verify); sending both is fine, the hash is
tried first.

| Field | Type | Required | Notes |
| --- | --- | --- | --- |
| `bill_id` | integer | yes | the bill being paid |
| `amount` | number | yes | the amount on the code |
| `md5` | string(32) | one of md5/hash | `md5` returned by `/khqr` |
| `hash` | string(≤64) | one of md5/hash | e.g. `b026283c` from the receipt |
| `currency` | `USD` \| `KHR` | no | default `USD` |
| `exchange_rate` | number | no | KHR per USD, default from settings |
| `simulate` | boolean | no | local demo only (see §8) |

Not paid yet — the answer the sheet ignores and simply polls again:

```json
{
  "paid": false,
  "response_code": 1,
  "message": "Transaction could not be found. Please check and try again."
}
```

**The day's 100 calls are gone.** The public API refuses *every* call once that
budget is spent, so "not paid" would be a lie: Bakong says so in its own words,
`limited` is set, and the sheet stops asking instead of burning the rest of the
day on answers that can never be `paid`.

```json
{
  "paid": false,
  "limited": true,
  "response_code": 1,
  "message": "Bakong has used up its daily limit of 100 checks. The transfer is not lost: show the receipt from your banking app to the office, or check again tomorrow."
}
```

`limited` comes from `BakongService::isRateLimited()`, which reads Bakong's
`responseMessage` - never the `responseCode`, because `1` means both "not found
yet" and "limit reached".

Paid — the first time this is returned the money is booked:

```json
{
  "paid": true,
  "created": true,
  "payment": { "id": 412, "payment_number": "PAY-68F2A…", "amount": "12.50", "currency": "USD", "payment_method": "aba", "status": "completed", "reference_number": "b026283c9a4d…", "bill": { "…": "…" }, "student": { "…": "…" } },
  "transaction": { "hash": "b026283c9a4d…", "from_account": "012345678@aba", "amount": 12.5, "currency": "USD" }
}
```

Calling it again with the same reference returns the same payment with
`"created": false` — never a second row.

Three short-cuts worth knowing:

| Situation | Answer |
| --- | --- |
| This reference already booked on this bill | `paid: true, created: false` + the existing payment |
| Bill already fully settled | `paid: true, created: false` + the last payment |
| Reference already used on **another** bill | `paid: false, duplicate: true` |
| Bakong's daily 100-call budget is used up | `paid: false, limited: true` + the message above - nothing is booked, nothing is lost |

Status codes: `401` no token, `403` not your bill, `404` unknown bill, `422` no
`md5`/`hash` at all, `503` Bakong not configured. `paid: false` with `200` is not
an error — it just means "not yet".

Every tick writes one `[debug] Bakong check` line (`bill`, first 12 chars of the
reference, `amount_usd`, `response_code`, `message`, `paid`), which is what makes a
code that will not close diagnosable instead of a mystery (§9).

### 5.5 `POST /api/bakong/decode`

Support tool: paste any KHQR string, get it read back the way a banking app reads
it.

| Field | Type | Required |
| --- | --- | --- |
| `qr` | string (20–1024) | yes |

```json
{
  "valid": true,
  "crc_valid": true,
  "expected_crc": "047F",
  "computed_crc": "047F",
  "md5": "a97f9e9bd9ee79e6ba68f288e310fec8",
  "type": "individual",
  "initiation": "dynamic",
  "currency": "USD",
  "amount": 1,
  "account_id": "phany_nang@bkrt",
  "merchant_id": null,
  "merchant_name": "Global Student Centre",
  "city": "Phnom Penh",
  "bill_number": "BILL-OCT2026-0009",
  "phone": null,
  "expires_at": "2026-10-25T18:24:01+00:00",
  "tags": { "00": "01", "01": "12", "29": "0015phany_nang@bkrt", "…": "…" }
}
```

`valid` is `structure && crc`; if `expected_crc` and `computed_crc` differ, the
payload was edited or truncated in transit (a very common support question).

### Error body shape

Laravel's usual envelope, which the SPA turns into one sentence via
`apiErrorMessage()`:

```json
{ "message": "The amount is more than what is left on this bill" }
{ "message": "The given data was invalid.", "errors": { "bill_id": ["The selected bill id is invalid."] } }
```

---

## 6. When Bakong says "paid": what gets written

Everything funnels through `PaymentRecorder::record()`, the same service the cash
form uses, so a KHQR payment and a desk payment can never be accounted
differently.

`POST /api/bakong/check` books with:

| Argument | Value |
| --- | --- |
| `$bill` | the bill from `bill_id` |
| `$amountUsd` | `amount` converted to USD (`KHR ÷ exchange_rate`) |
| `$currency` | `USD` or `KHR` as sent |
| `$rate` | `exchange_rate`, or the saved `khr_exchange_rate` setting, else 4100 |
| `$method` | `aba` — the payment sheet's code for KHQR |
| `$reference` | the transaction `hash` (falls back to the md5) |
| `$notes` | `Bakong KHQR <md5> \| txn <hash> \| from <fromAccountId>` |

`record()` then, in order:

1. **Idempotency** — returns the existing payment when
   `payments.reference_number` already holds this reference (`created: false`).
2. Creates the `payments` row: `PAY-<uniqid>`, `amount = amount_usd`, `currency`,
   `exchange_rate`, `payment_method`, `status = completed`, `paid_at = now()`,
   `reference_number`, `notes`.
3. Updates the bill: `amount_paid += amount`, `remaining_balance = max(0, total_due - amount_paid)`,
   `status = paid` when nothing is left, else `partial`.
4. Notifies the student ("Payment Successful") and every admin
   ("Payment submitted").
5. Returns `{payment, created}`.

The controller adds two guards of its own before any of this:

* **Replay across bills** — the same hash/md5 already booked on a *different*
  bill answers `{paid: false, duplicate: true}` and writes nothing.
* **Settled bill** — `remaining_balance <= 0` answers
  `{paid: true, created: false, payment: <last payment>, message: "This bill is already fully settled"}`,
  so a second transfer on a closed bill cannot inflate `amount_paid`.

A successful check is also logged:

```
[info] Bakong payment booked {"bill":"BILL-OCT2026-0009","payment":"PAY-68F2A…","amount_usd":12.5,"transaction":"b026283c…"}
```

### Regenerating the QR ("make a new code")

There is no special endpoint: `POST /api/bakong/khqr` is idempotent-free on
purpose. Every call returns a **new** payload, md5 and 15-minute window, and the
previous code still works if the bank app already has it (Bakong keys on md5, and
both codes point at the same account). The UI uses this in three places:

| Where | Trigger | Effect |
| --- | --- | --- |
| Reaching step 3 | `nextFromMethod()` with `method === 'aba'` → `buildQr()` | builds the code once per visit |
| Build failed | "Generate the code again" under the code → `buildQr()` | discards the broken state, mints a new code |
| Method switched to cash | `chooseMethod('cash')` → `resetQr()` | drops the code and stops polling |
| Sheet reopened | `open` watcher → `resetQr()` + `loadBakong()` | clean slate; a new code is built at step 3 |

Closing and reopening the sheet always produces a fresh code; the old one is
simply dropped from the component state (`resetQr()`), nothing is cancelled
server-side.

---

## 7. Frontend flow, step by step

Component: `backend/resources/js/components/PaySheet.vue`. Every request goes
through `useApi()`, which adds the bearer token and the `NUXT_PUBLIC_API_BASE`
prefix. (`AppKhqrLabel.vue`, the old red stand card, is no longer mounted here.)

### 7.1 Step 0 — the sheet opens

| Trigger | Code |
| --- | --- |
| "Pay $12.50" button on a bill | `billing/index.vue` → `openPay(bill)` → `payOpen = true` |
| Dashboard "Pay now" | `/dashboard/billing?pay=54` → `watch([bills, route.query.pay])` finds the bill and calls `openPay()` |
| "Pay" on the bill detail page | same sheet, `@paid="onPaid"` → `load()` + toast |

`closePay()` (parent) sets `payOpen = false` **and strips `?pay=` from the URL**,
so reloading the register after a payment cannot re-open the invoice that was
just settled.

The `open` watcher inside the sheet then, in order:

1. `successClosing = false` — the "money landed" latch is reset.
2. `payError`, `reference`, `notes` cleared, `method = 'aba'`, `resetQr()`
   (stops polling, drops the image).
3. `loadBakong()` → `GET /api/bakong/config` → `bakongReady`.
4. **Already settled?** If `remaining_balance <= 0` or `status === 'paid'`, it
   fetches `GET /api/bills/{id}`, builds a receipt from the last payment and jumps
   straight to step 4 (receipt) — a settled bill never shows a QR.
5. Otherwise `step = 1` and `prefill()` puts the whole balance in the amount box.

### 7.2 Step 1 — amount

* Currency toggle USD ⇄ KHR; switching re-runs `prefill()` in the new currency
  (`usdToKhr()` uses the saved `khr_exchange_rate`).
* Quick fractions (`setFraction(0.25 | 0.5 | 1)`) fill a quarter / half / all of
  the balance.
* `amountError` blocks: `<= 0`, or more than what is left (0.01 USD tolerance,
  +1 riel for KHR). `nextFromAmount()` refuses to move on while it is set.

### 7.3 Step 2 — method

Two cards, `aba` = **Bakong KHQR**, `cash` = **Cash**. The KHQR card is disabled
when `bakongReady` is false. `chooseMethod()` also calls `resetQr()` when leaving
KHQR so an old code cannot linger. The step-3 label changes accordingly
(`Scan KHQR` / `Confirm Cash`).

`Next` → `nextFromMethod()`: `step = 3`, and if `method === 'aba'` → `buildQr()`.

### 7.4 Step 3 (KHQR) — the code, and nothing to confirm

The step is deliberately bare: **the amount, the QR image and one status block.**
No merchant card, no deeplink buttons, no hash box, no second confirm button in the
footer. The one control is a **Check now** button that **the page presses itself
once a second** (`autoClickNow()` → `checkBtn.click()`), so the payer still has
nothing to do: the check starts on its own the moment the code exists and keeps
running until the money lands.

```js
const answer = await api.post('/bakong/khqr', {
    bill_id: props.bill.id,
    amount: amountNumber.value,      // in the chosen currency
    currency: currency.value,
    exchange_rate: khrRate.value,
});

qr.value = answer;                                            // payload + md5
qrImage.value = await QRCode.toDataURL(answer.qr, { width: 640, margin: 1 });
startPolling();                                               // self-click: first press in 1.5 s, then every 5 s (30 s once the payer is idle)
```

What can be on screen, top to bottom:

| Element | Shown when | Purpose |
| --- | --- | --- |
| **Amount to pay** card: `$12.50`, then `$12.50 · 51,250៛`, then bill number · period | always | tells the payer exactly what to transfer — `amountNumber` is the same value sent to `/bakong/khqr`; the label flips to **Amount paid** once `settled` |
| QR image (240 px, drawn from `qrImage`) | `qrImage` is set | the only thing the payer scans |
| "Preparing the KHQR code…" | `building` | the `POST /khqr` is in flight |
| "The KHQR code is not ready." + `qrError` + **Generate the code again** | neither of the above | explains a 503 / 422 / network failure and re-mints the code (`buildQr()`) |
| **"Waiting for the transfer — auto-checking every 5s"** / **"Checking your payment…"** | `qr` is set and not `settled` | the moving part on the page: it mirrors `checking`, and flips to the spinner on every press |
| `N checks · <Bakong's message>` | at least one check came back `paid: false` | proof the API *is* being asked: it prints Bakong's own words ("Transaction could not be found…", "already used for another bill") under the code |
| `auto-check v3 · N beats` (very small, grey) | `qr` is set and not `settled` | proof of life: `N` climbs on every beat (5 s, backing off to 30 s) **without anyone touching the screen**. Still `0` after five seconds → the heartbeat never armed, so look at the bundle/console rather than the payer's patience. The `v3` tag also says which version of the sheet the browser actually loaded |
| red line with `checkError` | the check itself failed (401/419, 5xx, API unreachable) | the reason, in one sentence, instead of a spinner that means nothing |
| **Check now** | `qr` is set and not `settled` | the visual proof the page is asking; it is **pressed by the page itself on every beat** (`autoClickNow()` — 5 s, backing off to 30 s), and a hand tap does exactly the same thing. Intentionally **not** `disabled` while a check is in flight — a stuck request could otherwise lock it forever |

The amount card, in full:

```html
<div class="rounded-2xl border border-slate-200/80 bg-slate-50/70 px-4 py-3 text-center …">
    <p class="text-[11px] font-bold tracking-wider text-slate-400 uppercase">
        {{ settled ? 'Amount paid' : 'Amount to pay' }}
    </p>
    <p class="mt-1 text-3xl font-black tracking-tight text-slate-900 tabular-nums dark:text-white">
        {{ currency === 'KHR' ? money(amountNumber, 'KHR') : money(amountNumber, 'USD') }}
    </p>
    <p class="text-xs font-medium text-slate-400">{{ moneyBoth(amountUsd) }}</p>
    <p v-if="bill?.bill_number" class="mt-1 text-[11px] font-semibold text-slate-400">
        {{ bill.bill_number }}<span v-if="period"> · {{ period }}</span>
    </p>
</div>
```

The markup of the status block, in full:

```html
<div v-if="qr && !settled" class="space-y-1.5">
    <p class="flex items-center justify-center gap-1.5 text-[11px] …">
        <LoaderCircle v-if="checking" class="h-3.5 w-3.5 animate-spin text-emerald-500" />
        <span v-else class="h-2 w-2 animate-pulse rounded-full bg-emerald-500" />
        <span>{{ checking ? 'Checking your payment…' : `Waiting for the transfer — auto-checking ${pollLabel}` }}</span>
    </p>

    <!-- the check failed: 401 / 419 / 5xx / API down -->
    <p v-if="checkError" class="text-[11px] font-medium text-rose-600 …">
        <CircleAlert class="h-3.5 w-3.5" /> <span>{{ checkError }}</span>
    </p>

    <!-- the check ran and Bakong has not seen the money yet -->
    <p v-else-if="checkAttempts" class="text-[11px] text-slate-400">
        {{ checkAttempts }} check{{ checkAttempts === 1 ? '' : 's' }} · {{ checkNote || 'Bakong has not seen this code paid yet' }}
    </p>

    <!-- pressed by the page every second; also tappable, on purpose -->
    <div class="flex justify-center">
        <button ref="checkBtn" type="button" class="btn btn-ghost btn-sm" :aria-busy="checking" @click="checkNow">
            <RefreshCw class="h-3.5 w-3.5" :class="{ 'animate-spin': checking }" /> <span>Check now</span>
        </button>
    </div>
</div>
```

The button exists, but **nobody has to press it**: `buildQr()` calls `startPolling()`,
which arms the heartbeat (`scheduleNextPoll()`: one press at 1.5 s, then every 5 s,
backing off to 15 s after a minute and 30 s after three), and `autoClickNow()` really
clicks the rendered button — `checkBtn.click()` — so the
automatic press and a human tap take the identical path: `@click` → `checkNow()` →
`POST /bakong/check`. It stops itself the moment `settled` is true (money in) or the
step/QR goes away. The two lines above it exist for one reason: **a code that will
not close must say why**. `checkAttempts` counts the presses that came back
`paid: false` and `checkNote` carries the API's own `message`, so "not indexed yet"
is visibly different from "the check never ran" (`checkError`).

When `paid: true` comes back, `finishBakong()` sets `settled`, and the QR block is
swapped for a green panel — `CheckCircle2`, **Payment received**, "Opening your
receipt…" — while the status line disappears and the amount card label turns into
**Amount paid**. Nine hundred milliseconds later `step` becomes 4 and the POS slip
appears, with **Download PDF** / **Save Image** on it (§7.11). The sheet no longer
closes itself: the one thing a payer wants right after paying is the receipt, and a
window that vanishes after 0.9 s cannot be downloaded from.

```html
<div v-if="settled" class="… border-emerald-200 bg-emerald-50 …">
    <CheckCircle2 class="h-12 w-12 text-emerald-600" />
    <p>Payment received</p>
    <p>Closing the KHQR…</p>
</div>
```

Nothing on this step writes anything by itself. The money is only recorded when
`POST /api/bakong/check` answers `paid: true` (§7.6).

#### 7.5 The polling timeline

`startPolling()` starts **one heartbeat that presses the button**
(`scheduleNextPoll()`): one press at 1.5 s, then every 5 s — 15 s after a minute of
"not found", 30 s after three, because each press spends one of Bakong's 100 daily
calls. The timer is independent of the request the press fires: a slow, failing or
never-answering
`/bakong/check` cannot stop the next press. That is the whole point — an earlier
version chained `setTimeout(pollLoop, 1500)` *after* `await checkQr()`, so one
request that never settled ended the loop for good and the code sat on screen
until somebody clicked.

| Moment | What happens |
| --- | --- |
| `t = 0` | `buildQr()` resolves, image drawn, `startPolling()` |
| `t = 1.5 s` | first `autoClickNow()` → `checkBtn.click()` → `checkNow()` — catches a student who pays instantly |
| `t = 1.5 s`, `6.5 s`, `11.5 s` … | `autoClickNow()` again, every **5 s** (15 s after a minute of "not found", 30 s after three), whatever the previous press did |
| tab regains focus | `keepChecking()`: re-arms the heartbeat if the browser dropped it and presses once immediately (browsers throttle timers in background tabs) |
| page restored from bfcache | `pageshow` (persisted) → `keepChecking()`, so a page that came back with dead timers clicks again |
| a press answers `paid: false` | `checkAttempts++`, Bakong's `message` printed under the code, heartbeat keeps its rhythm |
| a press fails (401/419, 5xx, API down) | `checkError` printed in red, `finally` clears `checking`, heartbeat keeps its rhythm |
| a press never settles (**> 20 s**) | `checkNow()` drops it: `checking` back to idle, note "The last check timed out — asking again", the next beat's press asks again |
| a guard stops matching (student went back, chose cash, code replaced) | `autoClickNow()` **skips that beat only** — the interval stays armed, so returning to the code resumes the rhythm with nobody touching anything |
| the timer is lost anyway (browser throttle, bfcache, a state reset) | the watchers on `[qr, settled]` and `[step, method]` call `startPolling()` again on the next state change, so the heartbeat heals itself |
| `paid: true` | `finishBakong()` → `settled = true` → `stopPolling()` (so the self-click stops), the step turns green (**Payment received**), then **900 ms** later `step = 4` shows the receipt with its download buttons (§7.11) |
| sheet closed / method changed / `resetQr()` | `stopPolling()` clears the heartbeat timer and the 1.5 s first-press timer |
| component unmounted | `onBeforeUnmount()` stops the heartbeat and removes the `focus` / `pageshow` / `visibilitychange` listeners |

Each press is one `POST /api/bakong/check`, which is one Bakong call — and the
public API gives one app **100 calls a day**. That budget is why the rhythm (5 s,
15 s, 30 s) exists: a once-a-second heartbeat spent the whole day's calls in under
two minutes and then could not see a payment again until tomorrow (§9). A sheet
open for a full 15 minutes now costs 30–60 calls, and the loop stops the moment
the sheet closes, the code is replaced, or Bakong answers `limited: true`.

The heartbeat is also **self-healing**, which is the fix for "it still only checks
when I press the button": `autoClickNow()` no longer calls `stopPolling()` when a
guard does not match — a wrong step, cash selected or a replaced code only skips
that single beat — `startPolling()` no longer tests `props.open` (closing the sheet
already stops it through `close()`), and the watchers on `[qr, settled]` and
`[step, method]` re-arm the interval after any state change. Only two things end the
loop: money in (`settled`), the sheet closing (`successClosing` / `close()`), and
Bakong refusing the day's calls (`limited` — the heartbeat stays off until a new
code is minted, because every further ask would be refused as well).
Beats are countable at runtime: `__dormpayKhqr()` in the console returns
`{ polling, ticks, attempts, lastSkip, note, error }`, and arming logs
`[KHQR] auto-check armed - pressing "Check now" every 5s, backing off to 30s` — if `ticks` climbs while
`attempts` does not, `lastSkip` names the guard that is holding the press back.

**The other half of that bug was a dev-server flag, not a timer.** The heartbeat
was armed behind `if (!import.meta.client …)`. `vite.config.js` maps that flag to
`true`, and `vite build` really does substitute it — but the **dev server** hands
`import.meta.client` to the browser untouched, where it reads as `undefined`. So
under `npm run dev` (the UAT setup) `startPolling()` returned before arming, the
`focus` / `pageshow` / `visibilitychange` listeners were never attached, `print`
did nothing, and `__dormpayKhqr()` did not even exist — while the built site
behaved. A hand click never passes through those guards, which is why it was the
only thing that still produced a check. Both fixes are kept: the sheet now asks
the browser itself (`const isClient = typeof window !== 'undefined'`) instead of
trusting a build-time flag, and `vite.config.js` grew a dev-only plugin
(`dormpay:nuxt-meta-flags`) that rewrites `import.meta.client` / `import.meta.server`
during dev transforms so every other component also behaves in dev the way it
does in production. `npm run check:khqr` fails if code ever guards on that flag
again.

Payload of a tick (auto-detect):

```json
{ "md5": "a97f9e9b…", "bill_id": 54, "amount": 12.5, "currency": "USD", "exchange_rate": 4100 }
```

Every request in the sheet is that same body — the heartbeat and the tab-focus
check are indistinguishable to the API, so an extra ask can never book anything
the timer would not have booked. The endpoint also accepts a bank-receipt
`hash` and tries it before the md5; the sheet has no field for it, so that
parameter is used by support tooling (`curl`, the decode page) rather than the UI.

#### 7.6 When the money lands

```js
if (answer?.paid) {
    toast.success('Payment Received!', `${money(answer.payment?.amount)} settled instantly. Invoice issued.`);
    finishBakong(answer.payment);
}
```

`finishBakong()` is deliberately blunt — this is the one place allowed to end the
flow:

1. `if (successClosing) return;` then set the latch (a timer tick and the
   tab-focus check cannot both close).
2. `settled = true` — the QR is replaced by the green **Payment received** panel
   and the amount card label becomes **Amount paid**.
3. `stopPolling()`, `checking = false`.
4. `receipt = payment`, every error/note cleared.
5. `emit('paid', payment)` — the register behind the sheet reloads. It is wrapped in
   `try/catch`: a listener that throws is logged to the console and **cannot** stop
   the code from closing.
6. `closeTimeout = setTimeout(() => { step = 4; scrollReceiptToTop(); }, 900)` — the
   KHQR then hands over to the receipt **by itself** (§7.11). That timer is cleared
   inside `close()` and in `onBeforeUnmount()`, so a manual dismissal can never fire
   it a second time. `close()` → `emit('close')` → the parent clears `?pay=`.

Nine hundred milliseconds later the student is looking at the POS slip for the
payment they just made: the balance gone, a toast confirming the amount, and two
buttons to keep the receipt as a file.

#### 7.7 Guards — why nothing is booked twice

| Guard | Where | Stops |
| --- | --- | --- |
| `successClosing` | component latch | the self-click and the tab-focus check both closing |
| `checking` | `checkQr()` entry | overlapping checks while one is in flight |
| `closeTimeout` | `close()` + `onBeforeUnmount()` | the delayed switch to the receipt firing after a manual dismissal |
| `step === 3 && method === 'aba' && qr` | `autoClickNow()` | an ask after the student went back or chose cash — it **skips the beat and stays armed**, so the rhythm resumes on its own when the code is back |
| `settled` / `successClosing` | `autoClickNow()` | the only states that really stop the interval (money in, or the sheet is already closing) |
| `finally { checking = false }` | `checkQr()` | the spinner sticking after a network error |
| `checkStartedAt` + `CHECK_STALE_MS` (20 s) | `checkNow()` | a request that never settles freezing every later press (the classic "paid but the code stayed open") |
| `bookedFor()` | API | the same reference booked twice on one bill |
| `bookedElsewhere()` | API | one transfer paying two bills |
| `remaining_balance <= 0` | API | inflating `amount_paid` on a settled bill |
| `PaymentRecorder` idempotency | service | any other caller booking the same reference |

#### 7.8 When things go wrong

| Symptom in the UI | Cause | What the student does |
| --- | --- | --- |
| "The KHQR code is not ready." | `/khqr` 503 (not configured), 422 (amount > remaining), or network | **Generate the code again**, or go **Back** to lower the amount / choose Cash |
| spinner stays on "verifying…" a second | normal — one Bakong round trip (~0.4–1 s) | nothing |
| nothing happens after paying | Bakong has not indexed the transfer yet, or the money went to another account | wait a few seconds; the line under the code repeats Bakong's answer |
| "it only checks if I press something" | impossible: the button presses itself every 5 s (backing off to 30 s). If the press count under the code is frozen *and* the bundle still shows "I have paid", the browser is on an old build | hard-refresh (`Ctrl+F5`) |
| QR no longer scans after 15 min | tag 99 expiry is inside the code | close and reopen the sheet → new code |
| red line under the code (401/419/5xx) | session expired, or the API/DB is down | sign in again, or read `storage/logs/laravel.log`; the heartbeat keeps asking by itself |
| `N checks · Transaction could not be found` | the check works, Bakong has not seen the money | confirm the payer used **this** code, for **this** amount |
| `N checks · … already used for another bill` | `duplicate: true` — the same transfer was booked elsewhere | staff must reconcile manually |
| red line: "Bakong has used up its daily limit of 100 checks…" | `limited: true` — every sheet shares one 100-call budget, and it is spent | nothing is lost: the office books it from the bank receipt, or the check works again tomorrow. Leave sheets closed when nobody is actually paying |

Two known rough edges, worth fixing next time this area is touched:

* **No live countdown.** The reduced page prints no expiry at all, so nothing
  warns at 18:25 and the poll keeps asking about a dead code. A `setInterval`
  countdown plus an auto-`buildQr()` would close that gap.
* **A second toast on the detail page.** `PaySheet` toasts "Payment Received!"
  and `billing/[id].vue`'s `onPaid()` toasts "Payment recorded" for the same
  event, so the student sees two popups.

#### 7.9 Cash path (step 3, `method === 'cash'`)

`submit()` → `POST /api/payments` with `payment_method: 'cash'` (and the optional
`reference_number` / `notes` the staff typed) → `receipt = payment`,
toast "Payment recorded", `emit('paid', payment)`, `step = 4`, scroll to the
printable receipt. Both paths now end on that slip: it can be printed, copied or
downloaded (§7.11), and closing the sheet afterwards only emits `close`.

#### 7.10 Nothing to confirm — the page only ever presses its own button

There is **no confirmation button** on the KHQR step. The one button, **Check now**,
is pressed by the page itself: `startPolling()` arms a self-rescheduling timer
(`scheduleNextPoll()` — first press at 1.5 s, then every 5 s, 15 s after a minute
of "not found" and 30 s after three) and `autoClickNow()` calls `checkBtn.click()`,
plus one press from `keepChecking()` on tab focus / bfcache restore. Nothing disarms
that heartbeat by accident: a guard mismatch skips one beat (the timer stays armed),
and the `[qr, settled]` / `[step, method]` watchers call `startPolling()` again after
any state change — the loop ends only when the money lands, the sheet closes, or
Bakong refuses the day's 100 calls. Every path sends the identical body:

```json
{ "md5": "a97f9e9b…", "bill_id": 54, "amount": 12.5, "currency": "USD", "exchange_rate": 4100 }
```

What that means in practice:

* **The student does nothing after scanning.** Pay → the next self-press (≤5 s) sees
  `paid: true` → toast → the step turns green (**Payment received**) → 900 ms later
  the receipt is on screen, ready to download (§7.6, §7.11).
* **Overlapping presses cannot double-book.** `checking` refuses a second request
  while one is in flight, `successClosing` kills the timer-vs-focus race, and the
  API is idempotent on the reference (§6).
* **The booking still comes from Bakong.** The only writer is
  `PaymentRecorder::record()` inside `/bakong/check`, and its reference is a real
  transaction hash (or the code's md5).
* **A failed check is never silent.** `paid: false` shows `N checks · <Bakong's
  message>` under the code and the next press comes on the next beat (5 s — longer once
  the code has been waiting); a check that
  cannot reach the API shows a red sentence (§7.8), because "nothing happens" used
  to be indistinguishable from "the request was never sent".

Two older paths were removed on purpose. First a **"I have paid"** button (it only
triggered an extra early request — the poll already did the same work), then the
trust path `confirmAbaPaid()` → `POST /api/payments` with a client-generated
`ABA-…` reference. The latter recorded money nobody could reconcile; if a counter
ever needs such an override, keep it on a staff-only screen — never on the page the
payer is staring at. (**Check now** was briefly removed too, then brought back as a
visible indicator that the page really is asking — but it presses itself, so it is
never the payer's job.)

#### 7.11 The receipt — and the file it becomes

Step 4 is the POS slip: a thermal-paper card with the itemised lines, the black
**Total Settled** plate and the receipt number. Under it sit four actions:

| Button | What it does |
| --- | --- |
| **Download PDF** | paints the slip on a canvas and wraps it in a one-page, 80 mm-wide PDF → `Receipt-PAY-XXXX.pdf` |
| **Save Image** | the same canvas as a PNG → `Receipt-PAY-XXXX.png` (the thing people forward on Telegram) |
| **Print Slip (80mm)** | `window.print()`; `@media print` keeps only `#printable-pos-receipt`, at 80 mm |
| **Copy Receipt #** | the payment number to the clipboard |

Both downloads only exist on `step === 4`. While one runs, `downloading` holds
`'pdf'` or `'image'`, its own button shows a spinner and **both** are disabled, so a
double tap cannot paint two slips. Success and failure both toast — a download that
silently does nothing is worse than an error message.

##### Why the file is drawn, not printed

The project has no PDF toolkit (no dompdf, no mpdf, no `jspdf`, no `html2canvas`),
and adding one for one page of text is a poor trade: tens of megabytes in every
deploy. So the slip is painted a second time with the Canvas 2D API:

* **`resources/js/utils/receiptSlip.js`** — the slip itself: brand header and logo,
  the `PAID IN FULL · បង់រួចរាល់` stamp, the meta rows, the itemised table, the
  totals plate, the barcode, the payment number and the thank-you footer. It is
  written against a tiny "pen" (`createPainter`) that draws to a canvas **or** to
  nothing, which is how a slip is measured before the canvas exists: pass 1 walks
  the whole layout with no target and records the height, pass 2 paints on a canvas
  that tall. Text is rendered by the browser, so Khmer lines come out exactly as
  they do on screen — nothing is transliterated and no font is bundled.
* **`resources/js/utils/pdfFromJpeg.js`** — `jpegToPdfBytes()` writes the PDF by
  hand: catalog, pages, a page with an 80 mm `/MediaBox`, an image `/XObject` with
  `/Filter /DCTDecode` (the filter that means "these bytes are already a JPEG, hand
  them to the viewer untouched"), a `q … cm /Im0 Do Q` content stream, then the
  `xref` table, `trailer`, `startxref` and `%%EOF`. Byte offsets are counted while
  the file is assembled, so the table cannot drift from the objects.

The canvas is 1200 px wide (400 logical px × 3) and the page is 226.77 pt (80 mm),
so the picture lands at ≈380 dpi — sharp on paper, and only a few hundred kilobytes
because the PDF carries it as JPEG.

##### The numbers come from the screen

`receiptData` — a computed in `PaySheet.vue` — formats every value **once**, with
the same `money()` / `formatDateTime()` helpers the card uses, and hands the
renderer strings only. A download that disagreed with the slip on screen would be a
reconciliation bug, so the renderer is not allowed to format anything itself.

##### Checking it without a browser

```bash
npm run check:receipt
```

`scripts/check-receipt-download.mjs` runs the real modules under a stub canvas and
reads the produced PDF byte by byte:

1. header, five objects and the `%%EOF` marker are all there;
2. **every `xref` offset really lands on its `N 0 obj`** (the failure that opens in
   Chrome and refuses in a bank's viewer);
3. the page is 80 mm wide and keeps the slip's ratio;
4. the JPEG is present verbatim, with `/DCTDecode` and the right `/Length`;
5. both downloads hand the browser `Receipt-….pdf` / `.png`;
6. `PaySheet.vue` offers the buttons, and a KHQR payment lands on the slip instead
   of closing the sheet.

#### 7.12 The phone this screen is built for

Almost every KHQR payment is scanned from a phone, and on a phone `AppModal` renders
the sheet pinned to the bottom edge, full width, `max-h-[92dvh]`. Seven rules keep it
usable there, each one written for a specific way it was broken:

| Rule | Why |
| --- | --- |
| the panel is `max-h-[92dvh]`, never `92vh` | `vh` is the height the page *would* have with the address bar hidden, so a `vh` sheet puts its footer behind that bar |
| the footer pads with `pb-[max(0.875rem,env(safe-area-inset-bottom))]` | `env(...)` on its own is `0` on a phone without a home bar, so it removed the padding instead of adding to it (the old `.safe-bottom` helper) |
| header and body use `px-4` up to `sm` | 24px gutters on both sides cost 48px of a 320px screen |
| the QR is `w-full max-w-60` | a fixed 240px code + 24px of card + 32px of body = 296px, and the smallest phones are 320px wide, so the code fitted its card only by accident |
| footer actions are `w-full min-h-11` (44px), primary first (`order-first sm:order-none`) | a `btn-sm` is a miss under a thumb, and "Back" must not sit where the finger already is |
| the receipt's four actions are `grid-cols-2` up to `sm` | four small buttons in a wrapping row become a staircase at 360px |
| the handle at the top of the sheet closes it | it is phone-only, and it does what it looks like it does — nothing here drags |

Checked, not eyeballed:

```bash
npm run check:mobile
```

`scripts/check-mobile.mjs` measures the class lists against a 320px phone and fails
when the arithmetic stops fitting — the QR cap against the 264px that are really
available, the 44px tap targets, the `dvh` height, the footer's `max()` padding, the
`viewport-fit=cover` the safe-area insets depend on, and the primary-first order.
It also refuses a `.safe-bottom`-style bare `env()` in that footer, which is how the
padding disappeared in the first place.


---

## 8. Trying it locally

### 8.1 Sanity checks (no money involved)

```bash
php artisan route:list --path=bakong     # 5 routes: config, health, khqr, check, decode
php -l app/Http/Controllers/Api/BakongController.php
npm run check:khqr                       # the pay sheet presses its own button, 15 assertions
npm run check:receipt                    # the receipt becomes a real PDF, 32 assertions
```

Then, signed in, open `GET /api/bakong/config` and `GET /api/bakong/health`
(§5.1, §5.2). If `health.authenticated` is false, the token is dead:

```bash
php artisan bakong:renew-token
```

### 8.2 A real end-to-end payment

1. Sign in as a student who owns an unpaid bill (`remaining_balance > 0`).
2. **Billing → Pay** → amount → **Bakong KHQR** → **Next**.
3. Scan the QR shown on the step with any bank app and transfer the exact amount,
   then put the phone down — there is nothing to tap. Leave the sheet open.
4. Within a beat (≤5 s) the sheet toasts "Payment Received!", the QR is replaced by the
   green **Payment received** panel, and ~0.9 s later the POS receipt appears;
   press **Download PDF** and open the file — the register behind the sheet already
   shows the new balance. On the server:

```bash
php artisan tinker --execute="echo App\Models\Payment::latest('id')->first()->toJson();"
```

You should see `payment_method: "aba"`, `status: "completed"`,
`reference_number` = the Bakong `hash`, and `notes` containing `Bakong KHQR <md5>`.

### 8.3 Simulation without moving money

Open the register with the flag in the address bar:

```
http://localhost:3000/dashboard/billing?simulate_bakong=1
```

What happens:

* `bakongSimulation()` sees the flag and every `checkQr()` adds `"simulate": true`.
* The controller honours it **only when `APP_ENV=local`**, and answers as if
  Bakong had found the transfer:

```json
{ "responseCode": 0, "responseMessage": "Success (Simulated Dev Transfer)",
  "data": { "hash": "SIMULATED_9F3C1A…", "fromAccountId": "student_bank@bakong",
            "amount": 12.5, "currency": "USD" } }
```

* The booking is **real** — a payment row, bill update and both notifications are
  written, exactly like a live transfer. That is the point: it exercises the whole
  path (poll → book → close → reload) with no banking app.
* In the Network tab, `POST /api/bakong/check` returns `paid: true` with
  `from_account: "student_bank@bakong"`.

Cleanup on a scratch database (deleting the payment does **not** roll the bill
totals back, so use a throwaway bill):

```sql
SELECT id, bill_id, amount, currency, reference_number
FROM payments WHERE reference_number LIKE 'SIMULATED_%';
```

On any other `APP_ENV` the flag is ignored completely: the check just asks
Bakong and answers `paid: false`. Simulating a payment on a real deployment is
therefore impossible by design.

### 8.4 Test matrix

| Scenario | How to trigger | Expected |
| --- | --- | --- |
| Valid code | `POST /khqr` then `POST /decode` | `valid: true`, CRC matches |
| Not paid yet | `POST /check` with a fresh md5 | `200`, `paid: false`, `response_code: 1` |
| Paid once | transfer, or `simulate: true` locally | `paid: true`, `created: true` |
| Paid twice | repeat the same check | `paid: true`, `created: false`, same payment |
| Replay to another bill | same md5, different `bill_id` | `paid: false`, `duplicate: true` |
| Over the balance | `amount` > `remaining_balance` | `422` |
| Someone else's bill | student token + other `bill_id` | `403` |
| No token | drop the header | `401` |
| Bakong unreachable | stop the network / wrong URL | `paid: false`, error logged, poll continues |

---

## 9. Troubleshooting

| Symptom | Likely cause | Fix |
| --- | --- | --- |
| `503 Bakong is not configured yet` | `BAKONG_TOKEN` or `BAKONG_ACCOUNT_ID` empty | fill `.env`, `php artisan config:clear` |
| `health.authenticated: false` | token expired (90 days) or wrong env | `php artisan bakong:renew-token` |
| `cURL error 60: SSL certificate problem` | PHP on Windows without a CA store | put `cacert.pem` at `storage/app/cacert.pem` (or set `BAKONG_CA_BUNDLE`); **not** by disabling SSL |
| `health.response_code: 1` every time | that is the expected answer for an unknown md5 | nothing to fix |
| Bank app says the QR is invalid | payload edited, wrong account, CRC mismatch | `POST /api/bakong/decode`, compare `expected_crc` / `computed_crc` |
| Student paid but the sheet never closes | one of five things: **Bakong's daily 100-call budget is used up** (`limited: true` — the red line under the code names it), Bakong has not indexed the transfer, the money went to another account, the check never reached the API (DB/backend down, 401), or the browser is running an **old bundle** | read the line under the code first — it names the reason; then `[debug] Bakong check` / `Bakong daily request limit reached` in `laravel.log`; when it is the quota, book the transfer from the bank receipt at the office and leave sheets closed until tomorrow; a hard refresh (`Ctrl+F5`) rules out the stale bundle |
| `duplicate: true` | that hash/md5 already paid another bill | reconcile by hand in the payments list |
| Sheet closes on a new bill without a QR | bill already settled → step 4 shortcut | expected |
| Two toasts on the bill detail page | sheet toast + `onPaid` toast | cosmetic, see §7.8 |
| No **Download PDF** button on the receipt | the browser is running a bundle from before the feature existed | hard refresh (`Ctrl+F5`); on a hosted server run `npm run build` there — the buttons ship in `PaySheet-*.js` |
| Download does nothing, or the toast says "Download failed" | the browser blocked the download, or canvas is unavailable in that webview; the toast carries the real reason | allow downloads for the site, try **Save Image**, or fall back to **Print Slip (80mm)** → "Save as PDF" |
| The downloaded PDF opens blank/white | the canvas was tainted: the logo must stay on our own `/Logo/…` path (a cross-origin logo makes `toBlob()` throw) | keep `logoUrl` same-origin; the renderer drops a logo that fails to load rather than failing the download |
| `bakong:renew-token` fails | Bakong refused (invalid current token, network) | the command prints Bakong's message; renew through the Bakong dashboard if the token is fully dead |

Log lines to look for in `storage/logs/laravel.log`:

```
[debug]   Bakong check {"bill":"BILL-OCT2026-…","key":"a97f9e9b…","amount_usd":12.5,"response_code":1,"message":"Transaction could not be found…","paid":false}
[warning] Bakong deeplink failed ...
[info]    Bakong payment booked {"bill":...,"payment":...,"amount_usd":...,"transaction":...}
```

`Bakong check` is one line per tick (`LOG_LEVEL=debug`), so "the code never
closed" can be read straight off the log:

| What the last lines say | Meaning |
| --- | --- |
| `response_code: 1` again and again | the check works; Bakong has not seen that md5 paid — wrong code, wrong amount, or another account |
| `message: Daily request limit of 100 exceeded…` (+ `[warning] Bakong daily request limit reached`) | the day's 100 Bakong calls are gone for the whole account: nothing can be confirmed until tomorrow, so book the transfer from the bank receipt |
| `response_code: -1` / `message: cURL error …` | Bakong or the network is failing, not the payer |
| nothing at all while the sheet spins | the request never reached the app: 401/419, DB down (5xx), or the SPA is a stale bundle |
| `Bakong payment booked` | the money is in; 900 ms later the sheet shows the receipt |

---

## 10. Security and operating notes

* **Secrets stay server-side.** `BAKONG_TOKEN` lives in `backend/.env` only (never
  in git, never shipped to the SPA). The browser only ever sees a QR string, an
  md5, a short deeplink and the account *name*.
* **Tokens expire every 90 days.** A dead token makes every check answer
  `paid: false`; nothing breaks loudly, so run `bakong:renew-token` on a calendar
  reminder and watch `health.authenticated`.
* **The QR is not a secret.** Anyone holding the string can pay that bill — that
  is the point. It cannot be used to *read* anything, and paying it twice is
  blocked by the replay guard.
* **Booking always requires Bakong's word** on the auto-detect path;
  `responseCode: 0` plus a `data` block, nothing else.
* **One transfer, one bill.** `bookedElsewhere()` refuses a hash/md5 that already
  paid another bill, and `PaymentRecorder` refuses the same reference twice.
* **Students are scoped.** `guardBill()` allows a student only their own
  `bill_id`; staff and admins may collect on any bill from the same sheet.
* **The simulation flag is environment-gated**, so `?simulate_bakong=1` is inert
  outside `APP_ENV=local`.
* **Codes expire in 15 minutes** (`BAKONG_QR_EXPIRE_MINUTES`), which bounds how
  long a screenshot of a code is useful.
* **Polling load:** one Bakong call per open sheet per beat (`POLL_MS` 5 s,
  `POLL_SLOW_MS` 15 s, `POLL_IDLE_MS` 30 s in `PaySheet.vue`). The public API allows
  **100 calls per day for the whole account**, counters included, so sheets share one
  budget: keep one open only while somebody is actually paying, and treat
  `limited: true` as "book it at the desk". The sheet already stops on close, on
  method change, on payment, on the daily limit and on unmount.
* **The sheet cannot write a payment by itself.** Every `aba` row comes from
  `/bakong/check` with a Bakong hash or md5 (§7.10); there is no client-generated
  reference any more. Rows whose `reference_number` starts with `ABA-` predate
  that change and deserve a second look during month-end.

---

## Appendix A — quick reference

```bash
# what is configured
GET  /api/bakong/config

# is Bakong up and is the token alive
GET  /api/bakong/health

# make a code for bill 54, pay $12.50
POST /api/bakong/khqr      { "bill_id": 54, "amount": 12.5, "currency": "USD" }

# has it been paid? (poll; books on the first true)
POST /api/bakong/check     { "md5": "<from /khqr>", "bill_id": 54, "amount": 12.5, "currency": "USD" }

# verify a transfer from a bank receipt
POST /api/bakong/check     { "hash": "b026283c", "bill_id": 54, "amount": 12.5, "currency": "USD" }

# read any KHQR string back
POST /api/bakong/decode    { "qr": "000201010212…" }
```

```bash
# from a shell, with a Sanctum token from POST /api/login
TOKEN=…
curl -s -X POST http://127.0.0.1:8000/api/bakong/khqr \
  -H "Authorization: Bearer $TOKEN" -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d '{"bill_id":54,"amount":1,"currency":"USD"}'
```

## Appendix B — how this document was verified

* `php artisan route:list --path=bakong` → the five routes above, all behind
  `auth:sanctum` + `suspended`.
* `php -l` clean on `BakongController.php` and `BakongService.php`.
* Live run against `https://api-bakong.nbc.gov.kh` (account `phany_nang@bkrt`):
  * `GET /api/bakong/config` → `configured: true`
  * `GET /api/bakong/health` → `reachable: true, authenticated: true, latency_ms: 667`
  * `POST /api/bakong/khqr` → 200, dynamic USD code, md5
    `a97f9e9bd9ee79e6ba68f288e310fec8`, deeplink returned
  * `POST /api/bakong/check` (that md5) → `paid: false, response_code: 1`
    (nothing was transferred, so "not found" is the correct answer)
  * `POST /api/bakong/decode` (round trip of the same payload) →
    `valid: true`, `crc_valid: true`, `expected_crc == computed_crc == 903D`,
    bill number and amount read back correctly
  * without the `Authorization` header → `401`
* Re-verified after the "it never closes" hardening (2026-10-26, local DB) — **the
  1 s cadence described below was replaced on 2026-10-27** by the 5 s → 15 s → 30 s
  rhythm, see the last bullet in this list:
  * `BakongService::ping()` (throwaway probe, not kept in the repo) →
    `reachable: true, authenticated: true, latency_ms: 724`;
    `checkByMd5('000…0')` → `responseCode: 1` — an unpaid md5 is correctly "not
    found", so the token was **not** the reason a code stayed open
  * `POST /api/bakong/check` **through the real HTTP kernel with a Sanctum
    token** (bill `BILL-OCT2026-U18-RXQA8`) → `200`, `paid: true, created: true`,
    payment `PAY-…`, bill flipped to `paid`, `remaining_balance: 0`; the same body
    a second time → `paid: true, created: false` (idempotent). The probe ran inside
    a DB transaction and was rolled back, so no money was fake-booked.
  * **Heartbeat probe** — `POST /khqr` then 8 consecutive `POST /check` calls with
    the same md5 (what the new `setInterval` sends): ticks 1–3 →
    `paid: false, response_code: 1` ("Transaction could not be found");
    tick 4 → `paid: true, created: true` (payment `SIMULATED_…`, bill `paid`,
    `remaining_balance: 0`); ticks 5–8 → `paid: true, created: false` for the same
    reference, and exactly **one** payment row. So repeated automatic asking is
    harmless — which is why the heartbeat may ask more often than strictly needed.
  * `npm run build` → `PaySheet-*.js` rebuilt; the bundle contains
    `auto-checking every 1s`, `Check now`, `Bakong check press failed`,
    `laravel.log`, `not answering the check` and `timed out`, and it contains a
    `.click()` next to a single `setInterval(...)` — proof that the sheet in
    `public/build` presses its own button on a timer.
  * The polling was re-read against the bundle: `startPolling()` arms
    `setInterval(autoClickNow, 1000)` plus a 500 ms first press, `autoClickNow()`
    calls `checkBtn.click()` (falling back to `checkNow()` if the button is not
    mounted), `checkNow()` never awaits the previous request and frees a stale
    `checking`, and `keepChecking()` re-arms the timer on `focus` / `pageshow`, so
    the self-click cannot be killed by one slow Bakong call nor by a browser that
    restored the page from its cache.
  * **The heartbeat cannot silence itself** (found in UAT: the sheet only asked when
    someone pressed **Check now**). `autoClickNow()` used to call `stopPolling()`
    whenever a guard did not match, so a single bad evaluation killed the interval
    for the rest of the sheet's life — and `keepChecking()` guarded the same way, so
    nothing revived it. A hand click still worked, which is exactly what the report
    described (`ហើយនៅដដែល ទាល់តែចុច Check now`). Now a mismatch only *skips* one
    beat, `startPolling()` no longer tests `props.open` (closing the sheet already
    stops it through `close()`), and the `[qr, settled]` / `[step, method]` watchers
    re-arm the `setInterval`. Verified with a virtual-clock probe that loads the real
    functions out of the SFC — `scripts/check-khqr-heartbeat.mjs`, run with
    `npm run check:khqr`: **15/15** — 4 presses in the first 3 s, survives a wrong
    `step`, survives a hung request, falls back to `checkNow()` with no button
    mounted, goes silent only after `settled` / `successClosing`, and refuses any
    guard that depends on a build-time `import.meta` flag. Console handle:
    `__dormpayKhqr()`, on-screen counter: `auto-check v3 · N beats`.
  * **The heartbeat was spending Bakong's whole day** (found 2026-10-27 from a real
    "the money left my account but the KHQR never closed" report). Bakong's public
    API answers `Daily request limit of 100 exceeded. Please try again tomorrow.`
    once 100 check calls have been made — and a 1 s heartbeat reached that in **100
    seconds**. After it, every answer, including the one for a transfer that really
    had arrived, was a refusal: money in, code still on screen, nothing booked.
    Proof in one line:
    `php artisan tinker --execute="echo json_encode(App\Services\BakongService::ping());"`
    → `response_code: 1`, that exact message (the ping itself costs a call). Fixed in
    three places: `pollDelay()` in `PaySheet.vue` (5 s → 15 s after a minute → 30 s
    after three), `BakongService::isRateLimited()` + `limited: true` on
    `/bakong/check` (the message, never the code — `1` means both "not found" and
    "limit"), and the sheet stopping its heartbeat with a line that tells the payer
    to show the bank receipt at the office. `npm run check:khqr` is **25/25**,
    including "the cadence cannot spend Bakong's 100-call day" and "stops asking when
    the daily limit is gone"; `tests/Feature/BakongQuotaTest.php` pins the
    not-found-vs-limit distinction.
  * **Dev-only second cause of the same report** (found by fetching the module the
    dev server actually serves): the heartbeat, the `focus` / `pageshow` /
    `visibilitychange` listeners and `window.print()` all sat behind
    `if (!import.meta.client)`. `vite build` replaces that flag through `define`,
    but the **dev server** sends it to the browser as-is, so it evaluated to
    `undefined` and every guarded branch was skipped under `npm run dev` — the
    exact setup UAT used. A hand click never touches those guards, so it kept
    working. Fixed twice over: `PaySheet.vue` uses `const isClient = typeof window
    !== 'undefined'` (a runtime question, no bundler needed) and `vite.config.js`
    gained `dormpay:nuxt-meta-flags`, a `serve`-only plugin that rewrites
    `import.meta.client` → `true` / `import.meta.server` → `false` for every dev
    transform. Verified against the running server: the served `PaySheet.vue`
    contains `typeof window`, `isClient` and `auto-check v3`, and the served
    `useTheme.js` no longer contains `import.meta.client`.
  * **The sheet did not fit the phone it exists for** (found while re-reading the KHQR
    step at 320px): the code was `h-60 w-60`, and 240px + `p-4` of card + `px-6` of body
    is 296px on a 320px screen — the QR card was the widest thing in a full-width
    sheet, so on the smallest phones it clipped or scrolled sideways. The footer used
    `.safe-bottom`, which sets `padding-bottom: env(safe-area-inset-bottom)`: that is
    `0` on every phone without a home bar, so it *removed* the `py-4` beside it. And the
    sheet was `max-h-[92vh]`, which on a phone is the height the page would have if the
    address bar were hidden, i.e. taller than the screen. Fixed in `AppModal.vue`
    (`92dvh`, `px-4 sm:px-6`, `pb-[max(0.875rem,env(safe-area-inset-bottom))]`,
    `overscroll-contain`, and a phone-only handle that closes the sheet) and in
    `PaySheet.vue` (the QR is `w-full max-w-60`, footer actions are `w-full min-h-11`
    with the primary drawn first, the four receipt actions are `grid-cols-2` up to
    `sm`). `npm run check:mobile` — **14/14** — measures those class lists against a
    320px phone, and was shown to fail when the QR cap was widened to `max-w-72`
    (288px of the 264px available) before being reverted.

