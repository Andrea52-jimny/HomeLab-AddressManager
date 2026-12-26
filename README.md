# HomeLab · Address Manager

**English** · [Italiano](README.it.md)

One page for every service in your homelab: what it is, where it lives and whether it responds.

![Services view](docs/screenshots/view.png)

PHP 8.4, MariaDB and framework-free JavaScript. Nothing to install besides two containers.
The user interface is in Italian.

## Features

- **View**: internal and external services grouped by category, with search (`/` to focus, Enter opens the first result), filters, pinned services and one-click address copy.
- **Status**: the server contacts each address at most once a minute, while a page is open, and shows a dot next to each one: green if it responds, amber on a 5xx error, red if it does not respond.
- **Management**: drag addresses between categories and folders, on phones too. The form warns you when an address is already in use.
- **Hosts and ports**: which ports are taken on each machine.
- **Private items**: visible only after signing in. Filtering happens on the server, so visitors never receive even their names.
- **Import and export**: pick single addresses, folders, categories or everything. JSON keeps every field; HTML exchanges bookmarks with any browser.
- Light and dark themes.

![Hosts and ports](docs/screenshots/hosts.png)

## Installation

You need Docker with the Compose plugin.

```bash
git clone https://github.com/Andrea52-jimny/HomeLab-AddressManager.git
cd HomeLab-AddressManager
cp .env.example .env      # change both passwords
docker compose up -d --build
```

Open `http://SERVER:8052` and set the password **right away**: until you do, anyone who opens the page can set it.
Change the port with `WEB_PORT` in `.env`.

## Upgrading

```bash
docker exec homelab_db sh -c 'exec mariadb-dump -uroot -p"$MARIADB_ROOT_PASSWORD" "$MARIADB_DATABASE"' > backup.sql
git pull
docker compose up -d --build
```

The database schema upgrades itself on the first page load, only by adding columns and tables.

## How it works

- If an item has a **URL**, that is the link; otherwise it is `scheme://IP:port`.
- Addresses inside a **folder** inherit its category and position. Deleting a folder keeps its addresses. Folders do not nest.
- **Categories** are kept even when empty. Deleting one moves its addresses to "Senza categoria" (no category).
- **Status checks** run from the container, so a service only your PC can reach is reported as down. Anything that answers counts as up, including login pages and self-signed certificates.
- **Icons** are, in order: emoji, custom image, the service's `/favicon.ico`. When an external site has none, the browser asks Google's favicon service, which therefore receives that domain. Pick an emoji to avoid it.
- **Importing** adds what is missing and never changes or deletes anything. From browser bookmarks, first-level folders become categories and the ones inside them become folders.

## Security

- **The view is public by default**: anyone who can reach the page sees the names and addresses of non-private services. If you expose it to the Internet, turn on "Chiedi la password anche per la vista" under Sistema, or protect it upstream.
- The password is stored as a bcrypt hash. Writes require a session and a CSRF token, and queries use prepared statements.
- Sign-in stops after 10 wrong passwords in 5 minutes from the same address. Behind a proxy all visitors share one address.
- The app speaks plain HTTP: outside your LAN, put it behind an HTTPS proxy or a VPN.
- Exported files include private addresses.

**Forgot the password?** This removes it and the app asks for a new one, leaving your addresses untouched:

```bash
docker exec homelab_db sh -c 'exec mariadb -uroot -p"$MARIADB_ROOT_PASSWORD" "$MARIADB_DATABASE" -e "DELETE FROM settings WHERE name=\"admin_password\""'
```

## Layout

```
docker-compose.yml     web and database
db/init.sql            initial schema
src/*.php              pages
src/api/               services, categories, status, settings, backup
src/lib/               database and migrations, address rules, status checks, layout
src/assets/            css, js, font, images
tests/run.php          tests that need no database: php tests/run.php
```

## License

[MIT](LICENSE). The Archivo font is distributed under the [SIL Open Font License](src/assets/fonts/OFL.txt).
