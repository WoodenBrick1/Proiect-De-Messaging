# PostgreSQL setup (Linux / XAMPP)

## Create the PostgreSQL database

Install/start PostgreSQL if needed:

```sh
sudo apt update
sudo apt install postgresql
```

Create a dedicated database role and database. Replace the example password
with a strong one:

```sh
sudo -u postgres psql
```

At the `psql` prompt:

```sql
CREATE ROLE messaging_app LOGIN PASSWORD 'replace-with-a-strong-password';
CREATE DATABASE messaging OWNER messaging_app;
\q
```

From the project directory, create the four application tables:

```sh
psql -h 127.0.0.1 -U messaging_app -d messaging -f database/schema.sql
```

## Enable PostgreSQL support in XAMPP PHP

XAMPP has its own PHP installation, so enabling `php-pgsql` for system PHP
does not necessarily enable it for XAMPP. Check which PHP XAMPP uses and
whether its PostgreSQL extension is available:

```sh
/opt/lampp/bin/php -v
/opt/lampp/bin/php -m | grep -i pgsql
find /opt/lampp -name 'pdo_pgsql.so' -o -name 'pgsql.so'
```

If the matching extension files exist but are not loaded, add the appropriate
extension line(s) to `/opt/lampp/etc/php.ini`, for example:

```ini
extension=pdo_pgsql
extension=pgsql
```

Restart XAMPP and check `/opt/lampp/bin/php -m` again. If those extension
files are missing, use a PostgreSQL extension built for the exact PHP version
and architecture bundled with XAMPP; the system `php-pgsql` package may not
be compatible with XAMPP's PHP.

## Configure the app

The app connects to PostgreSQL over TCP (`127.0.0.1`) using the `DB_*`
environment variables, so the Linux username does **not** have to match a
PostgreSQL role. Configure these variables for Apache (for example, with
`SetEnv` in the active XAMPP Apache virtual-host configuration), then restart
XAMPP:

```apache
SetEnv DB_HOST 127.0.0.1
SetEnv DB_PORT 5432
SetEnv DB_NAME messaging
SetEnv DB_USER messaging_app
SetEnv DB_PASSWORD replace-with-a-strong-password
```

Keep the password out of source control and use a protected Apache
configuration file. Put the project under XAMPP's document root (commonly
`/opt/lampp/htdocs`) and open its `index.php` URL in the browser.

### About matching Linux and PostgreSQL users

The earlier `role "woodenbrick" does not exist` error came from running
`psql` without specifying a database role. On Linux, local PostgreSQL
connections often use **peer authentication**, which expects the PostgreSQL
role to match the current Linux username. If you want plain local `psql` to
work as Linux user `woodenbrick`, create that database role:

```sh
sudo -u postgres createuser --login woodenbrick
psql -U woodenbrick -d postgres
```

This is optional and is not required by the app. For the app and schema
commands, keep using the dedicated password-based role instead:

```sh
psql -h 127.0.0.1 -U messaging_app -d messaging -f database/schema.sql
```

The chat page and API use PostgreSQL; the existing JSON file is not imported
automatically. Account and private-room passwords are stored as hashes.

The login page supports account registration and login. Signed-in users can
view their username and database account ID on the Profile page; the header
provides a CSRF-protected Log out action. The API supports:

- `GET /api.php` for rooms (private-room messages are omitted).
- `POST /api.php` with `{"action":"create_room","name":"Room","private":false}`.
- `POST /api.php` with `{"action":"read_room","room_id":1,"password":"..."}` to open a room.
- `POST /api.php` with `{"action":"add_message","room_id":1,"message":"Hello"}` while logged in. Use `room_password` too for private rooms.

Send POST requests as JSON. The `add_message` action uses the logged-in
session's user id rather than trusting a user id sent by the browser.
