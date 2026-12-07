# KalingaRx

KalingaRx helps patients and family caregivers keep one shared record of medication schedules and doses. The project supports SDG 3, Good Health and Well-being, by helping families see what was scheduled, what was recorded, and where a follow-up may be needed.

Laravel and SQLite store the journal. React provides the interactive workspace, and Blade and Tailwind provide the printable plan and a server-rendered plan directory. See the [assessment and demo guide](docs/assessment.md) and [API reference](docs/api.md).

## Run locally

1. In `backend/` on a fresh clone, install the dependencies, initialize SQLite, and compile the Blade styles.

   ```powershell
   composer install
   Copy-Item .env.example .env
   php artisan key:generate
   if (!(Test-Path database/database.sqlite)) { New-Item database/database.sqlite -ItemType File }
   php artisan migrate
   npm ci
   npm run build
   ```

2. In `frontend/`, run `npm ci` on first setup. From `backend/`, run `composer run dev`. This starts the Laravel API, React, the notification queue worker, and the reminder scheduler together. Stop them with Ctrl+C.
3. Open the [KalingaRx landing page](http://localhost:5173). Registration and sign-in open the dashboard. Register a patient account and a family caregiver account with different emails, using separate browser profiles or a private window to try both at once.

Vite forwards `/api`, `/plans`, and `/build` to Laravel so the journal and printable plan share the same session. To change the backend address, copy `frontend/.env.example` to `frontend/.env.local` and set `API_PROXY_TARGET`. A host serving `dist` needs the same forwarding and an index fallback for React routes.

Run `npm run lint` and `npm run build` in `frontend/` for the frontend checks.

## Use the medication journal

1. Register a family caregiver and open the verification email. The caregiver can then enter the patient's registered email in **Connect with a patient**. The patient opens their dashboard and taps **Allow** or **Decline**. Alternatively, a patient can type at least three characters of the caregiver's email in **Care team**, select a verified match, and send an invitation. The caregiver accepts it from their dashboard. Either person can cancel an outgoing request or remove an existing connection.
2. As the caregiver, select the linked patient, open **Medications**, and add the name, dosage and frequency. Use **Add schedule** for each daily dose time. Set an end date equal to the start date for a single dose, or select weekdays for a recurring schedule.
3. As the patient, open **Dashboard** and mark a dose **Taken** or **Missed** in today’s schedule. Both accounts can review it in **Dose history**. Earlier unmarked doses remain pending and can be recorded there. On smaller screens, the menu button opens the journal navigation.

Schedules follow the journal timezone, which defaults to `Asia/Manila` and can be set with `JOURNAL_TIMEZONE` in the backend environment. Recorded doses retain their original details when medications or schedules change.

## Review a week

Open **Dose history** to see seven days ending today in the journal timezone. Use **Previous week** and **Next week** to browse consecutive weeks, or **Last 7 days** to return. Each day shows how many scheduled doses have a recorded status, including both taken and missed. Select a day to see details. Patients can record pending doses there. Linked caregivers can review the same week for the selected patient.

## Recover an account

Select **Forgot password?** on the sign-in page. The email link works once and expires after one hour. Set a new password, then sign in again. The database session driver clears existing sessions for that account on a successful reset.

## Notifications

Open the bell beside the account icon. Patients see schedule changes and reminders for pending doses. Linked caregivers see when a patient grants access or records a dose. Each account can mark one or all updates as read and toggle **Also send updates by email**. Removing a caregiver clears that patient's updates from the caregiver's inbox and suppresses queued emails for them.

The scheduler checks every minute. Patients can open the bell and expand **Notification settings** to allow late reminders for 5, 15, 30 or 60 minutes after the scheduled time. The default is 15 minutes. This controls how far back the scheduler checks for pending doses when it starts late. Each dose gets at most one reminder. Older unrecorded doses stay in dose history. The open browser refreshes the inbox each minute, when returning to the tab, and when opening the bell.

With no API key configured, demonstration emails go to the Laravel log. Adding a Brevo API key enables transactional email. Set `FRONTEND_URL` to the address recipients can reach and restart the worker after changing settings. Journal alerts direct recipients to sign in for medication details.

If running the two web servers separately, also run `php artisan schedule:work` and `php artisan queue:work --tries=3` from `backend/`. An existing checkout needs `php artisan migrate` and `npm run build` in `backend/` after updating.

## Connect the Brevo email API

Use the KalingaRx key from Brevo’s **API keys & MCP** tab and an authorized sender address. Set these in your local `backend/.env`. [Brevo transactional email API](https://developers.brevo.com/reference/send-transac-email)

```dotenv
BREVO_API_KEY=
BREVO_SENDER_EMAIL=your-verified-sender@example.com
BREVO_SENDER_NAME=KalingaRx
BREVO_REQUEST_TIMEOUT_SECONDS=10
```

Paste the full key after `BREVO_API_KEY=`. Leave `MAIL_MAILER` unset to select Brevo automatically when the key is present. An explicit `MAIL_MAILER=log` keeps messages local. Keep the key in the ignored backend environment file.

Stop the dev command, run `php artisan config:clear` in `backend/`, then run `composer run dev` to reload the queue worker. Use **Resend verification email** on an unverified caregiver account you control. Check your inbox and Brevo’s transactional logs for delivery. A localhost verification link opens on the development computer.
