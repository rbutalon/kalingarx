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
3. Open [KalingaRx](http://localhost:5173). Create an account, reload to check the session, and sign out.

Vite forwards `/api` to Laravel, so the browser can use Laravel's session and CSRF cookies on the same origin. To change the backend address, copy `.env.example` to `.env.local` and set `API_PROXY_TARGET`. A production host serving `dist` needs the same `/api` forwarding and an index fallback for frontend routes.

Run `npm run lint` and `npm run build` in `frontend/` for the frontend checks.
