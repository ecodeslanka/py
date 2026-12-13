# Updating the system with a ZIP file

Only the **Super Admin** can see **System → Updates**.

## 1. Build an update package (developer)

On a computer with the code (git checkout):

```bash
# only the files changed since the last release (also picks up uncommitted and new files)
php tools/make_update.php --version=2.0.1 --since=v2.0.0 --notes="Fix unloading print"

# or the whole application
php tools/make_update.php --version=2.0.1 --notes="Full package"
```

The ZIP is written to `storage/exports/yelo-mms-update-2.0.1.zip`. Its layout is:

```
update.json        {"version": "2.0.1", "min_version": "2.0.0", "notes": "...", "delete": ["old/file.php"]}
files/...          files to copy over the installation, same folders as the app
files/database/migrations/2027_01_10_000001_add_column.sql   (optional database changes)
```

Rules:
- `version` is required, for example `2.0.1`.
- `min_version` is optional. If set, the package refuses to install on an older version.
- Database changes go in `database/migrations/` as new `.sql` (or `.php`) files with a date prefix. Each one runs once.
- `config/`, `storage/`, `install/installed.lock`, `.env` and `.git/` are never touched.
- Only normal web file types are accepted (php, sql, css, js, images, fonts, json, md, txt, html, csv, xlsx and `.htaccess`).

## 2. Install it (Super Admin)

Upload the **update** package (`yelo-mms-update-x.x.x.zip`), not the full install zip
(`yelo-mms-vx.x.x.zip`). Versions up to 2.0.3 reject the full install zip with
"update.json is missing from the package root". From 2.0.4 the updater also accepts a package that
was unzipped and zipped again inside one folder, and a full system zip (settings and data are kept).

1. Go to **System → Updates**, choose the ZIP (50 MB at most) and click **Upload & check**.
2. Review the screen. It shows:
   - the current and new version, and the release notes;
   - each file marked **new**, **changed** or **same**;
   - files to delete and database changes to run;
   - any errors. A package with errors cannot be applied.
3. Leave **Back up the database first** ticked. Enter your password and click **Install update**.

During the update:
- The site shows a maintenance page to everyone except the Super Admin.
- The changed files are saved into `storage/backups/files_before_<version>_<time>.zip`.
- The database is dumped to `storage/backups/db_before_<version>_<time>.sql` (if ticked).
- Each file is copied safely: written to a temporary file, then renamed. If any copy fails, the files already changed are restored automatically.
- New migrations run, `VERSION` is updated and the result is written to the update history and the audit log.

## 3. Roll back

In **System → Updates → Update history**, click **Roll back** on an update and confirm with your password.

- The files are restored from the backup taken before that update.
- Files that the update added are removed (except new migration files, which stay because their database changes are kept).
- Database changes are **not** undone automatically. If a migration changed data, restore the matching `db_before_…sql` backup in phpMyAdmin.

## Backups

**System → Updates → Backups** lists file and database backups. You can download or delete them there, or click **Back up database now** at any time. Download important backups and keep them off the server.

## Manual update (if the web updater cannot be used)

1. Make a database backup in phpMyAdmin (Export).
2. Upload the files with FTP, replacing the old ones. Do **not** overwrite `config/` or `storage/`.
3. Sign in as Super Admin and click **System → Updates → Run pending migrations**.
