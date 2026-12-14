# Εσωτερικό Issue Tracker

Internal issue tracker for reports from organisation teams. Laravel 13, Blade, MariaDB/MySQL, local install on WAMP/XAMPP.

## Requirements (verified on this machine)

| Component | Version used | Notes |
|---|---|---|
| PHP | 8.3.28 (CLI and Apache via WAMP `php8.3.28`) | Laravel 13 requires `^8.3`. Extensions: `pdo_mysql`, `mbstring`, `fileinfo`, `openssl`, `intl`, `curl`, `gd` or `exif` as needed. |
| Composer | 2.9.x | |
| Database | MariaDB 11.4.9 (WAMP/XAMPP) | `127.0.0.1`, port **3307**, user `root`, empty password (local). Database: `issue_tracker_db`. |
| Apache | 2.4.65 (WAMP) | Virtual host `issues.io` → `public/` |
| Mail | Mailtrap (SMTP sandbox) | Credentials go into `.env` only. |

Table engine: the app forces **InnoDB** (`config/database.php`, `engine => InnoDB`). The WAMP MariaDB default storage engine is MyISAM, which has no transactions or foreign keys, so do not remove that setting.

## Local setup

1. **Hosts file** (as administrator), `C:\Windows\System32\drivers\etc\hosts`:
   ```
   127.0.0.1 issues.io
   ```
2. **Apache virtual host** (WAMP `conf/extra/httpd-vhosts.conf`): `ServerName issues.io`, `DocumentRoot "c:/wamp64/www/issue-tracker/public"`, `AllowOverride All`, PHP 8.3.28 via `FCGIPHPVERSION`. Restart Apache from the WAMP tray after changing it.
3. **Dependencies**
   ```
   composer install
   ```
   The Minia theme CSS is already in `public/build/` (copied from the purchased theme). The theme SCSS source is in `theme/scss/` and needs Bootstrap 5.3.8 if you recompile it (`npm install bootstrap@5.3.8`).
4. **Environment**
   ```
   copy .env.example .env
   php artisan key:generate
   ```
   Set the Mailtrap values in `.env`:
   ```
   MAIL_HOST=sandbox.smtp.mailtrap.io
   MAIL_PORT=2525
   MAIL_USERNAME=<mailtrap username>
   MAIL_PASSWORD=<mailtrap password>
   ```
5. **Database**: create the empty database, then migrate and seed:
   ```
   # create database issue_tracker_db (utf8mb4_unicode_ci) in MariaDB on port 3307
   php artisan migrate --seed
   ```
   The seeder creates the platform **DUA**, the categories *Bug*, *Αίτημα λειτουργίας*, *Βοήθεια*, the teams *Developers* and *Systems*, and these users (their passwords are printed once by the seeder):
   - `s.karagiannis@egov.demokritos.gr`: admin
   - `g.iordanidis@egov.demokritos.gr`, `v.diakoumakos@egov.demokritos.gr`: developer, team *Developers*
   - `l.manousos@egov.demokritos.gr`: user, team *Systems*

   Set your own password with **Ξέχασα τον κωδικό** (requires Mailtrap) on the login page.
6. **Queue worker** (required for all email and in-app notifications; jobs are stored in the `jobs` table):
   ```
   php artisan queue:work
   ```
   Keep it running. Use `--stop-when-empty` to process only the pending jobs.
7. **Open** `http://issues.io`.

## Roles and rules

- **Admin**: all issues, users and invitations, teams, platforms, categories, priorities, reassignment, reopening and the monthly report.
- **Developer**: same visibility as a user (own issues and team issues). Can log time and change status on issues they are assigned to. Sees internal comments on issues they can see.
- **User**: submits issues, comments, closes visible issues. Can self-assign only when the admin has enabled *Αυτοανάθεση* for the account.
- **Guest**: submits without an account from `/` (home). The guest enters an email, receives a link valid for 24 hours, and the link opens the report form for that email only. The submitted request enters the queue at once and a private link (30 days) gives access to that one request only.
- **Login** is at `/login`. Password reset is at `/forgot-password`.

Invitations are valid for 7 days and can be used once. Confirmation links are valid for 24 hours and can be used once. Private links are tied to a reference number and an issue, so a link for one request does not open another.

Concurrent changes: every status change, assignment and settings change carries the issue's `lock_version`. A form that was opened before another change is rejected with a message instead of overwriting the newer value.

## Monthly report

`Διαχείριση → Μηνιαία αναφορά`: filter by month, developer, platform and category. Dates use Europe/Athens; each entry uses its work date, and entries stay with their author after reassignment. CSV export is UTF-8 with a BOM so Excel shows Greek text correctly.

## Tests

```
php artisan test
```

The suite (18 tests) runs on SQLite in memory by default. It was also run against MariaDB 11.4 (`issue_tracker_test`, InnoDB) with the same results. It covers invitations and roles, guest email step and signed form links, private-link access (expired and foreign links), visibility of *Δικά μου* and *Της ομάδας μου*, self-assignment permissions, reassignment notices and history, stale-version rejection, status and close/reopen rules, internal comments and attachments, and monthly report data across two months.

## Not included in this version

- SMS or **apiphone** notifications (planned for later; notifications are organised per event so channels can be added).
- LDAP/SSO (not required).
- Final design: screens use the Minia theme and basic layouts; the final design is to be applied once delivered.
