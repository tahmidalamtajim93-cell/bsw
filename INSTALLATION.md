# Installation (local computer)

Needs PHP 8.2+ (pdo_pgsql, gd, mbstring), Composer and PostgreSQL 14+.

```bash
composer install
createdb bsw
psql -d bsw -v ON_ERROR_STOP=1 -f database/schema.sql
export DATABASE_URL='postgres://USER:PASSWORD@localhost:5432/bsw?sslmode=disable'
export SETUP_KEY='any-long-random-string-16+'
php -S 127.0.0.1:8080 -t public public/index.php
```

Open `http://127.0.0.1:8080/admin/setup`, enter the setup key and create your administrator account.
The setup page stops working once one administrator exists.

Tests (use an empty, disposable database): `SETUP_KEY=... python3 tests/e2e.py` (needs `pip install requests`).
