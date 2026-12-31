# Lions Club Charity Musical Event – Online Ticket & Table Booking

A reusable Laravel platform for fundraising events organised by **Lions Club of Gothatuwa New Century Leo**.
Customers verify their email (OTP), choose individual tickets or a whole table on an interactive seating plan and submit a booking request. Administrators review every request, record payments, approve/reject, and the system issues QR-coded PDF tickets that can be scanned at the door.

Everything (event details, prices, capacities, OTP rules, payment methods, SMTP, seating plan) is configurable from the admin panel – no code changes are needed for a new event.

## Stack
Laravel 13 · PHP 8.4 (Apache) · MySQL 8 · Bootstrap 5 · vanilla JS · SweetAlert2 · Chart.js · PHPMailer · dompdf · endroid/qr-code · Docker Compose.

> Laravel 13 requires PHP ≥ 8.4, so the image uses `php:8.4-apache`.

## Quick start (Docker)

```bash
cp .env.example .env            # first time only
docker compose up -d --build    # app, queue, mysql, phpmyadmin, mailpit
docker compose exec app php artisan db:seed
```

The entrypoint waits for MySQL, generates `APP_KEY` if missing, installs Composer dependencies if `vendor/` is missing, runs migrations and links storage.

| Service | URL |
|---|---|
| Booking site | http://localhost:8080 |
| Admin panel | http://localhost:8080/admin |
| phpMyAdmin | http://localhost:8081 |
| Mailpit (dev inbox) | http://localhost:8025 |

Default admin (from `ADMIN_SEED_*` in `.env`): **admin@example.com / ChangeMe!2024** – change it immediately (top-right menu → *Change password*) and set your own values before seeding in production.

Ports are configurable via `APP_PORT`, `PMA_PORT`, `DB_PORT_FORWARD`, `MAILPIT_PORT`.
If files are owned by the wrong user on Linux/WSL, set `HOST_UID` / `HOST_GID` in `.env` and rebuild.

## Common commands

```bash
docker compose down                                   # stop
docker compose logs -f                                # logs
docker compose exec app php artisan migrate           # migrations
docker compose exec app php artisan db:seed           # admin + sample event
docker compose exec app php artisan key:generate      # app key
docker compose exec app bash                          # shell
docker compose exec app composer install             # dependencies
docker compose exec app php artisan queue:work        # (the `queue` service already does this)
docker compose exec app php artisan migrate:fresh --seed   # DEV ONLY – wipes data
```

Run tests (the overrides keep them off the MySQL database):

```bash
docker compose exec -u www-data -e APP_ENV=testing -e DB_CONNECTION=sqlite -e DB_DATABASE=:memory: app php artisan test
```

## Email / SMTP
Development mail is caught by Mailpit (`MAIL_HOST=mailpit`, port 1025). For real delivery set `MAIL_*` in `.env` or use **Admin → Email settings** (writes to `.env`; the password is write-only and never stored in the database). Use *Send test email* to verify. OTP emails are sent synchronously; all other emails go through the queue worker (3 retries) and are tracked in the email log.

## Admin guide
1. **Event settings** – name, poster, date/time, venue, contacts, booking window, currency, max tickets, terms, OTP expiry/attempts/cooldown, payment-before-approval, cancellation release policy, attendee details, payment methods, global booking switch.
2. **Ticket categories** – create any categories, price and quantity.
3. **Tables** – upload a seating plan image, add tables, drag them into place, set capacity/price/shape, enable/disable, *Save layout*. Positions are stored as percentages.
4. **Bookings** – filter, view, approve / reject / cancel, internal notes, status history, CSV export.
5. **Payments** – record payments with receipts; payment status (unpaid/partial/paid) is independent of approval unless "require payment before approval" is on.
6. **Check-in** – enter or scan the ticket number (the QR code links to `/admin/checkin?code=…`); duplicate check-ins are blocked.
7. **Activity log** – audit trail of administrative actions.

## Business rules implemented
- Table reservation is held at submission (`bookings.active_table_id` is UNIQUE, so double booking is impossible even under races); rejection/cancel releases it.
- Ticket inventory is recalculated under row locks; it can never go negative. Prices are always computed server-side.
- Approval, rejection, cancellation and check-in run in transactions with locks; double approval is refused.
- When approving an **individual** booking, the admin can seat its tickets at one or more tables. A table with some (not all) seats taken shows as half-coloured "Partially booked" on the plan, can't be booked as a whole table, and shows full/red once every seat is assigned. Seats are released if the booking is cancelled.
- OTPs are hashed, single-use, expire (default 5 min), have an attempt limit, a 60 s resend cooldown, an hourly cap and route throttling; they are never logged or returned.

## Production deployment

```bash
docker compose -f docker-compose.yml -f docker-compose.prod.yml up -d --build
docker compose -f docker-compose.yml -f docker-compose.prod.yml exec app php artisan db:seed --force
```

The prod override bakes the source into the image, sets `APP_ENV=production` / `APP_DEBUG=false`, stops publishing MySQL and disables phpMyAdmin and Mailpit. Checklist:

- Strong `DB_PASSWORD`, `DB_ROOT_PASSWORD`, `ADMIN_SEED_PASSWORD`; `APP_URL=https://…`; `SESSION_SECURE_COOKIE=true`.
- Terminate TLS in a reverse proxy (Nginx/Caddy/Traefik) in front of port 8080.
- Keep the `queue` service running; configure real SMTP.
- Back up the `db_data` volume and `storage/app` (uploads, receipts).
- Run `docker compose exec app php artisan config:cache` after configuration changes.

## Troubleshooting
- **Port already in use** – change `APP_PORT`, `PMA_PORT`, `DB_PORT_FORWARD` in `.env`.
- **Permission denied on `storage` / `.env`** – set `HOST_UID`/`HOST_GID` to your user and `docker compose up -d --build`; `.env` must be writable by the container user for SMTP editing.
- **"No application encryption key"** – `docker compose exec app php artisan key:generate`.
- **App can't reach MySQL** – use host `db` (service name), not `localhost`; wait for the `db` health check.
- **Emails not arriving** – check Mailpit (dev) or *Email settings → Email log*; make sure the `queue` container is running.
- **Changed `.env` not applied** – `docker compose exec app php artisan config:clear` and restart `queue`.
