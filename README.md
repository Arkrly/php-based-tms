# Edge Task Management (ETMS)

Modern task + leave tracker split into a PHP/Postgres API and a Bootstrap/jQuery frontend.

## Stack
- Backend: PHP 8.2 (webdevops/php-apache) + PostgreSQL 16
- API: Custom router (see `api/index.php`), PDO services, JSON responses
- Frontend: Static SPA (`index.html`, `frontend/assets/*`) with Bootstrap 5, jQuery, custom theme

## Quick Start
1. `docker-compose up -d`
2. `docker-compose exec app php api/bin/migrate.php`
3. Visit `http://localhost:8080`

Default admin: `admin@etms.local / admin123`

## API Smoke Tests
```pwsh
$session = New-Object Microsoft.PowerShell.Commands.WebRequestSession
Invoke-RestMethod http://localhost:8080/api/meta
Invoke-RestMethod http://localhost:8080/api/profile -WebSession $session
```

## Frontend Flows
- Users: self-register, update task status, submit leave
- Admins: create/edit/delete tasks, approve/reject leave, global "New task" CTA in navbar

## Repo Layout
```
api/                # PHP API (router, services, migrations)
frontend/assets/    # CSS + JS for SPA
index.html          # Single entrypoint UI
```

Keep legacy PHP pages removed; extend via new API endpoints + SPA modules.
