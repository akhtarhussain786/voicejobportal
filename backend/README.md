# Voice-First Job Portal — Stage 1 & Stage 2 Backend & Admin Panel

Comprehensive backend and management suite for the **Voice-First Job Portal**:
1. **Stage 1**: High-performance PHP 8.x REST API with MySQL schema, plain MVC architecture, JWT authentication via `firebase/php-jwt`, and cPanel shared hosting compatibility.
2. **Stage 2**: Responsive Server-Rendered Administration Panel (`/backend/admin`) with Bootstrap 5, Chart.js, DataTables, PHP native session timeout, CSRF protection, and granular Sub-Admin Role-Based Access Control (RBAC).

---

## 📁 Directory Structure

```text
voicejobportal/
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
│   │   └── .htaccess                 # Disables PHP script execution in uploads
│   ├── tests/
│   │   ├── run_tests.php             # Stage 1 API test suite (17 assertions)
│   │   └── run_admin_tests.php       # Stage 2 Admin Panel test suite (14 assertions)
│   ├── vendor/                       # Included Composer dependencies
│   ├── .env.example                  # Environment configuration template
│   ├── .env                          # Active environment config
│   ├── .htaccess                     # Root backend protection & routing
│   ├── schema.sql                    # 13 MySQL tables with indexes & FKs
│   ├── seed.sql                      # Seed data: Admin, Sub-admin, 15 categories, 20 cities, 10 jobs
│   └── composer.json                 # Composer definition (firebase/php-jwt)
├── Voice_Job_Portal_Stage1.postman_collection.json # Postman v2.1 collection
├── .htaccess                         # Optional public_html rewrite rules
└── README.md                         # Documentation & deployment guide
```

---

## 🔑 Default Administrator Credentials

| Role | Email / Mobile | Password | Granted Permissions |
| :--- | :--- | :--- | :--- |
| **Super Admin** | `admin@voicejobportal.in` *(or `9999999999`)* | `admin123` | **Full Universal Access** |
| **Sub-Admin** | `subadmin@voicejobportal.in` *(or `9888888888`)* | `subadmin123` | `manage_seekers`, `manage_recruiters`, `manage_jobs`, `manage_applications`, `view_logs` |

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
