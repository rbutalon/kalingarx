# KalingaRx

The Laravel API in `backend/` handles account validation and sessions using SQLite. The React/Vite app in `frontend/` calls the API with Axios.

## Run locally

1. In `backend/` on a fresh clone, run the PowerShell commands below to install the backend and initialize SQLite. Then run `php artisan serve --host=127.0.0.1 --port=8000` to start the API.

   ```powershell
   composer install
   Copy-Item .env.example .env
   php artisan key:generate
   if (!(Test-Path database/database.sqlite)) { New-Item database/database.sqlite -ItemType File }
   php artisan migrate
   ```

2. In a second terminal, open `frontend/`, run `npm ci` on first setup, then `npm run dev`.
3. Open the [KalingaRx landing page](http://localhost:5173). Registration and sign-in open the dashboard. Register a patient account and a family caregiver account with different emails, using separate browser profiles or a private window to try both at once.

Vite forwards `/api` to Laravel, so the browser can use Laravel's session and CSRF cookies on the same origin. To change the backend address, copy `.env.example` to `.env.local` and set `API_PROXY_TARGET`. A production host serving `dist` needs the same `/api` forwarding and an index fallback for frontend routes.

Run `npm run lint` and `npm run build` in `frontend/` for the frontend checks.

## Use the medication journal

1. As the patient, open **Care team**, enter the caregiver’s registered email, and select **Grant access**. Remove access here at any time.
2. As the caregiver, select the linked patient, open **Medications**, and add the name, dosage and frequency. Use **Add schedule** for each daily dose time. Set an end date equal to the start date for a single dose, or select weekdays for a recurring schedule.
3. As the patient, open **Dashboard** and mark a dose **Taken** or **Missed** in today’s schedule. Both accounts can review it in **Dose history**. Earlier unmarked doses remain pending and can be recorded there. On smaller screens, the menu button opens the journal navigation.

Schedules follow the journal timezone, which defaults to `Asia/Manila` and can be set with `JOURNAL_TIMEZONE` in the backend environment. Recorded doses retain their original details when medications or schedules change.
