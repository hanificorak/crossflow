# Security

## Reporting a vulnerability

Please do not open a public issue for security problems. Use GitHub's
[private vulnerability reporting](../../security/advisories/new) on this repository instead,
with steps to reproduce and the version (commit) you tested. You should get an answer within a week.

## What the app does to stay safe

- Sign-in is rate limited per address and per IP; failed attempts are logged.
- Deleting anything needs `DELETE_PASSWORD`, is rate limited, and only hides rows (soft delete).
- The activity log is append-only: the app refuses to change or delete log rows.
- Signed-in pages are sent with `Cache-Control: no-store`; the service worker caches only the offline page.
- Apache sends a strict Content-Security-Policy (no inline scripts), `X-Frame-Options: DENY`,
  `nosniff`, and HSTS when served over HTTPS.
- The app container runs without the database root password; a separate container takes backups.
- Destructive database commands (`migrate:fresh`, `db:wipe`, …) are blocked outside tests, and the
  test suite refuses to run against anything but an in-memory SQLite database.

## Running it safely

- Serve it over HTTPS and set `SESSION_SECURE_COOKIE=true`.
- Bind it to localhost behind a reverse proxy (`APP_PORT=127.0.0.1:8090`) and set `TRUSTED_PROXIES`.
- Use long random values for `APP_KEY`, `DELETE_PASSWORD` and the database passwords, and keep `.env`
  readable by its owner only (`chmod 600 .env`).
- Copy the `backups/` folder off the server regularly; backups contain all financial data.
