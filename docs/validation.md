# Validation changes

Laravel remains responsible for accepting or rejecting input. React now checks the same common form mistakes before sending a request and connects server validation errors to the relevant field. The implementation keeps rules beside the controller action or existing FormRequest, adds one small password rule, and shares one browser form helper.

## Frontend changes

| Area | Change | Main files |
| --- | --- | --- |
| Shared form checks | Trim ordinary text; lowercase email; reject blank required text; check lengths after normalization, including autofilled values; compare password confirmation; compare schedule dates. Passwords themselves are never trimmed. | `frontend/src/validation.js` |
| Field errors | Use browser validity messages and `aria-invalid`, focus an invalid field, map Laravel errors back to fields including weekday groups, and clear old errors when the user edits. Keep entered values after failed requests. | `validation.js`, `JournalForm.jsx`, `AuthForm.jsx`, `PasswordRecovery.jsx` |
| Password forms | Registration, password reset, and password settings check the existing eight-character minimum, matching confirmation, null characters, and the new 72-byte limit. Existing-password fields allow up to 4096 bytes. | `AuthForm.jsx`, `PasswordRecovery.jsx`, `Account.jsx` |
| Duplicate submissions | A small ref blocks a second request immediately, before the disabled control has rendered. Applies to shared journal forms, auth/recovery forms, dose recording, and notification actions. | `JournalForm.jsx`, `AuthForm.jsx`, `PasswordRecovery.jsx`, `Doses.jsx`, `Notifications.jsx` |
| Reset links | Reject missing, malformed, or duplicated token/email parameters before showing the reset form. A server-rejected token shows a new-link action instead of leaving a usable submit form. The server still decides whether a token is authentic and unexpired. | `PasswordRecovery.jsx`, `validation.js` |
| Verification resend | Disable the resend button for 60 seconds after success and show the remaining wait. Shared forms also respect the server's `Retry-After` response, with a bounded display countdown. Changing tabs cannot bypass the backend limit. | `CareConnections.jsx`, `JournalForm.jsx` |
| Schedule dates | The end date cannot precede the selected start. Creation cannot start before today. Editing retains support for historical start dates. | `Medications.jsx` |
| Small controls | Ignore caregiver search prefixes longer than 254 characters. Check reminder selections against the available options before submitting and restore an invalid selection. | `CareConnections.jsx`, `Notifications.jsx` |
| Blade forms | Add name/email length limits, new-password minimum/maximum lengths, existing-password maximum lengths, and required password fields where missing. Backend validation continues to cover these forms, including multibyte password limits. | `backend/resources/views/auth/`, `backend/resources/views/profile/partials/` |

Most frontend behavior is in `validateForm(form)`. The form handler calls it before collecting `FormData`. On a Laravel validation error, `showFieldErrors(form, errors)` attaches messages to existing inputs. This avoids a new form library or a separate validation schema for every screen.

## Backend changes

| Area | Change | Main files |
| --- | --- | --- |
| Password input | `PasswordInput` rejects null characters and caps new passwords at 72 UTF-8 bytes to avoid bcrypt's truncation boundary. Login/current-password checks have a larger 4096-byte bound so existing longer passwords keep working. Type checks and `bail` stop malformed values before hashing or credential checks. | `app/Rules/PasswordInput.php`, authentication controllers, `LoginRequest.php`, `ProfileController.php` |
| Email handling | Trim/lowercase string email input before registration, login, profile, and recovery/reset validation. Arrays still fail validation rather than being converted into strings. Unique email rules remain in place. | Auth controllers, `LoginRequest.php`, `ProfileUpdateRequest.php` |
| Medication input | Retain required fields and existing length limits, but stop at the first invalid rule for each field. Only validated fields reach Eloquent. | `MedicationController.php` |
| Schedule input | Require correctly typed time/date strings and a proper weekday list containing distinct allowed strings. Creation retains its today-or-later rule. Existing edit behavior and dose history are preserved. | `MedicationScheduleController.php` |
| Other input | Add type/bail checks to calendar/history dates, pagination, dose status, caregiver search/invitation fields, and preferences. Caregiver IDs must be positive integers. | Journal, calendar, care request, dose, and notification controllers |
| Route IDs | Reject malformed, zero, negative, or oversized `id` and `member` path values before passing them into integer controller arguments. | `routes/api.php` |
| Rate limits | Add or align limits for registration, login, recovery/reset, profile/password changes, confirmation, deletion, and verification resend. Equivalent API and Blade actions share counters; unrelated actions have separate prefixes. | `routes/api.php`, `routes/auth.php`, `routes/web.php` |
| Recovery privacy | Blade forgot-password now gives the same success message for known/unknown email addresses, matching the existing API's generic response. | `PasswordResetLinkController.php` |
| Verification failures | Browser visits to invalid/expired caregiver links get a readable page with a Care team link. JSON callers retain the 403 response. | `bootstrap/app.php`, `auth/verification-link-error.blade.php` |
| Comments and formatting | Keep added comments short and lowercase; normalize descriptive auth comments and correct the touched PHP formatting. | Modified auth files and routes |

For new schedules, the earliest start is today. Edits can correct historical start dates. The existing generation cursor ensures that changing that date does not create arbitrary past dose records; a regression test verifies this behavior.

## Verification and password recovery

The application uses signed caregiver verification links and password-reset tokens. It does not introduce a numeric OTP system.

Existing verification protections remain: a signed expiring URL, an email hash tied to the user, and an event only when verification changes. Opening a previously successful verification link again is harmless and does not verify twice. An email change invalidates the old link's email hash. Reset tokens remain account-bound, expire after the configured period, and are consumed by a successful reset.

New checks cover token format, malformed browser parameters, resend throttling, clear browser errors, shared API/Blade limits, and generic recovery responses. Tests also verify that queued verification mail is discarded once the account is verified and queued reset mail is discarded after its token is replaced.

## Security findings addressed

| ID | Priority | Evidence and fix |
| --- | --- | --- |
| V1 | Medium | Some password/current-password actions accepted untyped or unbounded input before authentication/hashing. Shared `PasswordInput::validate()` (`backend/app/Rules/PasswordInput.php:12`), `string`, and `bail` rules now reject malformed values and constrain lengths. |
| V2 | Medium | Equivalent web authentication/recovery routes did not all have API-equivalent limits, and unprefixed throttles could share unrelated counters. `backend/routes/api.php:30` and `backend/routes/auth.php` now use matched, action-specific limits. |
| V3 | Low | Blade recovery responses distinguished an unknown email from a known one. `PasswordResetLinkController::store()` (`backend/app/Http/Controllers/Auth/PasswordResetLinkController.php:48`) now gives both the same acknowledgment. |
| V4 | Low | Oversized numeric IDs could reach typed integer action arguments, and several frontend forms sent avoidably invalid input. `backend/routes/api.php:21` and `validateForm()` (`frontend/src/validation.js:9`) now reject those values earlier. |

Server authorization, CSRF protection, scoped model binding, validated-field writes, and transaction boundaries remain in place. Existing permission/history tests pass alongside the new cases. No database migration or package dependency was added.

## Validation performed

- Backend: 95 tests passed with 718 assertions. This includes 39 added cases in `ValidationTest.php` and `Auth/VerificationValidationTest.php`.
- Browser: 13 automated Chromium checks passed against the actual React interface with mocked API responses. They cover blank input, password mismatch/length, duplicate submits, field-error recovery, malformed/expired reset links, medication and schedule forms, historical schedule edits, resend cooldown, settings, and shared field validation.
- Frontend lint and production build passed.
- PHP formatting and the Blade production build passed. The route comparison preserved all 56 method/path/action/name definitions, including 32 API entries. Middleware changes add or separate rate limits.

The tests use isolated database records and simulated mail delivery. They do not test real inbox delivery through Brevo. Browser API mocks verify frontend behavior; Laravel tests verify server behavior separately.

Run backend checks with `php artisan test --compact` and `php vendor/bin/pint --dirty --test` from `backend/`. Run `npm run lint` and `npm run build` from `frontend/`. The browser checks also exercise that failed validation does not send a request and that successful schedule submission keeps the expected JSON shape.
