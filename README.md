# Attendance Management

Role-based attendance and leave app with clock-in, leave approvals, a leave calendar, and a today absentees chart.

## Stack

- **Backend:** Laravel 13 API (PHP 8.3), Sanctum cookie sessions
- **Frontend:** React + TypeScript (Vite)
- **PostgreSQL:** users, roles, teams, identities, attendance, leave, holidays
- **MongoDB:** HTTP sessions, audit logs, dashboard activity
- **Runtime:** Docker Compose (`nginx`, `php-fpm`, Vite, Postgres, Mongo)

## Quick start

1. Install [Docker Desktop](https://www.docker.com/products/docker-desktop/) and make sure it is running.
2. Copy environment files and set an application key:

```bash
copy .env.example .env
copy .env.example backend\.env
```

On macOS/Linux use `cp` instead of `copy`.

3. Start the stack:

```bash
docker compose up --build
```

The backend container waits for Postgres and Mongo, generates `APP_KEY` if needed, migrates, and seeds.

4. Open [http://localhost:5173](http://localhost:5173).

The SPA talks to the API through the Vite proxy. Nginx also exposes the API at [http://localhost:8080](http://localhost:8080).

## Demo accounts

Password for every seeded user: `password`

| Role | Email |
| --- | --- |
| Admin | `admin@example.com` |
| Manager | `manager@example.com` |
| Employee | `alice@example.com` |
| Employee | `bob@example.com` |
| Employee | `cara@example.com` |

Seed data clocks in Alice and the manager, puts Bob on approved leave today, and leaves Cara absent with a pending leave request.

## Roles

- **Employee:** clock in/out, apply for leave, view own listing, calendar, and dashboard.
- **Manager:** everything an employee can do, plus approve or reject team leave and see team status.
- **Admin:** org-wide dashboard, calendar, absentees, and `POST /api/users` to create accounts.

Today’s status rules:

- **On leave:** approved leave covering today
- **Present:** clocked in today and not on leave
- **Absent:** no clock-in and no approved leave covering today

## Google and OpenID

Local demo login works without OAuth credentials. Linking buttons are on the profile page.

Set these in `.env` (and keep `backend/.env` in sync if you run Artisan on the host):

```env
GOOGLE_CLIENT_ID=
GOOGLE_CLIENT_SECRET=
GOOGLE_REDIRECT_URI=http://localhost:5173/auth/google/callback

OIDC_CLIENT_ID=
OIDC_CLIENT_SECRET=
OIDC_REDIRECT_URI=http://localhost:5173/auth/oidc/callback
OIDC_ISSUER=https://your-issuer.example.com
```

Google Cloud OAuth client type: Web application. Authorized redirect URI must match `GOOGLE_REDIRECT_URI`.

The OpenID provider must publish `/.well-known/openid-configuration` and return `email` (and preferably `name`) in the ID token or userinfo.

If credentials are empty, Google/OpenID redirects return to the login page with `oauth_not_configured`.

## API overview

Cookie auth: `GET /sanctum/csrf-cookie`, then `POST /api/login`. Send cookies with `credentials: 'include'`.

| Method | Path | Purpose |
| --- | --- | --- |
| POST | `/api/login` | Email/password login |
| POST | `/api/logout` | End session |
| GET | `/api/me` | Current user |
| GET | `/auth/google/redirect` | Start Google login or link |
| GET | `/auth/oidc/redirect` | Start OpenID login or link |
| GET/DELETE | `/api/identities` | List or unlink Google/OpenID |
| POST | `/api/attendance/clock-in` | Clock in |
| POST | `/api/attendance/clock-out` | Clock out |
| GET/POST | `/api/leaves` | List or apply for leave |
| POST | `/api/leaves/{id}/approve` | Approve leave |
| POST | `/api/leaves/{id}/reject` | Reject leave |
| GET | `/api/calendar` | Approved leave and holidays |
| GET | `/api/dashboard/users` | Users with today’s status |
| GET | `/api/dashboard/absentees` | Present / on leave / absent totals |
| POST | `/api/users` | Admin-only user create |

## Project layout

```text
backend/          Laravel API
frontend/         React SPA
docker/nginx/     Nginx config for PHP-FPM
docker-compose.yml
.cursor/rules/    Project best-practice rules
```

## Tests

From `backend/` (PHPUnit uses SQLite in memory):

```bash
php artisan test
```

## Notes

- Registering new users is admin-only. Demo users are created by the seeder.
- MongoDB is not used for attendance or leave records.
- Cursor rules in `.cursor/rules` describe API, React, database, auth, and Docker conventions.
