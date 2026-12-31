# PHP Inventory Manager

Full stack PHP inventory app with server-rendered frontend and SQLite persistence. Add, search, adjust, and delete products; track total stock value.

## Run

Requires PHP 8.1+ with PDO SQLite enabled.

```bash
php -S localhost:8000
```

Open http://localhost:8000. The database file is created automatically. The working directory must be writable.

Includes prepared SQL queries, HTML escaping, validation, and CSRF protection. This is a single-user demo; add authentication before public deployment.
