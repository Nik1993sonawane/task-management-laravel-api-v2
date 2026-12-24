# Task Management Laravel API

Laravel 12 REST API with Sanctum bearer-token authentication and MySQL. The API serves the React Login, Admin and User portals. Django shares the MySQL `tasks` table for overdue updates.

GitHub repository: [task-management-laravel-api](https://github.com/Nik1993sonawane/task-management-laravel-api)

## Current URLs

- Local API base: `http://127.0.0.1:8000/api`
- API health check: `http://127.0.0.1:8000/up`
- Live API URL: **Not deployed yet**
- Live front-end testing URL: **Not deployed yet**

## Setup (Windows)

1. Install PHP 8.2+, Composer, and MySQL 8+.
2. Run `database/Query.txt` in MySQL Workbench/phpMyAdmin, or create the database and use Laravel migrations instead.
3. Copy `.env.example` to `.env`; set `DB_CONNECTION=mysql`, `DB_HOST`, `DB_PORT`, `DB_DATABASE=task_management`, `DB_USERNAME`, and `DB_PASSWORD` to match MySQL.
4. Run `composer install`, `php artisan key:generate`, and `php artisan db:seed`.
5. Start the API with `php artisan serve --host=127.0.0.1 --port=8000`.

If you did not run `database/Query.txt`, run `php artisan migrate --seed` instead of `php artisan db:seed`.

## Local test credentials

- Admin: username `admin`, password `TaskAdmin@2026!`
- Demo User 1: username `aruna.demo`, password `ArunaDemo@2026!`
- Demo User 2: username `nikhil.demo`, password `NikhilDemo@2026!`

The demo users are optional: set `SEED_DEMO_USERS=true` in `.env` before `php artisan db:seed`. The credentials are for local development only; replace the Admin password and disable demo seeding before deployment.

## API overview

- `POST /api/login` — login with `identifier`, `password`, and `role`; returns a Sanctum bearer token.
- `POST /api/register` or `/api/registration-requests` — submit a registration request for Admin approval.
- `GET /api/me`, `POST /api/logout` — current account and token logout.
- Authenticated project/task reads; Admin-only project/user/task management.
- Users can only access their own assigned tasks. Overdue tasks cannot return to `IN_PROGRESS`; only Admin can close an `OVERDUE` task.
- Validation, authentication and authorization errors use JSON responses.

## Environment

Never commit `.env`, database passwords, production credentials, or generated tokens. Set `APP_URL` and allowed CORS origins to the real hosted front-end/API URLs when deployment is configured. No live URL is available yet.
