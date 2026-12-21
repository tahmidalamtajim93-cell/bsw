# Barakah Sports & Welfare (BSW)

Website and admin panel for BSW, Bir Ujjali, Kapasia, Gazipur.

PHP 8.2 · PostgreSQL · Bootstrap 5 (bundled) · mPDF · Docker

| Folder | Contents |
|---|---|
| `public/` | Web root: front controller and assets |
| `src/` | Application code (not web-accessible) |
| `database/` | `schema.sql`, `app_role.sql` |
| `bin/` | Backup restore script |
| `tests/` | End-to-end tests (local database only) |

Guides: [INSTALLATION](INSTALLATION.md) · [DEPLOYMENT](DEPLOYMENT.md) · [ADMIN GUIDE](docs/ADMIN_GUIDE.md) · [BACKUP](docs/BACKUP.md) · [TEST REPORT](docs/TEST_REPORT.md) · [EID CHECKLIST](docs/EID_LAUNCH_CHECKLIST.md)

## Why PostgreSQL instead of MySQL
The free host (Render) has no free permanent MySQL. Supabase provides a free PostgreSQL database that keeps data
across redeploys. The app uses PDO with prepared statements. Uploaded files are stored in the database
because the free web server's disk is erased on every restart.
