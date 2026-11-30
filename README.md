# Voice-First Job Portal — Complete Platform (Stages 1, 2, 3 & 4)

Comprehensive end-to-end platform for the **Voice-First Job Portal**:
1. **Stage 1**: High-performance PHP 8.x REST API with MySQL schema, plain MVC architecture, JWT authentication via `firebase/php-jwt`, and cPanel shared hosting compatibility.
2. **Stage 2**: Responsive Server-Rendered Administration Panel (`/backend/admin`) with Bootstrap 5, Chart.js, DataTables, PHP native session timeout, CSRF protection, and granular Sub-Admin Role-Based Access Control (RBAC).
3. **Stage 3**: Server-Rendered Recruiter & Employer Panel (`/backend/recruiter`) with self-registration & ID verification, approval pending gates, recruitment metrics dashboard, strict multi-tenancy job management, candidate applicant tracking with click-to-call, CSV export, and admin job approval policy integration.
4. **Stage 4**: Hindi-First Flutter Mobile App (`/mobile-app`) for blue-collar job seekers, featuring a 14-question voice onboarding interview, Devanagari & verbal Hindi numbers parser, voice search (*"पटना में ड्राइवर का काम"*), TTS audio narration of job cards, voice apply confirmation, and offline-first SQLite caching & queue sync.

---

## 📁 Directory Structure

```text
voicejobportal/
├── mobile-app/                       # Stage 4 Flutter Mobile App (Hindi-First)
│   ├── android/
│   │   └── app/src/main/
│   │       └── AndroidManifest.xml   # Audio, Internet & STT/TTS queries
│   ├── lib/
│   │   ├── core/
│   │   │   ├── constants/            # API endpoints & 14 Hindi voice questions
│   │   │   ├── theme/                # Emerald palette & large typography
│   │   │   └── utils/                # Hindi numbers & voice search query parser
│   │   ├── models/                   # User, Seeker, Job, Application models
│   │   ├── services/                 # Dio API, FlutterTTS, SpeechToText, SQLite Offline
│   │   ├── providers/                # Auth, Voice Onboarding, Jobs, Locale providers
│   │   ├── screens/                  # Splash, Login, OTP, Voice Onboarding, Home, Detail, Apps, Profile
│   │   ├── widgets/                  # Pulsing Mic, Speaker play, Job card, Voice confirm dialog
│   │   └── main.dart                 # App entry point & MultiProvider
│   ├── test/                         # Voice logic unit test suite (17 assertions)
│   ├── pubspec.yaml                  # Flutter package dependencies
│   └── README.md                     # Mobile app setup & build guide
├── backend/
│   ├── admin/                        # Stage 2 Admin Control Panel
│   │   ├── includes/
│   │   │   ├── auth.php              # Session manager, 30-min timeout, CSRF, RBAC
│   │   │   ├── header.php            # Bootstrap 5, Chart.js, DataTables includes
│   │   │   ├── sidebar.php           # Sleek sidebar with permission-gated navigation
│   │   │   ├── navbar.php            # Top navbar with user profile dropdown & toggler
│   │   │   ├── footer.php            # Scripts & auto-initialization
│   │   │   └── 403.php               # Access denied template for unauthorized sub-admins
│   │   ├── index.php                 # Administrative Dashboard with live charts & metrics
│   │   ├── login.php                 # Admin/Subadmin login with password_verify & CSRF
│   │   ├── logout.php                # Session destruction & activity logger
│   │   ├── seekers.php               # Candidate directory, filters, block/unblock, CSV export
│   │   ├── seeker-view.php           # Full candidate profile view & application history
│   │   ├── recruiters.php            # Employer verification, approvals, suspensions
│   │   ├── recruiter-view.php        # Recruiter details, posted jobs & candidate applicants
│   │   ├── jobs.php                  # Job listings moderation & featured status toggle
│   │   ├── job-edit.php              # Comprehensive job posting editor
│   │   ├── applications.php          # Application tracking with recruitment stage updates
│   │   ├── categories.php            # Master vocational skills & categories management
│   │   ├── cities.php                # Master regional Bihar cities & districts directory
│   │   ├── announcements.php         # Broadcast announcements & FCM mobile push hook
│   │   ├── subadmins.php             # Sub-administrators list with assigned RBAC badges
│   │   ├── subadmin-edit.php         # Sub-admin creator/editor with 8 permission checkboxes
│   │   ├── activity-logs.php         # System audit trail & forensic activity viewer
│   │   └── reports.php               # Platform conversion funnel & regional demand reports
│   ├── recruiter/                    # Stage 3 Recruiter & Employer Panel
│   │   ├── includes/
│   │   │   ├── auth.php              # Recruiter session, 30-min timeout, approval check, CSRF
│   │   │   ├── header.php            # Modern brand header, DataTables & Chart.js includes
│   │   │   ├── sidebar.php           # Employer menu (Dashboard, Jobs, Post Job, Applicants)
│   │   │   ├── navbar.php            # Recruiter topbar with quick CTA & user dropdown
│   │   │   └── footer.php            # Responsive DataTables & charts initialization
│   │   ├── index.php                 # Recruiter Dashboard (metrics, charts, recent applicants)
│   │   ├── register.php              # Employer self-registration & ID proof document upload
│   │   ├── pending.php               # Approval Pending verification screen
│   │   ├── login.php                 # Recruiter sign-in with password_verify & CSRF
│   │   ├── logout.php                # Recruiter sign-out & activity logger
│   │   ├── forgot-password.php       # Password reset via mobile/email OTP
│   │   ├── jobs.php                  # Recruiter's jobs list, status filters, pause/resume/delete
│   │   ├── job-create.php            # Post new job with admin approval check policy
│   │   ├── job-edit.php              # Edit job opening details & vacancies
│   │   ├── applicants.php            # Candidate applicant tracking, filters, click-to-call, CSV export
│   │   ├── profile.php               # Company profile editor & ID proof document manager
│   │   └── change-password.php       # Secure password update
│   ├── api/
│   │   ├── v1/
│   │   │   ├── .htaccess             # Apache rewrite rules for /api/v1/
│   │   │   └── index.php             # Front controller & route definitions
│   │   ├── .htaccess                 # API directory rewrite rules
│   │   └── index.php                 # API forwarder
│   ├── config/
│   │   └── config.php                # Central configuration & .env parser
│   ├── core/
│   │   ├── Database.php              # PDO singleton (MySQL + SQLite support)
│   │   ├── Request.php               # HTTP request parser & header reader
│   │   ├── Response.php              # Standard JSON responder with CORS
│   │   ├── Router.php                # REST router with route parameters & CORS
│   │   ├── JWTHandler.php            # Firebase JWT encoder/decoder
│   │   ├── Validator.php             # Data validation & file upload checks
│   │   ├── ErrorHandler.php          # Central error, exception & shutdown handler
│   │   ├── RateLimiter.php           # File-based rate limiter (cPanel friendly)
│   │   ├── SmsGatewayInterface.php   # Pluggable SMS gateway contract
│   │   ├── MockSmsGateway.php        # Dev mode SMS logger
│   │   ├── Fast2SmsGateway.php       # Production Indian SMS gateway (Fast2SMS)
│   │   ├── SmsService.php            # SMS gateway factory
│   │   └── AuthMiddleware.php        # JWT Bearer token authentication & RBAC
│   ├── models/
│   │   ├── User.php                  # User entity & credentials
│   │   ├── SeekerProfile.php         # Seeker bio, skills, salary, tools, photo
│   │   ├── RecruiterProfile.php      # Recruiter company details & verification
│   │   ├── Job.php                   # Jobs catalog & multi-filter search
│   │   ├── Application.php           # Job applications & status tracking
│   │   ├── Category.php              # 15 vocational job categories
│   │   ├── City.php                  # 20 Bihar cities and districts
│   │   ├── Otp.php                   # OTP generation, storage & verification
│   │   ├── Notification.php          # System & push notifications
│   │   ├── Setting.php               # Dynamic system settings & feature policies
│   │   ├── ActivityLog.php           # Security & audit activity logs
│   │   └── DeviceToken.php           # FCM push notification tokens
│   ├── controllers/
│   │   ├── AuthController.php        # send-otp, verify-otp, JWT issuance
│   │   ├── SeekerController.php      # profile, photo upload, applications
│   │   ├── JobController.php         # jobs list (filters), job detail, apply
│   │   ├── MetaController.php        # categories, cities
│   │   └── DeviceController.php      # FCM device token registration
│   ├── uploads/
│   │   ├── seekers/                  # Uploaded seeker profile photos
│   │   ├── recruiters/               # Uploaded employer ID proofs & certificates
│   │   └── .htaccess                 # Disables PHP script execution in uploads
│   ├── tests/
│   │   ├── run_tests.php             # Stage 1 API test suite (17 assertions)
│   │   ├── run_admin_tests.php       # Stage 2 Admin Panel test suite (14 assertions)
│   │   └── run_recruiter_tests.php   # Stage 3 Recruiter Panel test suite (16 assertions)
│   ├── vendor/                       # Included Composer dependencies
│   ├── .env.example                  # Environment configuration template
│   ├── .env                          # Active environment config
│   ├── .htaccess                     # Root backend protection & routing
│   ├── schema.sql                    # 13 MySQL tables with indexes & FKs
│   ├── seed.sql                      # Seed data: Admin, Sub-admin, Recruiter, 15 categories, 20 cities, 10 jobs
│   └── composer.json                 # Composer definition (firebase/php-jwt)
├── Voice_Job_Portal_Stage1.postman_collection.json # Postman v2.1 collection
├── .htaccess                         # Optional public_html rewrite rules
└── README.md                         # Documentation & deployment guide
```

---

## 🔑 Default Portal Credentials

| Role | Email / Mobile | Password | Access / Notes |
| :--- | :--- | :--- | :--- |
| **Super Admin** | `admin@voicejobportal.in` *(or `9999999999`)* | `admin123` | **Full Universal Access** (`/backend/admin`) |
| **Sub-Admin** | `subadmin@voicejobportal.in` *(or `9888888888`)* | `subadmin123` | Granted permissions: seekers, recruiters, jobs, applications, logs |
| **Seeded Recruiter** | `ramesh@biharlogistics.in` *(or `9876543210`)* | `recruiter123` | Approved Recruiter (`/backend/recruiter`) |
| **Job Seeker** | `9123456780` | Mock OTP `123456` | Voice/REST API candidate user |

---

## 🛡️ Sub-Admin Granular RBAC Permissions

Sub-administrators can have individual module permissions assigned via checkboxes in `subadmin-edit.php`:

1. `manage_seekers`: Access candidate directory, full profiles, block/unblock, delete, and CSV/Excel export.
2. `manage_recruiters`: Review employer registration, approve, reject, or suspend company accounts.
3. `manage_jobs`: Moderate job postings, edit parameters, pause, close, or feature listings.
4. `manage_applications`: Review candidates, change recruitment stages (applied, shortlisted, hired, rejected).
5. `manage_master`: Create and edit vocational skills/categories and regional Bihar cities/districts.
6. `send_announcements`: Broadcast notifications to seekers/recruiters and trigger FCM push alerts.
7. `manage_subadmins`: Create, modify, and delete other sub-administrator accounts (Super Admin only by default).
8. `view_logs`: View forensic activity audit trails and statistical reports.

---

## 💼 Stage 3: Employer & Recruiter Panel Details

The recruiter panel operates under `/backend/recruiter/` on top of the shared backend database and models:

### 1. Self-Registration & Document Verification
- Employers register at `register.php` with Company Name, Contact Person, Mobile, Email, Password, and mandatory business ID proof upload (PDF/JPG/PNG, up to 5MB saved in `backend/uploads/recruiters/`).
- Initial status defaults to `pending` review.
- While unapproved, the recruiter is held at `pending.php` with informative status cards and review timelines.

### 2. Recruiter Dashboard (`index.php`)
- Displays real-time metrics: Active Jobs, Total Applicants, Shortlisted Candidates, Hired Workers, and Open Vacancies.
- Visual Chart.js graphs:
  - **Bar Chart**: Applicants & Vacancies per Job opening.
  - **Doughnut Chart**: Candidate recruitment funnel pipeline (`Applied`, `Shortlisted`, `Hired`, `Rejected`).
- Recent applicants table with quick actions and direct call links.

### 3. Strict Multi-Tenancy Job Management (`jobs.php`, `job-create.php`, `job-edit.php`)
- Strict data isolation: All queries filter by `WHERE recruiter_id = :session_recruiter_id`. Recruiters can never view, edit, or delete another employer's postings.
- Quick lifecycle actions: Post, Edit, Pause, Resume, Close, and Delete.
- **Admin Approval Integration**: When `Setting::isJobApprovalRequired()` is enabled in the Admin Panel, new jobs are posted with status `pending` awaiting admin review. When disabled, postings become immediately `active`.

### 4. Candidate Applicant Tracking (`applicants.php`)
- Candidates applying to the recruiter's jobs appear in real-time.
- Multi-dimensional filters: Filter by Job Posting, Application Status, City, and Minimum Experience.
- **Click-to-Call**: Direct dial button (`tel:<mobile>`) allowing recruiters to contact voice seekers instantly.
- **Candidate Profile Modal**: Full bio view (trade skill, experience years, expected salary, availability, education, previous employer, and vehicle/tools ownership).
- **Hiring Pipeline Actions**: Recruiter can shortlist, hire, or reject applicants. Updating status automatically logs activity and dispatches in-app notifications to the job seeker.
- **Excel / CSV Export**: Instant download of applicant spreadsheets with UTF-8 BOM encoding for Excel compatibility.

### 5. Profile & Security Management (`profile.php`, `change-password.php`)
- Company profile editing and re-upload of verified credentials.
- Secure password changes requiring current password verification with `password_verify()`.

---

## 🗄️ Database Architecture (`schema.sql` & `seed.sql`)

### Tables (14 Total)
> In addition to the 12 below, the schema also defines **`admin_permissions`** (per-admin RBAC grants) and **`system_settings`** (dynamic feature policies such as `job_approval_required`).

1. **`users`**: `id`, `mobile` (unique), `role` (`seeker`, `recruiter`, `admin`, `subadmin`), `status` (`active`, `inactive`, `suspended`, `pending`), timestamps.
2. **`seeker_profiles`**: `user_id` (FK), `name`, `age`, `gender`, `mobile`, `city`, `district`, `skill`, `experience_years`, `prev_employer`, `expected_salary`, `preferred_location`, `availability`, `education`, `has_vehicle_tools`, `photo`, timestamps.
3. **`recruiter_profiles`**: `user_id` (FK), `company`, `contact_person`, `mobile`, `email`, `id_proof`, `approval_status`, timestamps.
4. **`jobs`**: `recruiter_id` (FK), `title`, `category_id` (FK), `description`, `vacancies`, `salary_min`, `salary_max`, `city`, `district`, `experience_required`, `shift` (`day`, `night`, `rotational`, `flexible`), `last_date`, `status` (`pending`, `active`, `paused`, `closed`), `featured`, timestamps.
5. **`applications`**: `job_id` (FK), `seeker_id` (FK), `status` (`applied`, `shortlisted`, `rejected`, `hired`), `applied_at`, unique `(job_id, seeker_id)`.
6. **`categories`**: `id`, `name`, `slug` (unique), `icon`, `status`.
7. **`cities`**: `id`, `name`, `district`, `state` ('Bihar'), `status`.
8. **`otps`**: `id`, `mobile`, `otp_code`, `role`, `expires_at`, `is_verified`, `ip_address`, timestamps.
9. **`notifications`**: `id`, `user_id` (FK), `title`, `message`, `type`, `is_read`, timestamps.
10. **`activity_logs`**: `id`, `user_id` (FK null), `action`, `details`, `ip_address`, `user_agent`, timestamps.
11. **`roles_permissions`**: `role`, `permission`, unique `(role, permission)`.
12. **`device_tokens`**: `user_id` (FK null), `fcm_token` (unique), `device_type`, timestamps.

### Performance Indexes
- `seeker_profiles`: `skill`, `city`, `district`, `created_at`
- `jobs`: `city`, `district`, `status`, `salary_min`, `salary_max`, `featured`, `created_at`
- `users`: `role`, `status`, `created_at`
- `applications`: `status`, `created_at`
- `otps`: `mobile`, `expires_at`, `created_at`

### Seed Data Included
- **1 Administrator User**: Mobile `9999999999`.
- **1 Sample Recruiter**: Mobile `9876543210` (*Bihar Logistics & Services Pvt Ltd*).
- **15 Categories**: Commercial Driver, Certified Welder, Cook / Chef, Mason / Mistri, Electrician, Security Guard, Plumber, Carpenter, Painter, Tailor, Auto Mechanic, Delivery Executive, Housekeeping & Cleaner, Construction Helper, Security Supervisor.
- **20 Bihar Cities**: Patna, Gaya, Bhagalpur, Muzaffarpur, Purnia, Darbhanga, Bihar Sharif, Arrah, Begusarai, Katihar, Munger, Chhapra, Danapur, Saharsa, Sasaram, Hajipur, Dehri, Bettiah, Motihari, Siwan.
- **10 Sample Active Jobs**: Realistic blue-collar jobs with salary bands, shifts, and descriptions across Bihar cities.

---

## 🚀 cPanel Shared Hosting Setup Guide

### 1. Database Setup via cPanel
1. Log into your **cPanel** dashboard.
2. Open **MySQL Database Wizard**:
   - Create a database: e.g., `username_voicejobportal`.
   - Create a user: e.g., `username_vjpuser` with a strong password.
   - Assign user to the database with **ALL PRIVILEGES**.
3. Open **phpMyAdmin** from cPanel:
   - Select your new database.
   - Click the **Import** tab.
   - Choose `backend/schema.sql` and click **Go**.
   - Choose `backend/seed.sql` and click **Go**.

### 2. Upload Backend Files
1. In cPanel **File Manager**, navigate to `public_html` (or your desired subdomain/subfolder, e.g. `public_html/backend`).
2. Upload the `backend/` folder (including `vendor/`, `api/`, `config/`, `core/`, `models/`, `controllers/`, `uploads/`, `.htaccess`, and `.env`).
3. Set folder permissions:
   - Standard folders: `755`
   - Files: `644`
   - `backend/uploads/seekers/`: `775` (or writable by web server)

### 3. Configure `.env`
Edit `/backend/.env` with your cPanel MySQL credentials:
```ini
APP_ENV=production
APP_DEBUG=false
APP_URL=https://yourdomain.com/backend
API_BASE_PATH=/backend/api/v1

DB_DRIVER=mysql
DB_HOST=localhost
DB_PORT=3306
DB_NAME=username_voicejobportal
DB_USER=username_vjpuser
DB_PASS=your_strong_password
DB_CHARSET=utf8mb4

JWT_SECRET=PutA64CharRandomSecretKeyHereForProduction!
JWT_ALGORITHM=HS256
JWT_EXPIRY_SECONDS=604800

SMS_GATEWAY=fast2sms
FAST2SMS_API_KEY=your_fast2sms_api_key_here
OTP_DEV_MODE=false
```

### 4. FastCGI & Apache Authorization Header (Included)
On cPanel shared hosting running PHP-FPM or FastCGI, Apache strips the `Authorization` header by default. Our `.htaccess` includes the required rule:
```apache
RewriteCond %{HTTP:Authorization} .
RewriteRule .* - [E=HTTP_AUTHORIZATION:%{HTTP:Authorization}]
```
`Request.php` automatically falls back to `REDIRECT_HTTP_AUTHORIZATION`, ensuring Bearer tokens work out of the box.

---

## 💻 Local Development Setup & Automated Tests

1. Requirements: PHP 8.0+ and MySQL (or XAMPP/WAMP/MariaDB).
2. Start PHP's built-in development server from the repository root:
   ```bash
   # Run REST API Server:
   php -S 127.0.0.1:8000 -t backend/api/v1

   # Or serve the whole backend (Admin + Recruiter + API):
   php -S 127.0.0.1:8000 -t backend
   ```
3. Run the automated test suites (zero daemon dependencies, fast in-memory SQLite):
   ```bash
   # Stage 1: REST API (17 tests)
   php backend/tests/run_tests.php

   # Stage 2: Admin Panel & RBAC (14 tests)
   php backend/tests/run_admin_tests.php

   # Stage 3: Recruiter Panel & Multi-Tenancy (16 tests)
   php backend/tests/run_recruiter_tests.php

   # Stage 4: Recruiter REST API for the mobile app (19 tests)
   php backend/tests/run_recruiter_api_tests.php
   ```

   > **Security note:** `backend/.env` is **git-ignored** and must be created from `backend/.env.example`. Set a unique 64-char `JWT_SECRET` and keep `APP_ENV=production` in production — the config layer force-disables `APP_DEBUG` and `OTP_DEV_MODE` whenever `APP_ENV=production`, so the mock-OTP (`123456`) login path can never be active on a live site.

---

## 📡 REST API Reference (`/api/v1/`)

All responses adhere to the standard JSON envelope:
```json
{
  "status": "success",
  "message": "Human readable message",
  "data": { ... }
}
```

### Summary of Endpoints

| Method | Endpoint | Auth | Description |
| :--- | :--- | :--- | :--- |
| `POST` | `/auth/send-otp` | Public | Send rate-limited OTP to 10-digit mobile |
| `POST` | `/auth/verify-otp` | Public | Verify OTP, register user, return JWT token |
| `GET` | `/seeker/profile` | Bearer (Seeker) | Get authenticated seeker profile |
| `PUT` | `/seeker/profile` | Bearer (Seeker) | Update seeker profile fields |
| `POST` | `/seeker/photo` | Bearer (Seeker) | Upload profile picture (JPEG, PNG, WEBP) |
| `GET` | `/seeker/applications` | Bearer (Seeker) | List jobs applied by seeker |
| `GET` | `/jobs` | Public | Search & filter jobs (skill, city, salary) |
| `GET` | `/jobs/{id}` | Public | Detailed view of a job & company |
| `POST` | `/jobs/{id}/apply` | Bearer (Seeker) | Apply to job (prevents duplicates) |
| `GET` | `/categories` | Public | List 15 active job categories |
| `GET` | `/cities` | Public | List 20 Bihar cities and districts |
| `POST` | `/device/fcm-token` | Optional Bearer | Register FCM push notification token |
| `GET` | `/recruiter/profile` | Bearer (Recruiter, approved) | Authenticated recruiter's company profile |
| `GET` | `/recruiter/dashboard` | Bearer (Recruiter, approved) | Job stats + hiring pipeline + applicants per job |
| `GET` | `/recruiter/jobs` | Bearer (Recruiter, approved) | Recruiter's own jobs (optional `?status=`) |
| `POST` | `/recruiter/jobs` | Bearer (Recruiter, approved) | Create a job (honours admin approval policy) |
| `PUT` | `/recruiter/jobs/{id}` | Bearer (Recruiter, approved) | Edit own job |
| `POST` | `/recruiter/jobs/{id}/status` | Bearer (Recruiter, approved) | Pause / resume / close own job |
| `DELETE` | `/recruiter/jobs/{id}` | Bearer (Recruiter, approved) | Delete own job |
| `GET` | `/recruiter/applicants` | Bearer (Recruiter, approved) | Applicants to own jobs (filterable) |
| `POST` | `/recruiter/applications/{id}/status` | Bearer (Recruiter, approved) | Shortlist / hire / reject an applicant |

> **Recruiter mobile app:** these endpoints power the recruiter role in the Flutter app. A recruiter signs in by choosing **"भर्ती करनी है / Recruiter"** on the login screen; new recruiters start as `pending` and are held on an approval screen until an admin approves them in the Admin Panel. All job/applicant endpoints are strictly scoped to the signed-in recruiter.

---

## 🧪 Sample Request & Response Payloads

### 1. `POST /auth/send-otp`
**Request Body**:
```json
{
  "mobile": "9123456789",
  "role": "seeker"
}
```
**Response (200 OK)**:
```json
{
  "status": "success",
  "message": "OTP sent successfully.",
  "data": {
    "mobile": "9123456789",
    "role": "seeker",
    "expires_in_minutes": 10,
    "gateway": "mock",
    "dev_otp": "123456"
  }
}
```

### 2. `POST /auth/verify-otp`
**Request Body**:
```json
{
  "mobile": "9123456789",
  "otp": "123456"
}
```
**Response (200 OK)**:
```json
{
  "status": "success",
  "message": "OTP verified successfully. Login successful.",
  "data": {
    "token": "eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9...",
    "token_type": "Bearer",
    "expires_in": 604800,
    "is_new_user": true,
    "user": {
      "id": 3,
      "mobile": "9123456789",
      "role": "seeker",
      "status": "active",
      "created_at": "2026-11-27 12:00:00"
    }
  }
}
```

### 3. `GET /seeker/profile`
**Headers**: `Authorization: Bearer <token>`
**Response (200 OK)**:
```json
{
  "status": "success",
  "message": "Seeker profile retrieved successfully.",
  "data": {
    "id": 1,
    "user_id": 3,
    "name": "Suresh Kumar Yadav",
    "age": 28,
    "gender": "male",
    "mobile": "9123456789",
    "city": "Patna",
    "district": "Patna",
    "skill": "Commercial Driver",
    "experience_years": 4.5,
    "prev_employer": "Patna Express Cabs",
    "expected_salary": 20000,
    "preferred_location": "Patna, Danapur, Hajipur",
    "availability": "immediate",
    "education": "10th Pass",
    "has_vehicle_tools": "Has commercial license and bike",
    "photo": "seeker_3_1795762691_b3a83ed0.jpg",
    "photo_url": "http://localhost/backend/uploads/seekers/seeker_3_1795762691_b3a83ed0.jpg"
  }
}
```

### 4. `PUT /seeker/profile`
**Headers**: `Authorization: Bearer <token>`
**Request Body**:
```json
{
  "name": "Suresh Kumar Yadav",
  "age": 28,
  "gender": "male",
  "mobile": "9123456789",
  "city": "Patna",
  "district": "Patna",
  "skill": "Commercial Driver",
  "experience_years": 4.5,
  "expected_salary": 20000,
  "preferred_location": "Patna, Danapur, Hajipur",
  "availability": "immediate",
  "education": "10th Pass",
  "has_vehicle_tools": "Commercial driving license and motorcycle"
}
```
**Response (200 OK)**:
```json
{
  "status": "success",
  "message": "Profile updated successfully.",
  "data": { ... }
}
```

### 5. `POST /seeker/photo`
**Headers**: `Authorization: Bearer <token>`
**Form Data**: `photo`: `(binary image file)`
**Response (200 OK)**:
```json
{
  "status": "success",
  "message": "Photo uploaded successfully.",
  "data": {
    "filename": "seeker_3_1795762691_b3a83ed0.jpg",
    "photo_url": "http://localhost/backend/uploads/seekers/seeker_3_1795762691_b3a83ed0.jpg"
  }
}
```

### 6. `GET /jobs?skill=Driver&city=Patna&salary=15000&page=1`
**Response (200 OK)**:
```json
{
  "status": "success",
  "message": "Jobs retrieved successfully.",
  "data": {
    "items": [
      {
        "id": 1,
        "title": "Heavy Commercial Vehicle Driver",
        "category_id": 1,
        "category_name": "Commercial Driver",
        "category_slug": "driver",
        "company_name": "Bihar Logistics & Services Pvt Ltd",
        "city": "Patna",
        "district": "Patna",
        "vacancies": 5,
        "salary_min": 18000,
        "salary_max": 24000,
        "shift": "day",
        "experience_required": 3.0,
        "featured": 1
      }
    ],
    "pagination": {
      "total": 1,
      "page": 1,
      "per_page": 10,
      "total_pages": 1
    }
  }
}
```

### 7. `POST /jobs/1/apply`
**Headers**: `Authorization: Bearer <token>`
**Response (201 Created)**:
```json
{
  "status": "success",
  "message": "Application submitted successfully.",
  "data": {
    "application_id": 1,
    "job_id": 1,
    "job_title": "Heavy Commercial Vehicle Driver",
    "company_name": "Bihar Logistics & Services Pvt Ltd",
    "status": "applied",
    "applied_at": "2026-11-27 12:30:00"
  }
}
```

### 8. `GET /categories`
**Response (200 OK)**:
```json
{
  "status": "success",
  "message": "Job categories retrieved successfully.",
  "data": {
    "total": 15,
    "categories": [
      {"id": 1, "name": "Commercial Driver", "slug": "driver", "icon": "icon-truck"},
      {"id": 2, "name": "Certified Welder", "slug": "welder", "icon": "icon-flame"},
      {"id": 3, "name": "Cook / Chef", "slug": "cook", "icon": "icon-utensils"}
    ]
  }
}
```

### 9. `GET /cities`
**Response (200 OK)**:
```json
{
  "status": "success",
  "message": "Cities retrieved successfully.",
  "data": {
    "total": 20,
    "state": "Bihar",
    "cities": [
      {"id": 1, "name": "Patna", "district": "Patna", "state": "Bihar"},
      {"id": 2, "name": "Gaya", "district": "Gaya", "state": "Bihar"},
      {"id": 3, "name": "Bhagalpur", "district": "Bhagalpur", "state": "Bihar"}
    ]
  }
}
```

---

## 🔒 Security Architecture

1. **Strict Prepared Statements**: All queries in `Database.php` use native PDO prepared statements (`ATTR_EMULATE_PREPARES => false`). Zero SQL string concatenation.
2. **Input Validation**: `Validator.php` performs type casting, phone format enforcement (`/^[6-9]\d{9}$/`), range checks, and whitelist verification.
3. **File Upload Hardening**:
   - MIME sniffing via `finfo_file(FILEINFO_MIME_TYPE)`.
   - File size ceiling (5MB limit).
   - Unguessable random filenames (`seeker_{id}_{timestamp}_{hex}.ext`).
   - `uploads/.htaccess` disables script execution (`.php`, `.phtml`, `.cgi`, `.sh`, `.exe`).
4. **OTP Rate Limiting**:
   - Sliding window limiter (`RateLimiter.php`) prevents SMS abuse (max 5 requests per 10 minutes per mobile/IP).
5. **CORS & Preflight**:
   - Clean universal handling of `OPTIONS` preflight requests returning 204 No Content with appropriate headers.
6. **Central Error Handler**:
   - `ErrorHandler.php` traps all warnings, notices, and exceptions, converting them into clean JSON responses and masking internal details in production.

---

## 📬 Postman Collection Setup

1. Open Postman.
2. Click **Import** -> select `Voice_Job_Portal_Stage1.postman_collection.json`.
3. The collection includes:
   - Configured environment variables (`base_url`, `bearer_token`, `test_mobile`).
   - Auto-saving script on `Verify OTP & Get JWT Token` that automatically stores the JWT token into `{{bearer_token}}` for all subsequent authenticated requests.
