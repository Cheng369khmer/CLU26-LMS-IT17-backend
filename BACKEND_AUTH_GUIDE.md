# Backend Auth Guide (Login / Register / Logout)

គម្រោង: `CLU26-LMS-IT17-backend` (Laravel + Sanctum + MySQL)
គោលបំណង: ឱ្យ frontend (Vue) អាច Register, Login, Logout និងបង្ហាញ User menu បាន។

---

## 1. ឯកសារដែលត្រូវដាក់ (5 ឯកសារ)

Path ក្នុង zip ត្រូវនឹង path ក្នុង backend ដូចគ្នា ចម្លងទៅជំនួសបាន។

| # | ឯកសារ | សកម្មភាព | ធ្វើអ្វី |
|---|---|---|---|
| 1 | `app/Http/Controllers/AuthController.php` | ជំនួស (ឯកសារទទេដែលអ្នកបង្កើត) | កូដ register, login, logout, me |
| 2 | `app/Models/User.php` | ជំនួស | ថែម `student_id`, `phone` ក្នុង `#[Fillable]` |
| 3 | `routes/api.php` | ជំនួស | ចុះឈ្មោះ route `/api/register`, `/login`, `/logout`, `/me` |
| 4 | `database/migrations/2026_11_18_022223_add_student_fields_to_users_table.php` | ជំនួស (ឯកសារទទេដែលអ្នកបង្កើត) | បន្ថែម column ក្នុងតារាង `users` |
| 5 | `database/sql/create_admin.sql` | ថ្មី | SQL បង្កើត admin ដំបូង (run ក្នុង phpMyAdmin) |

ឯកសារ **`config/cors.php` មិនត្រូវកែទេ** ព្រោះអ្នកមាន `api/*` និង `http://localhost:5173` រួចហើយ។

> ប្រយ័ត្ន: បើអ្នកធ្លាប់ចម្លង `app/Http/Controllers/Api/AuthController.php` (ពី zip មុន) សូមលុបវា ព្រោះឥឡូវប្រើ `app/Http/Controllers/AuthController.php` តែមួយ។

---

## 2. ពន្យល់ឯកសារនីមួយៗ

### 2.1 `AuthController.php`
| Function | Route | តួនាទី |
|---|---|---|
| `register` | `POST /api/register` | ពិនិត្យទិន្នន័យ រួចបង្កើតគណនី (role = `student` ជានិច្ច) |
| `login` | `POST /api/login` | ពិនិត្យ email + password រួចផ្ដល់ `token` និង `user` |
| `logout` | `POST /api/logout` | លុប token បច្ចុប្បន្ន |
| `me` | `GET /api/me` | ផ្ដល់ព័ត៌មានអ្នកប្រើដែលកំពុង login |

ច្បាប់ពិនិត្យ (validation) នៅក្នុង `register`:
- `name`: ចាំបាច់, យ៉ាងតិច 2 តួអក្សរ
- `email`: ត្រូវតែជា email ហើយមិនជាន់គ្នា
- `student_id`: 6 ដល់ 20 តួ (អក្សរ លេខ និង `-`) ហើយមិនជាន់គ្នា
- `phone`: ចាប់ផ្ដើមដោយ `0` ហើយមាន 9 ឬ 10 ខ្ទង់
- `password`: យ៉ាងតិច 8 តួ និងត្រូវមាន `password_confirmation` ដូចគ្នា

### 2.2 `User.php`
- `HasApiTokens` (Sanctum) មានរួចហើយ ប្រើដើម្បីបង្កើត token
- `#[Fillable([...])]` ជាបញ្ជី column ដែលអនុញ្ញាតឱ្យ `User::create()` បំពេញ
- **មិនដាក់ `role` ក្នុង Fillable ដោយចេតនា** ដើម្បីកុំឱ្យអ្នកប្រើដាក់ខ្លួនជា admin តាម API
- `'password' => 'hashed'` ធ្វើឱ្យ password ត្រូវបាន hash ដោយស្វ័យប្រវត្តិ

### 2.3 `routes/api.php`
- `/register`, `/login` ជា route សាធារណៈ
- `/logout`, `/me` ស្ថិតក្នុង `auth:sanctum` មានន័យថាត្រូវការ header `Authorization: Bearer <token>`
- Laravel បន្ថែម prefix `/api` ឱ្យដោយស្វ័យប្រវត្តិ

### 2.4 Migration
បន្ថែម column ទាំងនេះក្នុង `users`:

| Column | ប្រភេទ | ចំណាំ |
|---|---|---|
| `student_id` | varchar(20) | nullable, unique |
| `phone` | varchar(20) | nullable |
| `role` | varchar(20) | លំនាំដើម `student` (`student` / `library` / `admin`) |
| `avatar` | varchar(255) | nullable (URL រូបភាព) |

Migration ពិនិត្យ `hasColumn` មុន ដូច្នេះ **មិន error** ទោះបីអ្នកធ្លាប់ run SQL ក្នុង phpMyAdmin រួចហើយក៏ដោយ។

### 2.5 `create_admin.sql`
បង្កើតគណនី admin ដំបូង (ព្រោះតារាង `users` ទទេ):
- Email: `admin@clu.edu.kh`
- Password: `admin12345` (ដាក់ជា hash bcrypt ក្នុង SQL មិនមែនអក្សរធម្មតា)
- `INSERT IGNORE` មានន័យថា បើមាន email នេះរួចហើយ វានឹងមិន error

---

## 3. លំដាប់ដំណើរការ

1. ដាក់ឯកសារទាំង 5 ចូល backend
2. ក្នុង terminal backend:
   ```bash
   php artisan config:clear
   php artisan migrate
   ```
3. phpMyAdmin → ជ្រើស database `clu26_lms_it17` → ផ្ទាំង **SQL** → paste `create_admin.sql` → **Go**
4. ពិនិត្យ route:
   ```bash
   php artisan route:list --path=api
   ```
   ត្រូវឃើញ `api/register`, `api/login`, `api/logout`, `api/me`
5. បើក server:
   ```bash
   php artisan serve
   ```
6. Frontend: ក្នុង `.env` ដាក់ `VITE_USE_MOCK=false` រួច `Ctrl+C` ហើយ `npm run dev` ម្ដងទៀត
7. Login ជាមួយ `admin@clu.edu.kh` / `admin12345`

បើ `route:list` មិនឃើញ `api/...` សូម run `php artisan install:api` រួចសាកល្បងម្ដងទៀត។

---

## 4. សាកល្បង API ដោយគ្មាន frontend (PowerShell)

**Login:**
```powershell
curl.exe -X POST http://127.0.0.1:8000/api/login -H "Accept: application/json" -H "Content-Type: application/json" -d "{\"email\":\"admin@clu.edu.kh\",\"password\":\"admin12345\"}"
```
ចម្លើយជោគជ័យ:
```json
{ "token": "1|abc...", "user": { "id": 1, "name": "Admin CLU-LMS", "email": "admin@clu.edu.kh", "role": "admin", "avatar": null } }
```

**Me** (ជំនួស TOKEN ដោយ token ពីលើ):
```powershell
curl.exe http://127.0.0.1:8000/api/me -H "Accept: application/json" -H "Authorization: Bearer TOKEN"
```

---

## 5. API Reference

### POST `/api/register`
```json
{
  "name": "Sok Dara",
  "email": "dara@gmail.com",
  "student_id": "CLU-2024-0001",
  "phone": "012345678",
  "password": "abcd1234",
  "password_confirmation": "abcd1234"
}
```
- 201: `{ "message": "Account created" }`
- 422: `{ "message": "...", "errors": { "email": ["The email has already been taken."] } }`

### POST `/api/login`
```json
{ "email": "admin@clu.edu.kh", "password": "admin12345" }
```
- 200: `{ "token": "...", "user": { ... } }`
- 422: `{ "errors": { "email": ["Invalid credentials"] } }`

### POST `/api/logout` និង GET `/api/me`
ត្រូវការ header `Authorization: Bearer <token>`។ បើគ្មាន ឬ token ខុស នឹងបានលទ្ធផល 401។

---

## 6. ដំណោះស្រាយបញ្ហា

| បញ្ហា | ដំណោះស្រាយ |
|---|---|
| `Unknown column 'student_id'` | មិនទាន់ run `php artisan migrate` |
| `Duplicate column name` | ប្រើ migration ថ្មី (មាន `hasColumn`) ជំនួស migration ចាស់ |
| `Class "App\Http\Controllers\AuthController" not found` | ឯកសារ `AuthController.php` មិននៅក្នុង `app/Http/Controllers/` ឬ namespace ខុស |
| 404 លើ `/api/login` | `php artisan route:list --path=api` មិនឃើញ → run `php artisan install:api` ហើយ `php artisan config:clear` |
| CORS error ក្នុង browser | ពិនិត្យ `config/cors.php` ហើយ `php artisan config:clear` រួច restart `php artisan serve` |
| Frontend បង្ហាញ "Please Check Again" | email/password ខុស ឬ `VITE_API_URL` ខុស ឬ backend មិនទាន់ run |
| Login ជោគជ័យតែ role ជា `student` | row ក្នុង `users` មាន `role` មិនត្រូវ ពិនិត្យក្នុង phpMyAdmin |

---

## 7. សុវត្ថិភាព

- ប្ដូរពាក្យសម្ងាត់ `admin12345` មុនដាក់ប្រើពិត
- កុំ push `.env` និងឯកសារ `.sql` ដែលមាន hash password ទៅ GitHub Public
- Role `admin` ត្រូវកំណត់ដោយ database ឬ seeder ប៉ុណ្ណោះ មិនមែនតាម API

# Backend និង Database (clu26_lms_it17)

កាលបរិច្ឆេទ៖ 2026-12-14

## អ្វីដែលបានកែប្រែ

មិនមានការកែ backend code ទេ។ មានតែ SQL script សម្រាប់ database ប៉ុណ្ណោះ។

| Script | គោលបំណង | ស្ថានភាព |
|---|---|---|
| `demo_books.sql` | បន្ថែមសៀវភៅ Demo ២០ (`DEMO-001` ដល់ `DEMO-020`) | បានកែ `c.name` ទៅ `c.name_en`; ត្រូវបញ្ជាក់ថាបញ្ចូលបាន ២០ |
| `demo_descriptions.sql` | បន្ថែម description ឱ្យសៀវភៅ Demo | មិនទាន់បញ្ជាក់ថាបានដំណើរការ |
| SQL ដាក់ `cover_url` | រូបគម្របបណ្តោះអាសន្នពី placehold.co | មិនទាន់បញ្ជាក់ថាបានដំណើរការ |

## Backlog

- [ ] បញ្ជាក់ថាសៀវភៅ Demo ២០ និង description មានក្នុង database
- [ ] ពិនិត្យ `book_copies` ព្រោះសៀវភៅ Demo អាចខ្ចីមិនបាន
- [ ] ពិនិត្យថា API យករូបពី `cover_url` ឬ `cover_image`
- [ ] Upload រូបគម្របពិតឱ្យសៀវភៅលេខ 1 ដល់ 6
- [ ] ប្តូររូបសាកល្បង និង "Test Author" របស់សៀវភៅលេខ 7
- [ ] បំពេញ `name_kh` ក្នុងតារាង `categories` (ឥឡូវ NULL)
- [ ] លុបទិន្នន័យ Demo មុនប្រើប្រាស់ពិត៖ `DELETE FROM books WHERE isbn LIKE 'DEMO-%';`