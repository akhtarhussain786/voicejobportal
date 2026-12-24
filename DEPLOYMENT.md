# Deployment & Go-Live Checklist

This takes the project from "code complete" to "real candidates and recruiters can use it."
Items marked **(needs account/credentials)** require something only you can provide.

## 1. Backend (cPanel shared hosting)

1. Create a MySQL database + user in cPanel; grant the user all privileges on it.
2. Import the schema and seed data (phpMyAdmin → Import, or shell):
   ```
   mysql -u DBUSER -p DBNAME < backend/schema.sql
   mysql -u DBUSER -p DBNAME < backend/seed.sql
   ```
   `seed.sql` creates the admin, a sample recruiter/seeker, 15 categories, 20 Bihar
   cities, and 10 demo jobs.
3. Upload the `backend/` folder to the host (e.g. `public_html/backend`).
4. Copy `backend/.env.production.example` → `backend/.env` and fill in real values:
   - `APP_ENV=production`, `APP_DEBUG=false`, real `APP_URL`.
   - Database credentials from step 1.
   - A fresh `JWT_SECRET`: `php -r "echo bin2hex(random_bytes(48));"`.
   - **(needs account)** `SMS_GATEWAY=fast2sms` + `FAST2SMS_API_KEY` from a paid
     Fast2SMS plan. Set `OTP_DEV_MODE=false`.
5. Ensure `backend/.env`, `backend/storage/` and `backend/uploads/` are writable and
   **not** web-listable. Confirm `backend/.env` is never served (it is gitignored; the
   host should also deny direct access).
6. Run `composer install --no-dev` in `backend/` so `vendor/` (firebase/php-jwt) exists.
7. Smoke-test the API: `GET {APP_URL}/api/v1/categories` should return JSON.

## 2. Admin first login

- Log in at `backend/admin/login.php` with the seeded admin
  (`admin@voicejobportal.in` — **change this password immediately**).
- Approve the sample recruiter (or any new recruiter) from Dashboard → Recruiters.
  (The dashboard "Approve" button is now a proper CSRF POST.)

## 3. Mobile app

1. In `mobile-app/lib/core/constants/api_constants.dart`, set the production
   `baseUrl` to `https://yourdomain.in/backend/api/v1` (or set it at runtime via the
   in-app server-settings dialog on the welcome screen).
2. Build a release APK:
   ```
   cd mobile-app
   flutter pub get
   flutter build apk --release
   ```
3. **Test the full flow on a real device** (this has not been done yet):
   - Seeker: register → OTP (real SMS) → voice onboarding → see matched jobs → apply.
   - Recruiter: register → wait for admin approval → post a job → see applicants.

## 4. Push notifications (optional) **(needs account)**

In-app notifications work with no setup. For phone push:
1. Create a Firebase project; add an Android app; download a **service-account JSON**.
2. On the server set `FCM_PROJECT_ID` and `FCM_CREDENTIALS_PATH` (absolute path to the
   JSON) in `.env`. `PushService` then dispatches via FCM HTTP v1 automatically from the
   admin Announcements page.
3. The mobile app must register device tokens (POST to a device-token endpoint) — this
   client-side FCM registration is not yet wired in the app.

## 5. Security hardening

- Rotate the seeded admin/sub-admin passwords.
- The previous default `JWT_SECRET` is still in git history. If that is a concern,
  scrub it with `git filter-repo` and force-push (destructive — coordinate first).
- Review `CORS_ALLOWED_ORIGINS` and lock it down if the API is only for your app.

## Status summary

- **Code:** complete; 80/80 backend tests pass; `flutter analyze` clean of errors/warnings.
- **Blocking go-live (external):** Fast2SMS plan, live host + DB, a real-device test pass.
