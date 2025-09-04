# Work Organizer — 12 Lists (PHP + SQLite, optional Google Calendar & Contacts)

A lightweight self‑hosted organizer built around **12 lists** (Projects, Monthly tasks, To‑dos, Important dates, Accounts*, Links, Contacts, Goals, Learnings, Holidays, Quotes, Ideas).  
Backed by **SQLite** and plain **PHP**. Optional integration with **Google Calendar** (to insert events) and **Google People API** (to create/list contacts).

> ⚠️ Security note for “Accounts & Passwords”: by default the app **does not store raw passwords**. If you decide to keep sensitive notes, it uses libsodium to encrypt the “secret_note” field. Provide a 32‑byte key in `.env` as `SECRET_KEY`. Prefer a dedicated password manager whenever possible.

---

## 1) Requirements
- PHP 8.1+ with `pdo_sqlite` and `sodium` extensions enabled
- Composer (for Google APIs only)
- Web server (or `php -S localhost:8000`)

## 2) Quick start (local)
```bash
cd work-organizer-php-sqlite
php -S localhost:8000
# open http://localhost:8000 in your browser
```
> On first run the app will auto‑create `data/app.db` and seed the 12 lists.

## 3) Enable Google Calendar & Contacts (optional)
1. Create a project in **Google Cloud Console** and **enable**:
   - Google Calendar API
   - People API
2. Create **OAuth 2.0 Client ID** (type: Web application). Add an authorized redirect URI:
   - `http://localhost:8000/google_oauth_callback.php` (adjust host if needed)
3. Download the JSON and save it as `google_credentials.json` at the project root.
4. Install client libraries:
```bash
composer require google/apiclient:^2.18
```
5. Copy `.env.sample` to `.env` and fill:
```
APP_URL=http://localhost:8000
SECRET_KEY=<32-bytes-hex-or-base64>
```
6. Visit the app → **Settings → Connect Google**. The token will be stored in `data/google_token.json`.

## 4) Project structure
```
work-organizer-php-sqlite/
├─ assets/
│  ├─ styles.css
│  └─ app.js
├─ lib/
│  ├─ db.php
│  ├─ util.php
│  ├─ crypto.php
│  └─ google.php
├─ data/                # auto-created
├─ index.php            # UI + routes
├─ actions.php          # AJAX endpoints
├─ init_db.php          # create tables, seed lists
├─ google_oauth_callback.php
├─ composer.json        # for google/apiclient
├─ .env.sample
└─ README.md
```

## 5) Notes
- If `vendor/autoload.php` or `google_credentials.json` are missing, Google buttons are hidden.
- You can import/export the SQLite DB from `data/app.db`.
- All forms use simple server‑side validation. For production, add CSRF and stronger validation as needed.

Enjoy!