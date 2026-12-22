<div align="center">

<img src="docs/icon.png" width="96" height="96" alt="CrossFlow icon">

# CrossFlow

**Income, expenses, installments and stock for a small business, in one self-hosted app.**

Built for businesses whose money crosses a border: every currency stays separate, and amounts are never added across currencies.

[![Tests](https://github.com/hanificorak/crossflow/actions/workflows/tests.yml/badge.svg)](https://github.com/hanificorak/crossflow/actions/workflows/tests.yml)
[![License: MIT](https://img.shields.io/badge/license-MIT-f6bd60.svg)](LICENSE)
![PHP 8.5](https://img.shields.io/badge/PHP-8.5-777BB4?logo=php&logoColor=white)
![Laravel 13](https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white)
![Docker](https://img.shields.io/badge/Docker-ready-2496ED?logo=docker&logoColor=white)
<br>
[![GitHub stars](https://img.shields.io/github/stars/hanificorak/crossflow?style=social)](https://github.com/hanificorak/crossflow/stargazers)
[![Follow @hanificorak](https://img.shields.io/github/followers/hanificorak?label=Follow&style=social)](https://github.com/hanificorak)

[Quick start](#quick-start) · [Features](#features) · [Screenshots](#screenshots) · [Configuration](#configuration) · [Türkçe](docs/README.tr.md) · [Detailed guide (TR)](https://guncelkod.com/articles/acik-kaynak/acik-kaynak-gelir-gider-ve-stok-takip-uygulamasi-crossflow-ozellikler-ve-docker-ile-kurulum)

</div>

> [!TIP]
> **Find CrossFlow useful?** Please [give it a ⭐ star](https://github.com/hanificorak/crossflow/stargazers). It helps other people find the project.
> [Follow @hanificorak](https://github.com/hanificorak) on GitHub for new releases and projects, and visit **[guncelkod.com](https://guncelkod.com)** for up-to-date articles on software development.

<p align="center">
  <img src="docs/screenshots/summary.png" alt="CrossFlow summary page">
</p>

## Contents

- [Why CrossFlow](#why-crossflow)
- [Features](#features)
- [Screenshots](#screenshots)
- [Tech stack](#tech-stack)
- [Quick start](#quick-start)
- [Configuration](#configuration)
- [Running in production](#running-in-production)
- [Languages](#languages)
- [Backups and updates](#backups-and-updates)
- [Development](#development)
- [How the numbers work](#how-the-numbers-work)
- [Security](#security)
- [Contributing](#contributing)
- [Support the project](#support-the-project)
- [License](#license)

## Why CrossFlow

Small stores often track their money in a spreadsheet, until several people edit it and several currencies end up in one column.
CrossFlow takes the place of that spreadsheet:

- **One place for the month.** Income, expenses, installments due and stock, all for the selected month.
- **Currencies stay separate.** A store abroad that pays suppliers in its home country sees each currency's balance on its own, never a mixed total.
- **Every change has an owner.** Each addition, edit and deletion is logged with who made it and the old and new values, and logs cannot be changed.
- **Your data stays on your server.** It runs with Docker on your own machine, with automatic database backups.

## Features

**Money**
- Five sections: income, expenses, other expenses, and two **cross-border sections** (for example *Income from Spain* and *Expenses to Spain*) that you can rename per language or hide.
- Any set of **currencies** by ISO code (`USD,EUR`, `TRY,EUR`, `GBP,CHF`…). Totals, charts and balances are kept per currency.
- A **month strip** at the top; every list, total and chart follows the selected month.
- **Categories** per section, with a per-category breakdown and a six-month income and expense chart.

**Installments**
- Debts the business pays monthly (a delivery van, a workshop machine), with one installment per month.
- Mark each installment **paid or unpaid**; overdue ones stay visible in later months until they are paid.
- A changed amount applies to unpaid installments only.

**Inventory**
- Products with code, category, quantity, purchase and sale price.
- Quick **+1 / −1** stock buttons, stock value, search and a category filter. Stock never goes below zero.

**Team and audit**
- One administrator and any number of staff accounts.
- A complete **activity log**: sign-ins, failed sign-ins, additions, edits with old and new values, deletions, payments and stock changes.
- **Password-protected deleting**: every deletion asks for a separate password from `.env`, is rate-limited, and keeps the row in the database.

**Everywhere**
- **English, Turkish and German**. Each user picks a language on their own device; numbers, dates and amounts follow that language (`$1,250.50`, `1.250,50 €`).
- A **mobile-first** design that also works on desktop and can be **installed as an app** on phones and computers, with an offline page.
- Your own **brand**: name, wordmark and app icon come from `.env`.

## Screenshots

<table>
  <tr>
    <td width="50%"><img src="docs/screenshots/installments.png" alt="Installments"><p align="center"><sub>Installments: paid, unpaid and overdue</sub></p></td>
    <td width="50%"><img src="docs/screenshots/inventory.png" alt="Inventory"><p align="center"><sub>Inventory with quick stock buttons</sub></p></td>
  </tr>
  <tr>
    <td width="50%"><img src="docs/screenshots/logs.png" alt="Activity log"><p align="center"><sub>Activity log with old and new values</sub></p></td>
    <td width="50%"><img src="docs/screenshots/login.png" alt="Sign in"><p align="center"><sub>Sign in, with the language switcher</sub></p></td>
  </tr>
</table>

<p align="center">
  <img src="docs/screenshots/mobile-summary.png" width="250" alt="Summary on a phone">
  &nbsp;
  <img src="docs/screenshots/mobile-new-entry.png" width="250" alt="New entry on a phone">
  &nbsp;
  <img src="docs/screenshots/mobile-menu.png" width="250" alt="Menu on a phone">
</p>

## Tech stack

| Layer | Technology |
|---|---|
| Backend | [Laravel 13](https://laravel.com) on PHP 8.5 |
| Database | MySQL 8.4 |
| Frontend | Blade, [Tailwind CSS 4](https://tailwindcss.com) and a little plain JavaScript (no framework) |
| Runtime | Docker Compose: app (Apache), database, backup and nightly backup containers |
| Tests | PHPUnit in an isolated container with in-memory SQLite and no network |

## Quick start

> [!NOTE]
> A detailed **Turkish usage and installation guide** is available on guncelkod.com: [CrossFlow: features and setup with Docker](https://guncelkod.com/articles/acik-kaynak/acik-kaynak-gelir-gider-ve-stok-takip-uygulamasi-crossflow-ozellikler-ve-docker-ile-kurulum).

You only need **Docker with Compose**.

```sh
git clone https://github.com/hanificorak/crossflow.git
cd crossflow
cp .env.example .env
```

Fill in these values in `.env`:

| Setting | What to put there |
|---|---|
| `APP_KEY` | The output of `echo "base64:$(openssl rand -base64 32)"` |
| `ADMIN_EMAIL`, `ADMIN_PASSWORD` | The administrator created on first start |
| `DELETE_PASSWORD` | The password asked before anything is deleted |
| `DB_PASSWORD`, `DB_ROOT_PASSWORD` | Long random strings |

Start it:

```sh
docker compose up -d --build
```

Open **http://localhost:8090** and sign in with the administrator account.

**Want to look around first?** Load sample data into an empty install:

```sh
docker compose exec -u www-data app php artisan crossflow:demo
```

The demo command adds six months of entries, installment plans and products. It runs only while the database has no entries, installments or products, and it never deletes anything.

## Configuration

All settings live in `.env`. After changing one, recreate the app container:

```sh
docker compose up -d --force-recreate app
```

| Setting | Default | Description |
|---|---|---|
| `APP_NAME` | `CrossFlow` | Name in the browser tab and the installed app |
| `APP_SHORT_NAME` | `APP_NAME` | Name under the home-screen icon |
| `LOGO_TEXT`, `LOGO_SUBTEXT` | `APP_SHORT_NAME`, none | The wordmark; the subtext is set small and spaced out under it |
| `ICON_LETTER` | first letter of `LOGO_TEXT` | The letter on the generated app icon |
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

`ADMIN_*` are used only while there are no users. After the first sign-in you can empty `ADMIN_PASSWORD`; passwords are changed in the app.

<details>
<summary><b>Example: a store in Germany that buys from Türkiye</b></summary>

```dotenv
APP_NAME="Example Furniture"
LOGO_TEXT=Example
LOGO_SUBTEXT=furniture
APP_LOCALE=de
APP_TIMEZONE=Europe/Berlin
CURRENCIES=EUR,TRY
CROSS_INCOME_LABEL_DE="Einnahmen aus der Türkei"
CROSS_EXPENSE_LABEL_DE="Ausgaben in die Türkei"
CROSS_INCOME_LABEL_TR="Türkiye'den Gelirler"
CROSS_EXPENSE_LABEL_TR="Türkiye'ye Giderler"
CROSS_INCOME_LABEL_EN="Income from Türkiye"
CROSS_EXPENSE_LABEL_EN="Expenses to Türkiye"
```

</details>

## Running in production

Bind the app to localhost with `APP_PORT=127.0.0.1:8090`, put a reverse proxy with HTTPS in front of it, and set:

- `APP_URL` to the public address,
- `SESSION_SECURE_COOKIE=true`,
- `TRUSTED_PROXIES` to the proxy's IP (for example the Docker bridge gateway), so that logs show visitors' real IP addresses.

A minimal nginx site (add HTTPS with Certbot or your own certificate):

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

## Languages

The interface ships in **English, Turkish and German**. `APP_LOCALE` sets the default language; each user can switch on the sign-in page or in the menu, and the choice is kept on their device.

- Amounts, numbers and dates follow the selected language.
- Logs are always written in the default language, so the whole team reads the same history.
- A test fails when any text lacks a Turkish or German translation.

**Adding a language:** add `lang/<code>.json`, `lang/<code>/validation.php` and `lang/<code>/defaults.php` (the categories created on first start), then add the language's name to `App\Support\Language::NAMES`. Pull requests with new languages are welcome.

## Backups and updates

Every `docker compose up` writes a full database backup to `backups/` **before** migrating; if the backup fails, the app does not start. Another backup runs every night at `BACKUP_TIME`.

Old backups are never removed automatically, and they are on the same machine: copy `backups/` somewhere else regularly. To take one now:

```sh
docker compose run --rm backup
```

To update:

```sh
git pull
docker compose up -d --build
```

> [!WARNING]
> `docker compose down -v` deletes the database volume. Use `docker compose stop` to stop the app.

## Development

Tests run in their own container, with an in-memory SQLite database and no network, so they cannot touch a real database:

```sh
docker compose run --rm --build test
```

GitHub Actions runs the same tests on every push to `main` and on every pull request.

```
app/
  Enums/          Section (income, expenses, …) and Role
  Http/           controllers and middleware (delete password, language, access)
  Models/         entries, installments, inventory, categories, users, activity log
  Support/        Currency, Money, Format, Language, Month, app icon
lang/             en, tr, de: interface texts, validation messages, default categories
resources/views/  Blade templates and components
docker/           Apache, entrypoint and backup scripts
tests/Feature/    feature tests
```

Interface text is written in English with `__()`; Turkish and German live in `lang/tr.json` and `lang/de.json`.

## How the numbers work

- Different currencies are never added together.
- A paid installment counts as an expense in the month it was due, not the month it was paid.
- Categories are never deleted, only deactivated; old entries keep them.
- Deleted entries are soft-deleted: they leave lists and totals but stay in the database.
- There is one administrator. Users added in the app are staff; only the administrator edits users.
- The administrator's sign-ins are not logged; everything else, failed sign-ins included, is.

## Security

Please report vulnerabilities privately through [GitHub's private vulnerability reporting](https://github.com/hanificorak/crossflow/security/advisories/new), not in public issues. See [SECURITY.md](SECURITY.md) for details and for what the app does to stay safe.

## Contributing

Issues and pull requests are welcome. Before opening a pull request:

1. Run the tests with `docker compose run --rm --build test`.
2. Wrap new interface text in `__()` and add its Turkish and German translations.
3. Keep changes focused: one feature or fix per pull request.

## Support the project

If CrossFlow saves you time, you can support it in a few seconds:

- ⭐ **[Star the repository](https://github.com/hanificorak/crossflow/stargazers)** so that others can discover CrossFlow.
- 👤 **[Follow @hanificorak](https://github.com/hanificorak)** on GitHub for new releases and projects.
- 🌐 **Visit [guncelkod.com](https://guncelkod.com)** for up-to-date articles and content on software development.

## License

Released under the [MIT License](LICENSE). You are free to use, modify and distribute it, including commercially.
The bundled Poppins font is licensed under the SIL Open Font License.
