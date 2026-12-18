# SMART RA & PR NOTES GENERATOR PRO

## GitHub Pages Static Browser Edition
The root `index.html` is a static-only edition for GitHub Pages. It uses browser `localStorage`; data is limited to the current browser profile and is not synchronized. It does not provide PHP sessions, real authentication, MySQL, cross-user sharing, or server APIs. Its browser analyzer runs conservative explicit-pattern matching on guideline save, preserves matching source sentences, and marks findings `NEEDS REVIEW`; it is not AI and must not be treated as authoritative. Only manually verified, explicitly allowed materials can be selected in the RA generator. Keep using the PHP app on a PHP/MySQL host if shared data or server APIs are required.

To publish the static edition:
1. Push `index.html` and the referenced `assets/css/static-app.css` and `assets/js/static-app.js` to the repository's `main` branch.
2. In GitHub, open **Settings → Pages** and choose **Deploy from a branch**, branch `main`, folder `/ (root)`.
3. Wait for the Pages deployment, then open the Pages URL shown in the repository settings.

GitHub Pages is static hosting; it does not run this project's PHP or MySQL. GitHub Pages on a free plan generally requires a public repository. Do not make a private repository public without first reviewing all current and historical content for secrets and deciding that the source may be public.

## Electron Desktop Application
Run in development mode:

```text
npm install
npm start
```

The desktop shell starts XAMPP Apache/MySQL when available, starts the bundled PHP application on `127.0.0.1:8080`, and loads it in a resizable 450 x 800 floating window. Set `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, and `DB_PASS` in the Windows environment before starting the desktop app. Database credentials are intentionally not embedded in source.

### Desktop controls
- Pin/unpin uses Electron `screen-saver` always-on-top level
- Opacity options: 100%, 90%, 80%, 70%, and 60%
- Compact mode hides navigation
- Focus mode opens the RA generator
- Mini mode uses 350 x 500
- Closing hides to tray unless "Exit completely when closing" is enabled
- Window position, size, pin state, opacity, and desktop settings persist

### Desktop shortcuts
- `Ctrl+Shift+S` show/hide
- `Ctrl+Shift+P` pin/unpin
- `Ctrl+Shift+R` RA generator
- `Ctrl+Shift+N` Quick Notes
- `Ctrl+Shift+F` focus mode
- `Ctrl+Shift+M` mini overlay

### Desktop build
```text
npm run dist
```

This creates:
- `dist/SmartNotesSetup.exe`
- `dist/SmartNotesPortable.exe`

For the installer only:
```text
npm run dist:installer
```

For the portable executable only:
```text
npm run dist:portable
```

Set the GitHub owner/repository in `package.json` before enabling production auto updates. Database credentials must be supplied through environment variables or the Windows hosting environment, never committed to source control.

## System Overview
SMART RA & PR NOTES GENERATOR PRO is a PHP/MySQL application for generating standardized RA and PR notes. It is not connected to Salesforce; users copy generated text into Salesforce manually.

## Technology Stack
- PHP 8.2 or newer
- MySQL 8 or newer
- PDO prepared statements
- HTML5, CSS3, Bootstrap 5
- Vanilla JavaScript
- Lucide icons

No PHP framework, Node.js build process, React, Vue, Angular, or npm is used.

## Features
- Secure login, logout, session expiration, and first-administrator setup
- Admin and Agent role-based access
- Premium responsive burgundy/red light and dark themes
- Quick Notes templates, search, categories, favorites-ready database structure, and clipboard copy
- Client practice, exam, guideline version, and document analysis management
- Conservative source-evidence rule extraction and manual rule verification
- RA and PR note generators
- Paginated, permission-aware notes history
- Profile, timezone, theme, password, database status, and application settings
- Admin user management and audit/activity logging

## Project Structure
Key directories include `config`, `includes`, `pages`, `api`, `services`, `assets`, `storage`, and `logs`.

## Database Setup
1. Create or import `database.sql`.
2. The script creates `smart_notes_generator` and all required tables.
3. Configure database environment variables:
   - `DB_HOST`
   - `DB_PORT`
   - `DB_NAME`
   - `DB_USER`
   - `DB_PASS`
   - `APP_BASE_URL` optional application subdirectory

For InfinityFree, `config/database.php` uses the account's MySQL host, database name, and username. Copy `config/database.local.example.php` to `config/database.local.php`, set its `password` value to the database password from the hosting control panel, and upload that local file separately. It is intentionally excluded from Git and desktop builds. The `config/.htaccess` file blocks direct web access to the config directory.

Example:
```text
DB_HOST=database.example.com
DB_PORT=3306
DB_NAME=smart_notes_generator
DB_USER=application_user
DB_PASS=replace-with-a-strong-password
APP_BASE_URL=
```

## Local Development
1. Install PHP 8.2+ with the PDO MySQL extension.
2. Install and start MySQL 8.
3. Import `database.sql`.
4. Set the environment variables above.
5. Start PHP:
   ```text
   php -S 127.0.0.1:8080
   ```
6. Open `http://127.0.0.1:8080/setup.php`.

No XAMPP-specific code or localhost path is required.

## Standard PHP Hosting Deployment
1. Create a MySQL database and least-privilege database user.
2. Upload all project files to a domain or subdirectory document root.
3. Protect `storage`, `logs`, `config`, and `database.sql` from public access.
4. Set environment variables or configure hosting process variables.
5. Import `database.sql` through phpMyAdmin or MySQL CLI.
6. Enable HTTPS and set the PHP `session.cookie_secure` option.
7. Open `/setup.php` to create the first administrator.
8. Confirm database status on the Settings page.

For Apache hosting, `.htaccess` disables directory indexes and adds basic security headers.

## Administrator Setup
The first account can only be created through `setup.php` when no users exist. Additional users must be created or managed by an authenticated administrator.

## Roles and Permissions
- **ADMIN:** full application access, practice/exam management, rule verification, user management, settings, all note history, and audit access.
- **AGENT:** note generation, permitted practice access, personal note history, and personal preferences.

## Client Practice and Document Workflow
1. Create a client practice.
2. Add exams.
3. Paste the full guideline document.
4. Saving a guideline runs the conservative browser analyzer automatically; older practices have an **Analyze** button.
5. Review the exact source evidence and rule classification in Rule Review.
6. Verify or reject every rule.
7. Only verified active rules should be used by generators.

The analyzer never converts unknown text into allowed rules. External AI providers can be added server-side as future providers, but secrets must remain out of frontend code.

## RA and PR Notes
Generated output is uppercase and saved to `generated_notes`. The RA generator validates required fields and preserves accommodation text. The PR generator preserves negative and incomplete statuses rather than converting them to confirmations.

## Security
- Use unique passwords and password hashing
- CSRF validation for all state-changing requests
- PDO prepared statements
- Output escaping and server-side validation
- Secure HttpOnly and SameSite session cookies
- HTTPS-only session cookies when HTTPS is active
- Session ID regeneration after login
- Administrative authorization checks
- No database passwords or API secrets in browser files
- Production error display disabled by default
- Soft deletion for historical records

## Backup
Back up the MySQL database and private guideline-storage directories regularly. Test restoration periodically. Never export database credentials or private logs to public directories.

## Maintenance
Review application logs in `logs/application.log`, monitor failed logins and analysis failures, apply PHP/MySQL security updates, rotate credentials periodically, and preserve immutable guideline versions.

## Troubleshooting
- **Database unavailable:** verify `DB_*` values and PDO MySQL extension.
- **Login unavailable:** import `database.sql` and open `/setup.php` if no users exist.
- **Session expires:** verify server clock and cookie settings.
- **Rule not loaded:** verify it in Rule Review and confirm `VERIFIED` plus active status.
- **Clipboard blocked:** use the manual copy fallback; HTTPS is recommended.
- **PHP errors:** check `logs/application.log` and hosting error logs, not browser output.
