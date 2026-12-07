# KalingaRx API

All paths below start with `/api`. Use the same origin as the React app. Send `Accept: application/json` and JSON request bodies. Start with `GET /session` to receive the session and XSRF cookies. On writes, send the URL-decoded value of the XSRF cookie as the `X-XSRF-TOKEN` header. The project's Axios client handles this for the browser.

## Medication CRUD

The collection path is `/patients/{patient}/medications`. A patient or linked caregiver can read records. Only a caregiver linked by that patient can write. A medication ID must belong to the patient in the URL. Lists and detail responses include active schedules.

| Method | Path relative to collection | Request | Success |
| --- | --- | --- | --- |
| GET | / | None | 200, array of active medications |
| POST | / | Medication fields | 201, created medication including its ID |
| GET | /{medication} | None | 200, one active medication |
| PATCH | /{medication} | Medication fields | 204 |
| DELETE | /{medication} | None | 204, retires the medication and upcoming schedules |
| POST | /{medication}/schedules | Schedule fields | 201, created schedule including its ID |
| PATCH | /{medication}/schedules/{schedule} | Schedule fields | 204 |
| DELETE | /{medication}/schedules/{schedule} | None | 204 |

A caregiver could send this example to `POST /api/patients/12/medications`. Use an authorized patient's actual ID. Updates require the name, dosage and frequency. Notes are optional.

```json
{"name":"Demo item","dosage":"Demo amount","frequency":"Daily","notes":"Class demonstration"}
```

A schedule requires a 24-hour time, start date, end date or null, and an array of weekdays from `mon` through `sun`. An empty array repeats daily. Set both dates to the same day for a single occurrence. Use today or a future start date when creating a schedule.

Weekdays must be a list of distinct strings, with at most seven entries. Edits may retain or correct a historical start date. The generation cursor preserves elapsed dose records and rebuilds pending upcoming occurrences.

```json
{"scheduled_time":"08:30","days_of_week":["mon","wed"],"start_date":"2027-01-04","end_date":null}
```

## Account, care team, journal and notifications

| Method and path | Purpose and input |
| --- | --- |
| GET /session | Returns `user` with ID, name, email and role, or null |
| POST /register | Name, email, password, password_confirmation, and role (`patient` or `caregiver`). Email is trimmed and lowercased. Starts a session, returns 201 |
| POST /login · POST /logout | Sign in with email and password, or end the session. Returns 204 |
| POST /forgot-password | Submit email. Returns 202 for any valid email. Existing accounts receive a queued reset link subject to throttling |
| POST /reset-password | Submit token, email, password and password_confirmation. Returns 204 on success or 422 for invalid input or an expired token |
| PATCH /profile · PUT /password | Update name and email, or submit current_password, password and password_confirmation |
| GET /care-team | Lists caregivers for a patient or patients for a caregiver |
| GET /care-team/search?q=mar | Patient searches a literal email prefix of at least three characters. Returns at most five verified caregivers with masked email hints |
| POST /care-team | Patient submits caregiver_id or exact email. Verified caregiver submits patient email. Returns 202. Journal access begins on acceptance |
| GET /care-team/requests | Lists the current account's incoming and outgoing pending requests and its email verification status |
| PATCH /care-team/requests/{id} · DELETE /care-team/requests/{id} | Recipient accepts, or either participant dismisses a pending request |
| DELETE /care-team/{member} | Either member ends an established connection |
| POST /caregiver/verification | Signed-in caregiver requests another verification email, limited to once per minute |
| GET /verify-caregiver/{user}/{hash} | Time-limited signed link from verification email, redirects to Care team |
| GET /patients/{patient}/journal?page=1 | Returns the journal date, timezone, active medications, today's doses, upcoming doses and paginated history |
| GET /calendar?month=2027-01 | Patient's own month, with past records and projected doses from active schedules |
| PATCH /doses/{dose} | Patient submits `{"status":"taken"}` or `{"status":"missed"}`. Returns 204. Repeating the same result is safe |
| GET /notifications?page=1 | Current account's unread count, email preference and paginated entries, newest first |
| PATCH /notifications/{id}/read · PATCH /notifications/read-all | Mark one or all visible updates read. Returns 204 |
| PUT /notifications/preferences | Set email_enabled (boolean) or reminder_window (patient only, 5, 15, 30 or 60 minutes), or both. Returns 204 |
| GET /patients/{patient}/journal?through=today | Includes seven daily lists of doses in week. Specify a YYYY-MM-DD end date through today to review earlier weeks |

For form errors, HTTP 422 contains a message and field-level errors. HTTP 401 means sign-in is required, 403 means the account lacks access, and 404 means a record is unavailable in that scope. HTTP 409 covers conflicting dose updates, 419 an expired CSRF token, and 429 throttled requests. The printable HTML view is at `/plans/{patient}` and enforces the journal's read policy.

New passwords need at least eight characters, matching confirmation, and at most 72 UTF-8 bytes. Existing passwords are accepted up to 4096 bytes when checking login, the current password, or account deletion. Password fields reject null characters. Recovery tokens must be 64 lowercase hexadecimal characters; the password broker also checks the account, expiration, and whether the token has already been used.

Registration allows five attempts per minute per IP, login twenty (in addition to its existing five failed attempts per email/IP), password recovery five, and reset submission ten. Verification resend allows one request per minute per signed-in account. Password changes, profile updates, password confirmation, and account deletion allow five attempts per minute. API and Blade routes share limits for equivalent actions; different actions use separate counters. HTTP 429 includes `Retry-After`.

See [validation changes](validation.md) for the frontend checks, security fixes, and regression coverage.
