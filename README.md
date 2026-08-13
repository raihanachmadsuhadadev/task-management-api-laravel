# Task Management API

## Overview

Task Management API is an intermediate Laravel 13 REST API project demonstrating token authentication, user-owned CRUD, authorization, validation, filtering, pagination, database seeding, and feature testing without a frontend.

## Features

- Laravel Sanctum register, login, authenticated-user, and logout endpoints
- User-owned task CRUD with Policy authorization
- Status and priority filters, title search, and combined filters
- Ten-item pagination with `data`, `links`, and `meta`
- Form Request validation and API Resources
- Eloquent relationships and MySQL persistence
- Task factory, local demo seeder, and isolated feature tests

## Tech Stack

- Laravel 13
- PHP 8.4+
- MySQL
- Laravel Sanctum
- Eloquent ORM
- PHPUnit
- Insomnia for manual API testing

## Laravel Concepts Practiced

Routing, controllers, Eloquent models and relationships, migrations, Form Requests, Policies, API Resources, middleware, Sanctum authentication, factories, seeders, pagination, and feature testing.

## Project Structure

```text
app/
├── Http/Controllers/Api/
├── Http/Requests/Auth/
├── Http/Requests/Task/
├── Http/Resources/
├── Models/
└── Policies/
database/
├── factories/TaskFactory.php
├── migrations/
└── seeders/DatabaseSeeder.php
routes/api.php
tests/Feature/
```

## Requirements

- PHP 8.3+
- Composer
- MySQL Server

Laravel Herd is suitable for local PHP development. XAMPP or Laragon are not required.

## Getting Started

Enter the project directory after obtaining it and install dependencies:

```bash
cd task-management-api-laravel
composer install
```

Copy `.env.example` to `.env`, generate an application key, then fill in the local MySQL password without committing it:

```bash
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

The API is available at `http://127.0.0.1:8000/api`.

## Demo Account

- Email: `demo@example.com`
- Password: `password`

These credentials are created only by the local development seeder.

## Authentication

Register or log in to receive a Sanctum token. Send it to protected endpoints with `Authorization: Bearer <token>`.

## API Endpoints

| Method | Endpoint | Description |
| --- | --- | --- |
| POST | `/api/auth/register` | Register and receive a token |
| POST | `/api/auth/login` | Log in and receive a token |
| GET | `/api/auth/me` | Return authenticated user |
| POST | `/api/auth/logout` | Revoke current token |
| GET | `/api/tasks` | List the current user's tasks |
| POST | `/api/tasks` | Create a task |
| GET | `/api/tasks/{task}` | Show an owned task |
| PUT/PATCH | `/api/tasks/{task}` | Update an owned task |
| DELETE | `/api/tasks/{task}` | Delete an owned task |

## Filtering and Pagination

```text
/api/tasks?status=todo
/api/tasks?priority=high
/api/tasks?search=Laravel
/api/tasks?status=todo&priority=high&search=Laravel&page=2
```

For Insomnia, create an environment with `base_url` set to `http://127.0.0.1:8000/api` and a `token` value. Group requests under Auth and Tasks, and use `Bearer {{ token }}` for protected calls.

## Testing and Formatting

Tests use SQLite in memory and do not touch the development MySQL database.

```bash
php artisan test
vendor/bin/pint
```

## Screenshots

![Login response](screenshots/login.png)
![Create task response](screenshots/create-task.png)
![Paginated task list](screenshots/task-list.png)

## Project Scope

The project intentionally excludes a frontend, teams, project entities, notifications, attachments, and other large project-management features so it can focus on Laravel REST API fundamentals.
