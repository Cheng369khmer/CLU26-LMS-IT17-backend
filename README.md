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

Routes are defined in `routes/api.php`. List all registered routes with:

```bash
php artisan route:list
```

Authentication uses Laravel Sanctum. Send the token in the request header:

```
Authorization: Bearer <token>
```

> Endpoint documentation (books, members, borrowing) will be added as the features are built.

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