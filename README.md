# University HomeStay POS

Windows desktop POS modernization.

## Layout

| Path | Role |
|---|---|
| `frontend/` | Electron + React + TypeScript + Vite |
| `backend/` | Laravel 12 API |
| `POS Memory/` | Obsidian project docs |

## AI Context Architecture

- `AGENTS.md` contains repository entry rules.
- `CONTEXT.md` routes tasks to the smallest relevant context.
- `POS Memory/` remains the canonical project memory; `references/` routes by domain and `phases/` records phase contracts.
- `graphify-out/` is generated structural evidence for code relationships, not business authority.
- Obsidian visualizes the linked POS Memory vault, ICM routes selective documentation context, and Graphify maps source-code structure.

## Frontend

```powershell
cd frontend
npm install
npm run dev
```

Copy `frontend/.env.example` to `frontend/.env` if needed. API base URL:

```
VITE_API_BASE_URL=http://127.0.0.1:8000
```

The API exposes a public health check at `GET /api/health`. Set `VITE_API_BASE_URL` before building Electron. The renderer allows connections to that HTTP(S) origin. During development it uses the Vite HTTP origin. Production bundles use the registered secure `pos://app` renderer origin, which Laravel allows in its CORS configuration.

## Backend

```powershell
cd backend
composer install
if (-not (Test-Path .env)) {
    Copy-Item .env.example .env
    php artisan key:generate
}
php artisan migrate
php artisan serve
```

Health check: [http://127.0.0.1:8000/api/health](http://127.0.0.1:8000/api/health)

Set the local MySQL or MariaDB connection in `backend/.env` before migrating. PHP needs the Composer platform requirements and BCMath for fixed-decimal reporting. Run `php artisan db:seed` only for a disposable development setup. It creates example accounts with known test passwords.

## Communication

- **HTTP** — React → Laravel 12 API → MySQL (application data)
- **IPC** — React → Electron Main → hardware (desktop/native; separate)

## Stack notes

- Backend is **Laravel 12** (locked). Do not use Laravel 13 for this project.
- The active workspaces are Admin, Manager, Cashier, Accounting, Production, and Costing. See [role workspaces](POS%20Memory/references/role-workspaces.md).
- For deployment, verify `APP_ENV=production`, `APP_DEBUG=false`, a persistent private `APP_KEY`, authorized database credentials, and a reachable API from each workstation. Keep development seed credentials out of the deployment. Verify backups and a restore rehearsal before applying migrations to operational data.
- The current frontend scripts produce an Electron application bundle. Installer packaging, workstation installation, and printer acceptance are separate validation steps.
