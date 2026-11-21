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