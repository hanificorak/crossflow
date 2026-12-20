# CrossFlow

Monthly income, expenses, installments and stock for a small business, in one self-hosted app.
It is built for businesses that also earn or spend across a border, such as a store abroad that buys
from its home country, so it keeps every currency apart and never adds them up.

[Türkçe](docs/README.tr.md)

![Summary](docs/screenshots/summary.png)

<p>
  <img src="docs/screenshots/mobile-summary.png" width="260" alt="Summary on a phone">
  <img src="docs/screenshots/mobile-new-entry.png" width="260" alt="New entry on a phone">
</p>

## Features

- **Sections**: income, expenses, other expenses, and two cross-border sections you can rename or hide.
- **Months**: a month strip at the top; every list and total follows the selected month.
- **Currencies**: any set of ISO codes from `.env` (USD and EUR by default). Totals stay per currency.
- **Installments**: debts the business pays monthly (a van, a machine). Mark each one paid or unpaid; overdue ones stay visible in later months.
- **Inventory**: products with quantity, purchase and sale price, quick +1 / −1 stock buttons.
- **Users and logs**: one administrator, any number of staff. Every change is logged with old and new values; logs cannot be edited or deleted.
- **Safe deleting**: deleting asks for a password from `.env`, and deleted rows stay in the database.
- **Installable**: add it to the home screen or desktop; it works like an app and shows an offline page without a connection.
- **English, Turkish and German**: each user picks a language on their device; numbers and dates are written the local way.

![Installments](docs/screenshots/installments.png)

## Quick start

You need Docker with Compose.

```sh
git clone https://github.com/hanificorak/crossflow.git
cd crossflow
cp .env.example .env
```

Fill these in `.env`:

| Setting | What it is |
|---|---|
| `APP_KEY` | Run `echo "base64:$(openssl rand -base64 32)"` and paste the result |
| `ADMIN_EMAIL`, `ADMIN_PASSWORD` | The administrator created on first start |
| `DELETE_PASSWORD` | Asked before anything is deleted |
| `DB_PASSWORD`, `DB_ROOT_PASSWORD` | Any long random strings |

Then start it:

```sh
docker compose up -d --build
```

Open http://localhost:8090 and sign in. To look around with sample data on an empty install:

```sh
docker compose exec -u www-data app php artisan crossflow:demo
```

The demo command only runs while there are no entries, installments or products, and never deletes anything.

## Configuration

All settings live in `.env`. After a change, recreate the app container:

```sh
docker compose up -d --force-recreate app
```

| Setting | Default | |
|---|---|---|
| `APP_NAME` | `CrossFlow` | Name in the browser tab and the installed app |
| `APP_SHORT_NAME` | `APP_NAME` | Name under the home-screen icon |
| `LOGO_TEXT`, `LOGO_SUBTEXT` | `APP_SHORT_NAME`, none | The wordmark; the subtext is set small and spaced out under it |
| `ICON_LETTER` | first letter of `LOGO_TEXT` | The letter on the app icon |
| `APP_LOCALE` | `en` | Default language: `en`, `tr` or `de`. Logs are written in it |
| `APP_LOCALES` | `en,tr,de` | Languages offered in the switcher; a single one hides it |
| `APP_TIMEZONE` | `UTC` | Also used for the nightly backup time |
| `CURRENCIES` | `USD,EUR` | ISO 4217 codes; the first is the default in forms |
| `CROSS_BORDER` | `true` | `false` hides the two cross-border sections |
| `CROSS_INCOME_LABEL`, `CROSS_EXPENSE_LABEL` | "Cross-border income / expenses" | Names of those sections in every language, e.g. "Income from Spain" |
| `CROSS_INCOME_LABEL_EN`, `_TR`, `_DE` (and `CROSS_EXPENSE_LABEL_…`) | none | The name in one language, e.g. `CROSS_INCOME_LABEL_DE="Einnahmen aus Spanien"` |
| `APP_PORT` | `8090` | Use `127.0.0.1:8090` behind a reverse proxy |
| `BACKUP_TIME` | `03:30` | Time of the nightly backup |
| `COMPOSE_PROJECT_NAME` | `crossflow` | Set it to run more than one copy on one server; each name gets its own database volume |

`ADMIN_*` are only used while there are no users. After the first sign-in you can empty
`ADMIN_PASSWORD`; passwords are changed in the app.

### Behind a reverse proxy (HTTPS)

Bind the app to localhost with `APP_PORT=127.0.0.1:8090`, set `APP_URL` to the public address,
`SESSION_SECURE_COOKIE=true`, and `TRUSTED_PROXIES` to the proxy's IP (for example the Docker
bridge gateway) so that logs show visitors' real IP addresses. A minimal nginx site:

```nginx
server {
    server_name finance.example.com;
    location / {
        proxy_pass http://127.0.0.1:8090;
        proxy_set_header Host $host;
        proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
        proxy_set_header X-Forwarded-Proto $scheme;
    }
}
```

## Backups

Every `docker compose up` writes a full backup to `backups/` before the database is migrated;
if the backup fails, the app does not start. Another backup runs every night at `BACKUP_TIME`.
Old backups are never removed automatically, and they are on the same machine: copy `backups/`
somewhere else regularly. To take one now:

```sh
docker compose run --rm backup
```

> `docker compose down -v` deletes the database volume. Use `docker compose stop` to stop the app.

## Updating

```sh
git pull
docker compose up -d --build
```

## Development

Tests run in their own container, with an in-memory SQLite database and no network, so they cannot
touch a real database:

```sh
docker compose run --rm --build test
```

The stack is Laravel 13 on PHP 8.5, MySQL 8.4, Blade with Tailwind CSS 4, and a little plain JavaScript.
Interface text is written in English with `__()`; Turkish and German live in `lang/tr.json` and `lang/de.json`.
A test fails when a text has no translation in either file.
Adding a language means adding `lang/<code>.json`, `lang/<code>/validation.php` and `lang/<code>/defaults.php`,
and its name in `App\Support\Language::NAMES`.

## Rules the app follows

- Different currencies are never added together.
- A paid installment counts as an expense in the month it was due, not the month it was paid.
- Categories are never deleted, only deactivated; old entries keep them.
- There is one administrator. Users added in the app are staff; only the administrator edits users.
- The administrator's sign-ins are not logged; everything else, failed sign-ins included, is.

## License

MIT, see [LICENSE](LICENSE). The bundled Poppins font is under the SIL Open Font License.
