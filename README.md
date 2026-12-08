# webframe

**English** | [简体中文](README.zh-CN.md)

A zero-dependency micro PHP framework for building small, session-driven web apps — text games, MUDs, internal tools, teaching projects, or anything that fits the "one entry point, many pages" model.

No Composer. No build step. Drop it on any PHP host and it runs.

## Features

- **Single entry point** — every request goes through `index.php`; modules never emit their own `<html>` shell.
- **Obfuscated command routing** — page commands travel in the URL as an encoded `cmd` parameter (`?cmd=...`), keeping query strings opaque and tamper-evident at a glance. This is obfuscation, not encryption — never put secrets in URLs.
- **Declarative routes** — one line per page in `routes.php`, with `auth` / `guest` flags. Adding a page never touches the core.
- **Session guard** — server-side sessions with idle timeout, session-bound `sid` (a session cannot be hijacked by pasting another user's link), and flash messages.
- **Account system included** — register / login / logout / change password, with `password_hash()` storage.
- **MySQL or SQLite** — switch with one config key. SQLite works out of the box with zero setup; MySQL gets PHP/DB time zone pinning so `DATETIME` values never drift.
- **Optional Redis cache** — a hand-rolled RESP2 client over `fsockopen`, no phpredis extension required. Fails soft: if Redis is down, your app keeps running on the database.
- **GD image utility** — compress any upload to a JPEG within a byte budget, with decode-bomb protection.
- **Before-hooks** — register callables that run after auth but before rendering (maintenance mode, rate limits, audit logs...).

## Requirements

- PHP >= 8.1 with `pdo_sqlite` (default) or `pdo_mysql`
- Optional: MySQL 5.7+/8.x, Redis, GD extension

## Quick start

```bash
git clone https://github.com/8ttg7ywghs-lgtm/webframe.git
cd webframe
php install.php          # creates tables (SQLite by default)
php -S 127.0.0.1:8000    # or point Apache/Nginx at this directory
```

Open `http://127.0.0.1:8000/`, register an account, log in. The Notes demo shows a complete CRUD cycle.

### Switch to MySQL

Edit `config.php`:

```php
'db' => [
    'driver'   => 'mysql',
    'host'     => '127.0.0.1',
    'dbname'   => 'webframe',
    'username' => 'root',
    'password' => 'your-password',
    'charset'  => 'utf8mb4',
],
```

Create the database, then run `php install.php` again.

> Before going public: change `encode_key` in `config.php`, and delete or protect `install.php`.

## Add a page in two steps

1. Create `modules/hello.php`:

```php
<?php
page_title('Hello');
?>
<h1>Hello, <?= e($user['username']) ?></h1>
<p><a href="<?= url('home') ?>">Home</a></p>
```

2. Register it in `routes.php`:

```php
'hello' => ['module' => 'hello.php'],            // login required (default)
'terms' => ['module' => 'terms.php', 'auth' => false],  // public page
```

Done. Inside any module you have:

| Variable / helper | Meaning |
|---|---|
| `$dblj` | PDO connection (prepared statements only, please) |
| `$user` | Current session row: `uid`, `username`, `last_active` |
| `$sid` | Current session id |
| `$params` | Decoded command parameters |
| `url($cmd, $params)` | Build an encoded link, auto-attaches `sid` |
| `redirect($url)` | Redirect and exit |
| `flash($msg)` / `flash()` | Set / consume a one-shot message |
| `e($str)` | HTML-escape shorthand |
| `page_title($t)` | Set the `<title>` for this page |

## Architecture

```
index.php            single entry: decode cmd -> session guard -> route -> render shell
bootstrap.php        loads config, DB, helpers, route table
routes.php           declarative cmd => module map (auth / guest flags)
config.php           app, db (sqlite|mysql), redis, session, encode key
lib/
  encode.php         URL command obfuscation (keyed)
  db.php             PDO factory, MySQL time-zone pinning / SQLite WAL
  auth.php           users + server-side sessions
  helpers.php        url / redirect / flash / e / page_title
  redis_client.php   optional RESP2 client, fails soft
  imgutil.php        GD JPEG compression within a byte budget
modules/             your pages: login, register, home, profile, notes, about...
schema/              schema.sqlite.sql / schema.mysql.sql
install.php          idempotent table installer (CLI or web)
css/base.css         minimal mobile-friendly styles
footer.php           shared footer (clock)
```

Request lifecycle:

1. `index.php` decodes `cmd` from the query string.
2. The session-bound `sid` wins over any URL `sid` (anti-hijack); idle sessions expire.
3. `routes.php` decides the module and whether login is required.
4. Before-hooks run; a hook may take over the request.
5. The module renders into a buffer; one shared HTML shell wraps it, so `page_title()` still lands in `<title>`.

## Security notes

- Passwords are stored with `password_hash()` / verified with `password_verify()`.
- All SQL in the framework uses prepared statements. Keep it that way in your modules.
- `cmd` encoding is **obfuscation**, not cryptography. Authorization is enforced server-side by the session guard — never trust URL parameters for identity.
- Escape all output with `e()`. The shipped modules do.
- Change `encode_key` and remove `install.php` before production.

## License

[MIT](LICENSE)
