# CLU26-LMS-IT17 Backend

Backend REST API for the **Chenla University Library Management System** (សាកលវិទ្យាល័យ ចេនឡា).
សម្រាប់ប្រព័ន្ធគ្រប់គ្រងបណ្ណាល័យ សាកលវិទ្យាល័យ ចេនឡា។

- **Frontend repo:** https://github.com/Cheng369khmer/CLU26-LMS-IT17-frontend
- **Stack:** Laravel (PHP) + Laravel Sanctum (API token authentication)

---

## Requirements

- PHP 8.2 or newer
- Composer
- A database server (MySQL / MariaDB, e.g. via XAMPP or Laragon)
- Node.js and npm (only if you build Laravel's own assets)

---

## Installation

```bash
# 1. Clone the repository
git clone https://github.com/Cheng369khmer/CLU26-LMS-IT17-backend.git
cd CLU26-LMS-IT17-backend

# 2. Install PHP dependencies
composer install

# 3. Create your environment file
cp .env.example .env          # Windows PowerShell: copy .env.example .env

# 4. Generate the application key
php artisan key:generate
```

### Configure the database

Create an empty database, then edit `.env` and set your own values:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=your_database_name
DB_USERNAME=your_username
DB_PASSWORD=your_password
```

> Never commit your `.env` file. It contains passwords and the `APP_KEY`.
> It is already listed in `.gitignore`.

### Run migrations

```bash
php artisan migrate
```

Optional (if seeders are filled in):

```bash
php artisan db:seed
```

### Start the server

```bash
php artisan serve
```

The API is available at `http://127.0.0.1:8000`.

---

## Connecting with the Frontend

1. Start the backend: `php artisan serve` (port `8000`)
2. Start the frontend: `npm run dev` (port `5173`) in the frontend repo
3. CORS is configured in `config/cors.php`. Make sure `http://localhost:5173` is allowed.

---

## Project Structure

```
app/            Models, controllers and application logic
bootstrap/      Framework bootstrap files
config/         Configuration (cors.php, sanctum.php, ...)
database/       Migrations, factories, seeders
public/         Public entry point (index.php)
routes/
  api.php       API routes (used by the Vue frontend)
  web.php       Web routes
storage/        Logs, cache, uploaded files
tests/          Feature and unit tests
```

---

## API

Routes are defined in `routes/api.php` (all start with `/api`). List them with:

```bash
php artisan route:list --path=api
```

Authentication uses Laravel Sanctum (Bearer token).

| Method | Endpoint | Auth | Description |
|---|---|---|---|
| POST | `/api/register` | No | Create a student account |
| POST | `/api/login` | No | Returns `{ token, user }` |
| POST | `/api/logout` | Bearer token | Revoke the current token |
| GET | `/api/me` | Bearer token | Current user |

Send the token in the request header:

```
Authorization: Bearer <token>
```

Full details (request/response examples, setup, troubleshooting): see [BACKEND_AUTH_GUIDE.md](BACKEND_AUTH_GUIDE.md).

### First admin account

After `php artisan migrate`, run `database/sql/create_admin.sql` in phpMyAdmin.
Default demo login: `admin@clu.edu.kh` / `admin12345` (change this password before real use).

---

## Useful Commands

| Command | Purpose |
|---|---|
| `php artisan serve` | Start the development server |
| `php artisan migrate` | Run database migrations |
| `php artisan migrate:fresh --seed` | Reset the database and re-seed (deletes all data) |
| `php artisan route:list` | Show all routes |
| `php artisan config:clear` | Clear cached configuration |
| `php artisan test` | Run the tests |

---

## Git Workflow

```bash
git add .
git commit -m "Describe what you changed"
git push
```

---

## Troubleshooting

- **CORS error in the browser:** check `config/cors.php`, then run `php artisan config:clear`.
- **`No application encryption key has been specified`:** run `php artisan key:generate`.
- **Database connection refused:** check that MySQL is running and the `DB_*` values in `.env` are correct.
- **Changes in `.env` not applied:** run `php artisan config:clear` and restart `php artisan serve`.

---

## License

This project is built on the [Laravel](https://laravel.com) framework, which is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).



# CHANGELOG: Backend (CLU26-LMS-IT17-backend)

Stack: Laravel + Laravel Sanctum + MySQL (database `clu26_lms_it17`)
Repo: https://github.com/Cheng369khmer/CLU26-LMS-IT17-backend

---

## 2026-11-18: Authentication (Register / Login / Logout)

### គោលបំណង
ឱ្យ frontend (Vue) អាច Register, Login, Logout និងបង្ហាញព័ត៌មានអ្នកប្រើក្នុង User menu។

### ឯកសារដែលបានកែ / បន្ថែម

| ឯកសារ | សកម្មភាព | ពន្យល់ |
|---|---|---|
| `app/Http/Controllers/AuthController.php` | ថ្មី (សរសេរកូដ) | `register`, `login`, `logout`, `me` |
| `app/Models/User.php` | កែ | ថែម `student_id`, `phone` ក្នុង `#[Fillable]` (មិនដាក់ `role` ដើម្បីសុវត្ថិភាព) |
| `routes/api.php` | កែ | ចុះឈ្មោះ route `/register`, `/login`, `/logout`, `/me` (ទុក `/user` ដើម) |
| `database/migrations/2026_11_18_022223_add_student_fields_to_users_table.php` | ថ្មី (សរសេរកូដ) | បន្ថែម column ក្នុងតារាង `users` |
| `database/sql/create_admin.sql` | ថ្មី | SQL បង្កើត admin (ជម្រើស ប្រើ tinker ក៏បាន) |
| `README.md` | កែ | ជំនួសអត្ថបទ Laravel លំនាំដើម ដោយឯកសារគម្រោង |
| `BACKEND_AUTH_GUIDE.md` | ថ្មី | ឯកសារពន្យល់ API និងដំណោះស្រាយបញ្ហា |

ឯកសារដែល **មិនបានកែ** (ត្រឹមត្រូវរួចហើយ): `bootstrap/app.php` (មាន `api:` ចុះឈ្មោះ), `config/cors.php` (មាន `api/*` និង `http://localhost:5173`)។

### Database: Column ថ្មីក្នុង `users`

| Column | ប្រភេទ | ចំណាំ |
|---|---|---|
| `student_id` | varchar(20) | nullable, unique |
| `phone` | varchar(20) | nullable |
| `role` | varchar(20) | លំនាំដើម `student` (`student` / `library` / `admin`) |
| `avatar` | varchar(255) | nullable |

Migration ពិនិត្យ `Schema::hasColumn` មុនបន្ថែម ដូច្នេះមិន error បើ column មានរួចហើយ។

### API

| Method | Endpoint | Auth | ពន្យល់ |
|---|---|---|---|
| POST | `/api/register` | No | បង្កើតគណនី (role = `student` ជានិច្ច) |
| POST | `/api/login` | No | ចម្លើយ `{ token, user }` |
| POST | `/api/logout` | Bearer | លុប token បច្ចុប្បន្ន |
| GET | `/api/me` | Bearer | ព័ត៌មានអ្នកប្រើបច្ចុប្បន្ន |
| GET | `/api/user` | Bearer | (មានស្រាប់ពី Laravel) |

**Validation ក្នុង `register`**
- `name`: ចាំបាច់, 2 ដល់ 255 តួ
- `email`: ជា email, មិនជាន់គ្នា
- `student_id`: 6 ដល់ 20 តួ (អក្សរ លេខ `-`), មិនជាន់គ្នា
- `phone`: ចាប់ផ្ដើម `0` ហើយមាន 9 ឬ 10 ខ្ទង់
- `password`: យ៉ាងតិច 8 តួ និងត្រូវមាន `password_confirmation`

### សុវត្ថិភាពដែលបានធ្វើ
- Password ត្រូវបាន hash ដោយស្វ័យប្រវត្តិ (`'password' => 'hashed'` ក្នុង `User.php`)
- `role` មិនអាចកំណត់តាម API បាន (មិនស្ថិតក្នុង `#[Fillable]`)
- Login ខុស ឆ្លើយ 422 ដោយមិនប្រាប់ថា email ឬ password ណាខុស

### ការសាកល្បងដែលបានធ្វើរួច

| ការសាកល្បង | លទ្ធផល |
|---|---|
| `php artisan route:list --path=api` | ឃើញ 5 route (`login`, `logout`, `me`, `register`, `user`) |
| `php artisan migrate` | "Nothing to migrate" (column មានរួចហើយ) |
| ពិនិត្យ admin ក្នុង tinker | `["admin", null, true]` (role ត្រូវ, password ត្រូវ) |
| Syntax PHP ទាំង 4 ឯកសារ (`php -l`) | គ្មាន error |

### គណនី admin ដំបូង
- Email: `admin@clu.edu.kh`
- Password: `admin12345` (សាកល្បងប៉ុណ្ណោះ ត្រូវប្ដូរមុនប្រើពិត)

### ការកំណត់ដែលត្រូវចាំ
- `php artisan config:clear` បន្ទាប់ពីកែ config ឬ `.env`
- បង្កើត admin បន្ថែម:
  ```php
  \App\Models\User::where('email','someone@gmail.com')->first()->forceFill(['role'=>'admin'])->save();
  ```

### មិនទាន់ធ្វើ (TODO)
- [ ] បញ្ជាក់ email (email verification)
- [ ] Forgot password / reset password
- [ ] Endpoint សៀវភៅ (books), សមាជិក (members), ការខ្ចី (borrowing)
- [ ] Middleware ពិនិត្យ role `admin` / `library` សម្រាប់ route គ្រប់គ្រង
- [ ] Upload រូប `avatar`
- [ ] Rate limit លើ `/api/login` ការពារការសាកល្បងពាក្យសម្ងាត់
- [ ] ប្ដូរពាក្យសម្ងាត់ admin លំនាំដើម

---

## 2026-11-17: Setup GitHub
- បង្កើត repo ដាច់ពី frontend: `CLU26-LMS-IT17-backend`
- `git init`, branch `main`, commit ដំបូង "Initial commit: Laravel backend"
- `.env` និង `vendor/` ត្រូវបាន `.gitignore` បាំង (មិនចូល GitHub)
- ចំណាំ: ដាក់ `database/sql/create_admin.sql` ក្នុង `.gitignore` មុន push ដោយសារមាន hash password




# CLU26-LMS-IT17 — Backend (Laravel + Sanctum + MySQL)

ប្រព័ន្ធគ្រប់គ្រងបណ្ណាល័យ សាកលវិទ្យាល័យចេនឡា (Chenla University Library Management System)។
Backend ផ្តល់ REST API សម្រាប់ Register / Login / Logout / Me ដោយប្រើ Laravel Sanctum (Bearer Token)។

- **Database:** MySQL — `clu26_lms_it17` (30 តារាង LMS + តារាងប្រព័ន្ធរបស់ Laravel)
- **API Base URL:** `http://localhost:8000/api`

| | |
|---|---|
| **អ្នកធ្វើ (Author)** | MR. SOKHOM THANGCHENG |
| **កាលបរិច្ឆេទធ្វើការ (Work Date)** | 18/Nov/26 |

---

## 1. បានកែអ្វីខ្លះ (Change Log)

| កាលបរិច្ឆេទ | ការផ្លាស់ប្តូរ |
|---|---|
| 2026-11-18 | បង្កើត **6 migration ថ្មី** ដើម្បីបង្កើតតារាង LMS ទាំង 30 តាម `lms_a2` (ពីមុន `php artisan migrate` បង្កើតបានតែតារាង Laravel ចាស់) |
| 2026-11-18 | កែ `User` model ឱ្យត្រូវនឹងតារាង `users` ថ្មី (`full_name`, `password_hash`, `role_id`) |
| 2026-11-18 | សរសេរ `AuthController` ឡើងវិញ៖ Register បង្កើត `users` + `students` ក្នុង Transaction តែមួយ |
| 2026-11-18 | កែ `routes/api.php` (register, login, logout, me, user) |
| 2026-11-18 | កំណត់ `.env` ឱ្យប្រើ MySQL `clu26_lms_it17` |
| 2026-11-18 | បន្ថែម Model `Role` និង `Student` |
| 2026-11-18 | **រកឃើញមូលហេតុដែល User មិនចូល Database** → ដោះស្រាយនៅ Frontend (ម៉ូដ Mock) មិនមែនបញ្ហា Backend ទេ។ មើល README Frontend |

## 2. ធ្វើពីកន្លែងណាទៅកន្លែងណា (Before → After)

| ប្រធានបទ | Before (មុន) | After (ក្រោយ) |
|---|---|---|
| តារាង `users` | `name`, `password`, `role` (string), `student_id` | `full_name`, `password_hash`, `role_id` (FK → `roles`), `phone` (NOT NULL), `status`, `failed_logins`, `last_login_at`, `two_factor_*` |
| Role | ជា string ក្នុង `users.role` | តារាង `roles` (1=admin, 2=librarian, 3=student) |
| Student ID | ជួរក្នុង `users` | តារាង `students` (`user_id`, `student_card_no`, `faculty`, `year_of_study`) |
| តារាង Laravel ចាស់ | `users` | ប្តូរឈ្មោះជា `users_legacy_laravel` (មិនលុប) |
| Schema | `lms_a2.sql` ដោយដៃក្នុង phpMyAdmin | Migration (`php artisan migrate`) ដំណើរការបានលើ DB ទទេ និង DB ដែលមានស្រាប់ (`hasTable` ការពារ) |
| Password | `password` + hashed | `password_hash` + cast `hashed` + `getAuthPassword()` |
| Remember token | `remember_token` | បិទ (`$rememberTokenName = ''`) ព្រោះគ្មានជួរនេះ |
| Register | បង្កើតតែ `users` | `DB::transaction` → `users` + `students` (role_id មិនយកពី request, default = 3) |
| Login | ពិនិត្យ password | ពិនិត្យ password → ពិនិត្យ `status = active` → កត់ `last_login_at` → ចេញ Token |
| API Response | `{ name, email, role, avatar }` | **ដូចគ្នា** (`publicUser()` ប្តូរ `full_name → name`, `role_id → role` ដើម្បីកុំឱ្យ Frontend ខូច) |

## 3. ឯកសារដែលកែ

| ឯកសារ | អ្វីដែលកែ |
|---|---|
| `app/Models/User.php` | ប្រើ `#[Fillable]`/`#[Hidden]` ថ្មី, `getAuthPassword()`, relation `role()` និង `student()`, casts (`hashed`, `encrypted`, `datetime`) |
| `app/Http/Controllers/AuthController.php` | `register`, `login`, `logout`, `me`, `publicUser` ត្រូវនឹង Schema ថ្មី |
| `routes/api.php` | Routes សាធារណៈ + ក្រុម `auth:sanctum` |
| `.env` | `DB_CONNECTION=mysql`, `DB_DATABASE=clu26_lms_it17` |
| `README.md` | ធ្វើបច្ចុប្បន្នភាព |

## 4. ឯកសារថ្មី

| ឯកសារ | មាតិកា |
|---|---|
| `database/migrations/2026_11_18_110001_create_lms_access_tables.php` | `roles`, `users`, `students`, `password_resets`, `permissions`, `role_permissions`, `user_sessions`, `login_history`, `two_factor_recovery_codes`, `activity_logs` |
| `database/migrations/2026_11_18_110002_create_lms_catalog_tables.php` | តារាងកាតាឡុកសៀវភៅ (books, categories, authors, publishers, digital_books ...) |
| `database/migrations/2026_11_18_110003_create_lms_circulation_tables.php` | ការខ្ចី/សង (loans, borrow_requests, reservations, fines, wishlists ...) |
| `database/migrations/2026_11_18_110004_create_lms_system_tables.php` | settings, notifications, announcements, opening_hours, backup_jobs ... |
| `database/migrations/2026_11_18_110005_add_lms_foreign_keys.php` | បន្ថែម Foreign Keys ទាំងអស់ក្រោយពេលតារាងរួចរាល់ |
| `database/migrations/2026_11_18_110006_seed_lms_reference_data.php` | Seed `roles` (admin/librarian/student) និង `settings` លំនាំដើម (`insertOrIgnore`) |
| `app/Models/Role.php` | Model តារាង `roles` (`$timestamps = false`, `#[Fillable(['name'])]`, relation `users()` HasMany) |
| `app/Models/Student.php` | Model តារាង `students` (`$timestamps = false`, `#[Fillable(['user_id','student_card_no','faculty','year_of_study'])]`, relation `user()` BelongsTo) |

## 5. ឯកសារដែលលែងប្រើ

| ឯកសារ / ធាតុ | ស្ថានភាព |
|---|---|
| តារាង `users_legacy_laravel` | Backup នៃ `users` ចាស់ មិនប្រើទៀត (លុបបានពេលប្រាកដថាមិនត្រូវការ) |
| `2026_11_18_000000_add_student_fields_to_users_table.php` និង `2026_11_18_022223_add_student_fields_to_users_table.php` | បន្ថែមជួរទៅ `users` ចាស់ ត្រូវ **រក្សាទុក** ព្រោះបានកត់ក្នុងតារាង `migrations` (កុំលុប) |
| ជួរ `name`, `password`, `role`, `student_id` | លែងមានក្នុង `users` ថ្មី |
| `lms_a2.sql` (នាំចូលដោយដៃ) | ជំនួសដោយ Migration (ប្រើជា Reference/Backup ប៉ុណ្ណោះ) |

## 6. Routes (API)

| Method | Path | Auth | Controller | ការពិពណ៌នា |
|---|---|---|---|---|
| POST | `/api/register` | ❌ | `AuthController@register` | បង្កើត Account (`name, email, student_id, phone, password, password_confirmation`) → `201 { message }` |
| POST | `/api/login` | ❌ | `AuthController@login` | `{ email, password }` → `{ token, user }` |
| POST | `/api/logout` | ✅ Bearer | `AuthController@logout` | លុប Token បច្ចុប្បន្ន |
| GET | `/api/me` | ✅ Bearer | `AuthController@me` | `{ user }` |
| GET | `/api/user` | ✅ Bearer | closure | ត្រឡប់ User បច្ចុប្បន្ន |

**Validation ក្នុង Register:** `name` 2–100 តួ · `email` unique ក្នុង `users` (≤150) · `student_id` regex `^[A-Za-z0-9-]{6,20}$` unique ក្នុង `students.student_card_no` · `phone` regex `^0\d{8,9}$` · `password` ≥ 8 + confirmed។

## 7. រចនាសម្ព័ន្ធ Folder (ផ្នែកដែលពាក់ព័ន្ធ)

```
CLU26-LMS-IT17-backend/
├── app/
│   ├── Http/Controllers/
│   │   └── AuthController.php        ← កែ
│   └── Models/
│       ├── User.php                  ← កែ
│       ├── Role.php                  ← ថ្មី
│       └── Student.php               ← ថ្មី
├── database/migrations/
│   ├── 0001_01_01_000000_create_users_table.php
│   ├── 0001_01_01_000001_create_cache_table.php
│   ├── 0001_01_01_000002_create_jobs_table.php
│   ├── 2026_11_17_090832_create_personal_access_tokens_table.php
│   ├── 2026_11_18_000000_add_student_fields_to_users_table.php   ← លែងប្រើ (រក្សាទុក)
│   ├── 2026_11_18_022223_add_student_fields_to_users_table.php   ← លែងប្រើ (រក្សាទុក)
│   ├── 2026_11_18_110001_create_lms_access_tables.php            ← ថ្មី
│   ├── 2026_11_18_110002_create_lms_catalog_tables.php           ← ថ្មី
│   ├── 2026_11_18_110003_create_lms_circulation_tables.php       ← ថ្មី
│   ├── 2026_11_18_110004_create_lms_system_tables.php            ← ថ្មី
│   ├── 2026_11_18_110005_add_lms_foreign_keys.php                ← ថ្មី
│   └── 2026_11_18_110006_seed_lms_reference_data.php             ← ថ្មី
├── routes/api.php                    ← កែ
├── .env
└── composer.json
```

## 8. របៀបដំណើរការ (Setup)

```powershell
cd CLU26-LMS-IT17-backend
composer install
copy .env.example .env          # រួចកែ DB_DATABASE=clu26_lms_it17, DB_USERNAME, DB_PASSWORD
php artisan key:generate
php artisan config:clear
php artisan migrate             # បង្កើតតារាង LMS ទាំង 30 + seed roles/settings
php artisan serve               # http://127.0.0.1:8000
```

សាកល្បង API ដោយមិនបាច់ប្រើ UI៖

```powershell
curl.exe -X POST http://localhost:8000/api/register -H "Accept: application/json" -H "Content-Type: application/json" -d '{\"name\":\"Test User\",\"email\":\"test1@gmail.com\",\"student_id\":\"CLU-12345\",\"phone\":\"012345678\",\"password\":\"12345678\",\"password_confirmation\":\"12345678\"}'
```

## 9. ចំណាំ

- `role_id`, `status`, `failed_logins`, `two_factor_*` **មិនមែន fillable** ដូច្នេះគ្មាននរណាអាចធ្វើខ្លួនជា Admin តាម API បានទេ។
- Admin លំនាំដើម: `admin@clu.edu.kh` (Password ជា Hash ក្នុង SQL មិនមែន `admin12345` ក្នុង Mock ទេ)។
- បើ Register ចេញ **500** → មើល `storage/logs/laravel.log`។ Model `Role` និង `Student` មានរួចហើយ (ត្រូវនឹង `users.role()` និង `users.student()`)។
- `roles` និង `students` គ្មាន `created_at/updated_at` ដូច្នេះ Model ទាំងពីរកំណត់ `$timestamps = false` (បើដកចេញ Insert នឹងបរាជ័យ)។
- `role_id` លំនាំដើម = 3 ត្រូវការឱ្យ `roles` មានជួរ id 3 ជាមុន (Migration `110006` Seed ឱ្យរួចហើយ)។
- **CORS:** ត្រូវអនុញ្ញាត `http://localhost:5173` សម្រាប់ Frontend។
- បើទិន្នន័យមិនចូល Database ទោះ UI ជោគជ័យ → ពិនិត្យ Frontend ថាមិនប្រើ Mock Mode (មើល README Frontend)។
- ទិន្នន័យពិត និង `.env` មិនត្រូវ Commit ឡើង Git។

---

_ធ្វើដោយ **MR. SOKHOM THANGCHENG** · 18/Nov/26_

## PHPUnit / Artisan Test 
- php artisan make:test RoleMiddlewareTest
- php artisan test --filter=RoleMiddlewareTest


# LMS-CLU26 Backend – Complete Docs (Combined)

> One file with everything for the backend repo `Cheng369khmer/CLU26-LMS-IT17-backend`.  
> Owner: SOKHOM THANGCHENG · Last updated: 2026-11-22

## Contents

1. [Part 1: Overview and Conventions](#part-1-overview-and-conventions)
2. [Part 2: Database Migrations](#part-2-database-migrations)
3. [Part 3: Categories API](#part-3-categories-api)
4. [Part 4: Physical Books Admin API](#part-4-physical-books-admin-api)
5. [Part 5: Page Service API](#part-5-page-service-api)
6. [Part 6: Git Push Commands](#part-6-git-push-commands)
7. [Part 7: Update Log and Check for Updates](#part-7-update-log-and-check-for-updates)

---

## Part 1: Overview and Conventions

| | |
|---|---|
| **Project** | LMS-CLU26 (CLU26-LMS-IT17) |
| **Repo** | `Cheng369khmer/CLU26-LMS-IT17-backend` |
| **Owner** | SOKHOM THANGCHENG |
| **Last updated** | 2026-11-22 |

> These docs are a spec + work log. Endpoints, JSON shapes and SQL are written
> framework-neutral. Anything marked ⚙️ must be matched to the real stack
> (router, ORM, migration tool).

### Work list

| # | Task | Doc | Status |
|---|------|-----|--------|
| 1 | Page Service – Dynamic API | [Part 5](#part-5-page-service-api) | [ ] |
| 2 | Categories – Dynamic API (+ add more categories) | [Part 3](#part-3-categories-api) | [ ] |
| 3 | Physical Books – Admin CRUD (+ add more books) | [Part 4](#part-4-physical-books-admin-api) | [ ] |
| 4 | New database service migration tables | [Part 2](#part-2-database-migrations) | [ ] |
| 5 | Git push commands | [Part 6](#part-6-git-push-commands) | – |
| 6 | Update log + "check for updates" | [Part 7](#part-7-update-log-and-check-for-updates) | – |

**Build order:** 4 (migrations) → 2 (categories) → 3 (books) → 1 (pages).
Books depend on categories, so categories come first.

### Roles (match the three portals)

| Role | Portal branch | Access |
|------|---------------|--------|
| `admin` | `feature/admin-portal` | Full CRUD on pages, categories, books |
| `librarian` | `feature/librarian-portal` | Read all, update book copies/status |
| `student` | `feature/student-portal` | Read published pages, categories, books |

### API conventions

- Base path: `/api/v1`
- Format: JSON, UTF-8
- Auth: `Authorization: Bearer <token>` (admin routes live under `/admin/...`)
- Success envelope: `{ "success": true, "data": ..., "message": "..." }`
- Error envelope: `{ "success": false, "error": { "code": "...", "message": "...", "details": [] } }`
- Pagination: `?page=1&limit=20` → response adds `meta: { page, limit, total, totalPages }`
- Timestamps: ISO-8601 UTC (`2026-11-22T08:00:00Z`)

### Common HTTP codes

| Code | Meaning |
|------|---------|
| 200 / 201 / 204 | OK / Created / Deleted |
| 400 | Validation error |
| 401 / 403 | Not logged in / wrong role |
| 404 | Not found |
| 409 | Conflict (duplicate slug/ISBN, category still has books) |


---

## Part 2: Database Migrations

Three new tables for the new services. **Run in this order** because `books`
has a foreign key to `categories`.

| Order | Table | Used by |
|-------|-------|---------|
| 1 | `categories` | Categories API |
| 2 | `books` | Physical Books API |
| 3 | `pages` | Page Service API |

> SQL below is MySQL style. For PostgreSQL use `BIGSERIAL` instead of
> `AUTO_INCREMENT`, `TIMESTAMPTZ` instead of `DATETIME`, and `JSONB` instead of
> `JSON`. ⚙️ Translate it into your migration tool's syntax.

### Suggested migration file names

```
YYYYMMDDHHMMSS_create_categories_table
YYYYMMDDHHMMSS_create_books_table
YYYYMMDDHHMMSS_create_pages_table
```

Example for today: `20261122090000_create_categories_table`.

### 1. categories

```sql
CREATE TABLE categories (
  id          BIGINT PRIMARY KEY AUTO_INCREMENT,
  name        VARCHAR(100) NOT NULL,
  slug        VARCHAR(120) NOT NULL,
  description TEXT NULL,
  image_url   VARCHAR(500) NULL,
  sort_order  INT NOT NULL DEFAULT 0,
  is_active   BOOLEAN NOT NULL DEFAULT TRUE,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT uq_categories_name UNIQUE (name),
  CONSTRAINT uq_categories_slug UNIQUE (slug)
);
```

### 2. books

```sql
CREATE TABLE books (
  id               BIGINT PRIMARY KEY AUTO_INCREMENT,
  isbn             VARCHAR(20)  NOT NULL,
  title            VARCHAR(255) NOT NULL,
  author           VARCHAR(255) NOT NULL,
  publisher        VARCHAR(255) NULL,
  publish_year     SMALLINT NULL,
  edition          VARCHAR(50)  NULL,
  language         VARCHAR(10)  NOT NULL DEFAULT 'en',
  category_id      BIGINT NOT NULL,
  description      TEXT NULL,
  cover_image_url  VARCHAR(500) NULL,
  total_copies     INT NOT NULL DEFAULT 1,
  available_copies INT NOT NULL DEFAULT 1,
  shelf_location   VARCHAR(50) NULL,
  status           VARCHAR(20) NOT NULL DEFAULT 'available',
  created_by       BIGINT NULL,
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  deleted_at       DATETIME NULL,
  CONSTRAINT uq_books_isbn UNIQUE (isbn),
  CONSTRAINT fk_books_category FOREIGN KEY (category_id)
    REFERENCES categories(id) ON DELETE RESTRICT,
  CONSTRAINT ck_books_copies CHECK (available_copies >= 0 AND available_copies <= total_copies),
  CONSTRAINT ck_books_status CHECK (status IN ('available','unavailable','archived'))
);

CREATE INDEX idx_books_category ON books(category_id);
CREATE INDEX idx_books_title    ON books(title);
CREATE INDEX idx_books_author   ON books(author);
```

⚙️ `created_by` should point at your users/admins table – add the FK once you
confirm its name.

### 3. pages

```sql
CREATE TABLE pages (
  id               BIGINT PRIMARY KEY AUTO_INCREMENT,
  slug             VARCHAR(120) NOT NULL,
  title            VARCHAR(200) NOT NULL,
  meta_description VARCHAR(300) NULL,
  content          JSON NOT NULL,
  is_published     BOOLEAN NOT NULL DEFAULT FALSE,
  sort_order       INT NOT NULL DEFAULT 0,
  created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT uq_pages_slug UNIQUE (slug)
);
```

### Rollback (reverse order)

```sql
DROP TABLE IF EXISTS pages;
DROP TABLE IF EXISTS books;
DROP TABLE IF EXISTS categories;
```

### Run migrations – by tool

| Tool | Run | Rollback |
|------|-----|----------|
| Laravel | `php artisan migrate` | `php artisan migrate:rollback` |
| Prisma | `npx prisma migrate dev --name add_lms_services` | `npx prisma migrate reset` (dev only) |
| Sequelize | `npx sequelize-cli db:migrate` | `npx sequelize-cli db:migrate:undo` |
| Knex | `npx knex migrate:latest` | `npx knex migrate:rollback` |
| TypeORM | `npm run typeorm migration:run` | `npm run typeorm migration:revert` |
| Django | `python manage.py migrate` | `python manage.py migrate <app> <previous>` |

### Seed order

1. `categories` (starter list in Part 3)
2. `books` (needs category ids)
3. `pages` (Home, About, Contact)

### Safety checklist

- [ ] Back up the database before migrating shared/production data
- [ ] Run on a local DB first
- [ ] Commit migration files in the same PR as the code that uses them
- [ ] Never edit a migration that has already been pushed – add a new one
- [ ] `.env` is not committed


---

## Part 3: Categories API

Book categories managed by admin and read by every portal. Includes a **bulk
add** endpoint for "add more categories".

### Endpoints

#### Read (admin, librarian, student)

| Method | Path | Description |
|--------|------|-------------|
| GET | `/api/v1/categories` | List. Query: `search`, `is_active`, `page`, `limit` |
| GET | `/api/v1/categories/:id` | One category |
| GET | `/api/v1/categories/:id/books` | Books in this category (paginated) |

#### Admin only

| Method | Path | Description |
|--------|------|-------------|
| POST | `/api/v1/admin/categories` | Create one |
| POST | `/api/v1/admin/categories/bulk` | Create many in one request |
| PUT | `/api/v1/admin/categories/:id` | Update |
| DELETE | `/api/v1/admin/categories/:id` | Delete (409 if it still has books) |

### Request body

```json
{
  "name": "Computer Science",
  "description": "Programming, networks, databases, AI",
  "image_url": "",
  "sort_order": 1,
  "is_active": true
}
```

`slug` is generated from `name` (`computer-science`) – client does not send it.

#### Bulk body

```json
{
  "categories": [
    { "name": "Mathematics" },
    { "name": "Khmer Literature" },
    { "name": "History" }
  ]
}
```

Bulk behavior: run in **one transaction**. If any item is invalid or duplicate,
reject the whole request with 400/409 and list which index failed:

```json
{ "success": false, "error": { "code": "VALIDATION", "message": "Bulk create failed",
  "details": [ { "index": 1, "field": "name", "message": "Already exists" } ] } }
```

### Response example – `GET /api/v1/categories`

```json
{
  "success": true,
  "data": [
    { "id": 1, "name": "Computer Science", "slug": "computer-science",
      "book_count": 12, "is_active": true }
  ],
  "meta": { "page": 1, "limit": 20, "total": 1, "totalPages": 1 }
}
```

`book_count` is computed (count of non-deleted books), not stored.

### Validation rules

- `name`: required, 2–100 chars, unique (case-insensitive)
- `slug`: auto, unique
- Delete: if `book_count > 0` → **409** `CATEGORY_HAS_BOOKS`
- Students/librarians only see `is_active = true` categories

### Starter seed (suggested)

Computer Science · Mathematics · Science · Business · Law · History ·
Literature · Khmer Literature · Languages & Education · Arts · Religion &
Philosophy · General Reference

### Test with curl

```bash
BASE=http://localhost:3000/api/v1
TOKEN="<admin-token>"

curl -X POST $BASE/admin/categories/bulk \
  -H "Authorization: Bearer $TOKEN" -H "Content-Type: application/json" \
  -d '{"categories":[{"name":"Mathematics"},{"name":"History"}]}'

curl "$BASE/categories?search=math"
curl -X DELETE $BASE/admin/categories/1 -H "Authorization: Bearer $TOKEN"
```

### Done checklist

- [ ] `categories` table migrated
- [ ] List with search + pagination
- [ ] Create / update / delete (admin)
- [ ] Bulk create in a transaction
- [ ] 409 when deleting a category that has books
- [ ] Seed data loaded


---

## Part 4: Physical Books Admin API

Physical (printed) books held in the library. Admin can add, edit, delete and
bulk-add books; librarian can adjust stock; students can browse.

### Permission matrix

| Action | admin | librarian | student |
|--------|:-----:|:---------:|:-------:|
| List / view books | ✅ | ✅ | ✅ |
| Create / bulk create | ✅ | ❌ | ❌ |
| Update details | ✅ | ❌ | ❌ |
| Adjust copies / status | ✅ | ✅ | ❌ |
| Delete | ✅ | ❌ | ❌ |

### Endpoints

#### Read

| Method | Path | Description |
|--------|------|-------------|
| GET | `/api/v1/books` | List. Query: `search`, `category_id`, `status`, `page`, `limit`, `sort` |
| GET | `/api/v1/books/:id` | One book with its category |

`search` matches `title`, `author`, `isbn`. `sort` examples: `title`, `-created_at`.

#### Admin / librarian

| Method | Path | Role | Description |
|--------|------|------|-------------|
| POST | `/api/v1/admin/books` | admin | Create one book |
| POST | `/api/v1/admin/books/bulk` | admin | Create many (one transaction) |
| PUT | `/api/v1/admin/books/:id` | admin | Update details |
| PATCH | `/api/v1/admin/books/:id/copies` | admin, librarian | Adjust stock / status |
| POST | `/api/v1/admin/books/:id/cover` | admin | Upload cover (multipart, optional) |
| DELETE | `/api/v1/admin/books/:id` | admin | Soft delete |

### Request body – create / update

```json
{
  "isbn": "978-0-00-000000-0",
  "title": "Introduction to Databases",
  "author": "Sample Author",
  "publisher": "Sample Publisher",
  "publish_year": 2022,
  "edition": "2nd",
  "language": "en",
  "category_id": 1,
  "description": "Short summary of the book.",
  "total_copies": 5,
  "shelf_location": "A-03-12",
  "cover_image_url": ""
}
```

`available_copies` is **not** sent on create – it starts equal to `total_copies`.

#### Adjust copies – `PATCH /admin/books/:id/copies`

```json
{ "total_copies": 8, "status": "available" }
```

#### Bulk body

```json
{
  "books": [
    { "isbn": "978-0-00-000001-7", "title": "Book One", "author": "Author A", "category_id": 1, "total_copies": 3 },
    { "isbn": "978-0-00-000002-4", "title": "Book Two", "author": "Author B", "category_id": 2, "total_copies": 2 }
  ]
}
```

> ISBNs above are placeholders. Use the real ISBN from the book's back cover.

Bulk rules are the same as categories: one transaction, all-or-nothing, error
`details` lists the failing `index`.

### Response example – `GET /api/v1/books/1`

```json
{
  "success": true,
  "data": {
    "id": 1,
    "isbn": "978-0-00-000000-0",
    "title": "Introduction to Databases",
    "author": "Sample Author",
    "category": { "id": 1, "name": "Computer Science", "slug": "computer-science" },
    "total_copies": 5,
    "available_copies": 5,
    "status": "available",
    "shelf_location": "A-03-12"
  }
}
```

### Validation & business rules

- `isbn`: required, unique, 10 or 13 digits (hyphens allowed, store normalized)
- `title`, `author`: required, 1–255 chars
- `category_id`: must exist and be active → else 400
- `total_copies`: integer ≥ 0
- `available_copies` must always satisfy `0 ≤ available ≤ total`
- Lowering `total_copies` below the number currently borrowed → **409** `COPIES_IN_USE`
- `status`: `available` · `unavailable` · `archived`
- Delete is **soft** (`deleted_at`); refuse with **409** if the book has active loans
- Auto: `status = unavailable` when `available_copies = 0` (optional)

### Test with curl

```bash
BASE=http://localhost:3000/api/v1
TOKEN="<admin-token>"

curl -X POST $BASE/admin/books \
  -H "Authorization: Bearer $TOKEN" -H "Content-Type: application/json" \
  -d '{"isbn":"978-0-00-000000-0","title":"Intro to Databases","author":"Sample Author","category_id":1,"total_copies":5}'

curl "$BASE/books?search=database&category_id=1&page=1&limit=10"

curl -X PATCH $BASE/admin/books/1/copies \
  -H "Authorization: Bearer $TOKEN" -H "Content-Type: application/json" \
  -d '{"total_copies":8}'

curl -X DELETE $BASE/admin/books/1 -H "Authorization: Bearer $TOKEN"
```

### Done checklist

- [ ] `books` table migrated (FK → `categories`)
- [ ] List with search, filter, sort, pagination
- [ ] Create / update / soft delete (admin)
- [ ] Bulk create in a transaction
- [ ] Copies/status PATCH for librarian
- [ ] Role guards match the permission matrix
- [ ] Duplicate ISBN returns 409


---

## Part 5: Page Service API

Serves content pages (Home, About, Contact, Rules, etc.) from the database so
the frontend does not hard-code them. Admin edits a page → students see it
immediately.

> Assumption: "Page Service" = CMS-style dynamic pages. If you meant
> pagination, see the pagination convention in Part 1 instead.

### Endpoints

#### Public (published pages only)

| Method | Path | Description |
|--------|------|-------------|
| GET | `/api/v1/pages` | List published pages (`slug`, `title`, `sort_order`) |
| GET | `/api/v1/pages/:slug` | Full page with `content` sections |

#### Admin

| Method | Path | Description |
|--------|------|-------------|
| GET | `/api/v1/admin/pages` | List all pages incl. drafts |
| POST | `/api/v1/admin/pages` | Create page |
| PUT | `/api/v1/admin/pages/:id` | Update page |
| PATCH | `/api/v1/admin/pages/:id/publish` | Body `{ "is_published": true }` |
| DELETE | `/api/v1/admin/pages/:id` | Delete page |

### Request body (create / update)

```json
{
  "slug": "about-us",
  "title": "About Us",
  "meta_description": "About the CLU26 library",
  "content": [
    { "type": "hero", "title": "Welcome to CLU26 Library", "subtitle": "Read more, learn more", "image_url": "" },
    { "type": "text", "body": "Our library has thousands of physical books." },
    { "type": "book-list", "category_slug": "computer-science", "limit": 6 }
  ],
  "is_published": false,
  "sort_order": 1
}
```

#### Section types (contract with the frontend)

| `type` | Fields |
|--------|--------|
| `hero` | `title`, `subtitle`, `image_url` |
| `text` | `body` |
| `book-list` | `category_slug`, `limit` |
| `image` | `url`, `alt` |

Unknown `type` → frontend must skip it, backend must reject it with 400.

### Response example – `GET /api/v1/pages/about-us`

```json
{
  "success": true,
  "data": {
    "id": 1,
    "slug": "about-us",
    "title": "About Us",
    "content": [ { "type": "text", "body": "..." } ],
    "is_published": true,
    "updated_at": "2026-11-22T08:00:00Z"
  }
}
```

### Validation rules

- `slug`: required, lowercase letters/numbers/hyphens, 2–120 chars, unique
- `title`: required, 2–200 chars
- `content`: required array, each item needs a valid `type`
- Public routes must return **404** for unpublished pages (never leak drafts)

### Test with curl

```bash
BASE=http://localhost:3000/api/v1
TOKEN="<admin-token>"

# create
curl -X POST $BASE/admin/pages \
  -H "Authorization: Bearer $TOKEN" -H "Content-Type: application/json" \
  -d '{"slug":"about-us","title":"About Us","content":[{"type":"text","body":"Hello"}],"is_published":true}'

# public read
curl $BASE/pages/about-us

# unpublish
curl -X PATCH $BASE/admin/pages/1/publish \
  -H "Authorization: Bearer $TOKEN" -H "Content-Type: application/json" \
  -d '{"is_published":false}'
```

### Done checklist

- [ ] `pages` table migrated
- [ ] Public list + by-slug endpoints
- [ ] Admin create / update / publish / delete
- [ ] Draft pages hidden from public
- [ ] Role guard: admin only on `/admin/pages`


---

## Part 6: Git Push Commands

Repo: `https://github.com/Cheng369khmer/CLU26-LMS-IT17-backend.git`
(private – you must be logged in with `gh auth login` or a Personal Access Token)

Branch flow: `feature/*` → PR → `develop` → PR → `main`

### 0. One-time setup

```bash
git config --global user.name  "Sokhom Thangcheng"
git config --global user.email "your-email@example.com"

cd CLU26-LMS-IT17-backend
git remote -v
# if no remote yet:
git remote add origin https://github.com/Cheng369khmer/CLU26-LMS-IT17-backend.git
```

### 1. Before you start – get latest

```bash
git fetch --all --prune
git checkout develop
git pull origin develop
```

### 2. One branch per task – commit + push

#### Task A – Database migrations

```bash
git checkout -b feature/db-migrations develop
git add .
git commit -m "feat(db): add categories, books and pages migration tables"
git push -u origin feature/db-migrations
```

#### Task B – Categories API

```bash
git checkout -b feature/categories-api develop
git add .
git commit -m "feat(api): add dynamic categories API with bulk create"
git push -u origin feature/categories-api
```

#### Task C – Physical Books admin CRUD

```bash
git checkout -b feature/books-admin-crud develop
git add .
git commit -m "feat(api): add physical books admin CRUD and bulk create"
git push -u origin feature/books-admin-crud
```

#### Task D – Page Service

```bash
git checkout -b feature/page-service-api develop
git add .
git commit -m "feat(api): add dynamic page service API"
git push -u origin feature/page-service-api
```

#### Docs only

```bash
git checkout -b docs/update-docs develop
git add docs/
git commit -m "docs: add API, migration and update docs"
git push -u origin docs/update-docs
```

### 3. Next pushes on the same branch

```bash
git add .
git commit -m "fix(api): <what you fixed>"
git push
```

### 4. Open a Pull Request

Browser: GitHub → **Pull requests → New** → base `develop`, compare your branch.

GitHub CLI:

```bash
gh pr create --base develop --head feature/categories-api \
  --title "feat(api): categories API" --body "See docs/API-CATEGORIES.md"
```

### 5. After merge – clean up

```bash
git checkout develop
git pull origin develop
git branch -d feature/categories-api
git push origin --delete feature/categories-api
```

### 6. Release: develop → main

```bash
git checkout main
git pull origin main
git merge --no-ff develop -m "release: LMS-CLU26 backend update"
git push origin main
git tag -a v0.2.0 -m "Categories, books and pages APIs"
git push origin v0.2.0
```

### 7. Push everything at once (first time / new repo)

```bash
git add .
git commit -m "chore: initial backend push"
git branch -M main
git push -u origin main
git checkout -b develop && git push -u origin develop
```

### Commit message prefixes

| Prefix | Use for |
|--------|---------|
| `feat` | New feature |
| `fix` | Bug fix |
| `docs` | Markdown / docs |
| `chore` | Config, tooling, sync |
| `refactor` | Code change, same behavior |
| `test` | Tests |

### Troubleshooting

| Problem | Fix |
|---------|-----|
| `rejected (non-fast-forward)` | `git pull --rebase origin <branch>` then `git push` |
| `no upstream branch` | `git push -u origin <branch>` |
| Auth failed / 403 | `gh auth login`, or use a PAT as the password |
| Pushed a secret (`.env`) | Rotate the secret first, then remove it from history – don't just delete the file |
| Merge conflict | Fix files → `git add .` → `git commit` |

Avoid `git push --force`. If you rebased your own branch, use
`git push --force-with-lease` and never on `main` or `develop`.


---

## Part 7: Update Log and Check for Updates

Newest first. Copy the template at the bottom for each new update.

---

### 2026-11-22 – Dynamic APIs + migrations (SOKHOM THANGCHENG)

**Added**
- Page Service dynamic API (`/pages`, `/admin/pages`)
- Categories dynamic API with bulk create
- Physical Books admin CRUD with bulk create and stock PATCH
- Migration tables: `categories`, `books`, `pages`

**Changed**
- _(fill in)_

**Fixed**
- _(fill in)_

**Branches / PRs**
- `feature/db-migrations`, `feature/categories-api`, `feature/books-admin-crud`, `feature/page-service-api`

---

### How to check for updates

Run these before starting work and before every push.

```bash
# 1. What changed on GitHub?
git fetch --all --prune
git status -sb

# 2. Am I behind / ahead of develop?
git rev-list --left-right --count origin/develop...HEAD
#   output "9  0" = 9 commits behind, 0 ahead

# 3. See the new commits I don't have yet
git log --oneline HEAD..origin/develop

# 4. See which files they touched
git diff --stat HEAD...origin/develop

# 5. Bring them in
git merge origin/develop
```

#### After pulling updates

- [ ] Install dependencies (`npm install` / `composer install` / `pip install -r requirements.txt`)
- [ ] Run new migrations (see Part 2)
- [ ] Check `.env.example` for new variables
- [ ] Start the server – no errors in the log
- [ ] Smoke test:

```bash
BASE=http://localhost:3000/api/v1
curl -s $BASE/categories | head -c 300
curl -s "$BASE/books?limit=3" | head -c 300
curl -s $BASE/pages | head -c 300
```

- [ ] Tests pass (`npm test` or equivalent)

---

### Optional updates (next ideas)

| Idea | Why |
|------|-----|
| Swagger / OpenAPI docs | Frontend team can see endpoints without reading markdown |
| Book cover upload to storage | Replace manual `cover_image_url` |
| Audit log (who changed what) | Admin accountability |
| Restore soft-deleted books | Undo mistakes |
| CSV import for books | Faster than JSON bulk |
| Rate limiting on public routes | Basic protection |
| Automated tests for each endpoint | Safer merges |
| Page versioning | Roll back a bad page edit |

---

### Template

```markdown
## YYYY-MM-DD – <title> (<name>)

**Added**
-

**Changed**
-

**Fixed**
-

**Branches / PRs**
-
```

# CLU26-LMS-IT17 — Backend

REST API សម្រាប់ប្រព័ន្ធគ្រប់គ្រងបណ្ណាល័យ សាកលវិទ្យាល័យចេនឡា។

- **Stack:** Laravel 13, Sanctum (token), MySQL/MariaDB
- **Frontend repo:** https://github.com/Cheng369khmer/CLU26-LMS-IT17-frontend
- **Author:** MR. SOKHOM THANGCHENG · **Updated:** 30 Dec 2026

## Requirements

PHP 8.3+, Composer, MySQL/MariaDB។ Export PDF ត្រូវការ Node.js និង Chrome (Puppeteer)។

## Setup

```powershell
composer install
Copy-Item .env.example .env   # ធ្វើតែពេលមិនទាន់មាន .env
php artisan key:generate      # ការដំឡើងថ្មីប៉ុណ្ណោះ
php artisan migrate
php artisan serve             # http://localhost:8000
```

`.env` (`.env.example` ដាក់ sqlite ជាលំនាំដើម ត្រូវប្ដូរ)៖

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=your_database
DB_USERNAME=your_user
DB_PASSWORD=your_password
```

- គណនី Admin ដំបូង៖ មើល `database/sql/create_admin.sql`
- Upload សៀវភៅឌីជីថល៖ ក្នុង `php.ini` ដាក់ `upload_max_filesize=50M`, `post_max_size=55M`
- កុំ commit `.env`; ក្នុង production ដាក់ `APP_DEBUG=false`

## API

| Prefix | អ្នកប្រើ | ឧទាហរណ៍ |
|---|---|---|
| `/api/login` | ទាំងអស់ | កំណត់ចំនួនដងសាក និងកត់ Login History |
| `/api/admin` | Admin | users, permissions, audit-logs, login-history, settings, announcements, backups |
| `/api/staff` | Admin, Librarian | books, circulation, students, fines, reports, digital-books |
| `/api/student` | Student | my-loans, reservations, fines, password |
| `/api/notifications` | អ្នកបាន login | ប្រកាសដែលបាន Publish |

បញ្ជីពេញ៖ `php artisan route:list --path=api`

## Backup / Restore

- File រក្សាក្នុង disk ឯកជន (`backups/`) ហើយមានព័ត៌មានផ្ទាល់ខ្លួន និង password hash កុំចែកចាយ
- Restore ត្រូវបញ្ជាក់ពាក្យសម្ងាត់ Admin ហើយរក្សាច្បាប់ចម្លងសុវត្ថិភាពជាមុន
- មិនរួមបញ្ចូល logs, រូបក្រប និង file ដែល upload

## Test

```powershell
php artisan test
```

Test ប្រើ database សាកល្បង មិនប៉ះទិន្នន័យពិត។