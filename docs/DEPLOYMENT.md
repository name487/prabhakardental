# Deployment

## What you need

- A Linux server (2 GB RAM, 20 GB disk is enough to start) with Docker and the Compose plugin. Choose an Indian region if you want the data kept in India.
- A domain or subdomain whose DNS A record points to the server.
- Ports 80 and 443 open. Keep every other port except SSH closed. The database is not published outside Docker.

## Install

1. Copy the code to the server and go into its folder.

2. Create the settings file.

   ```bash
   cp .env.production.example .env && chmod 600 .env
   ```

3. Generate the application key, and paste the output after `APP_KEY=` in `.env`.

   ```bash
   echo "base64:$(openssl rand -base64 32)"
   ```

4. Generate the database password, and paste it after `DB_PASSWORD=`.

   ```bash
   openssl rand -hex 24
   ```

5. Set `DOMAIN` and `CLINIC_NAME` in `.env`.

6. **Save a copy of `APP_KEY` away from the server**, for example in a password manager. Without it, the encrypted patient fields and every backup are permanently unreadable. Never change it after go-live.

7. Start. The first run builds the image, creates the tables, loads the starter lists and obtains the HTTPS certificate.

   ```bash
   docker compose up -d --build --wait
   ```

## Create the administrator

There is no default account or password. The command asks for an email, a name and a password (at least 10 characters, with letters and numbers).

```bash
docker compose exec app php artisan clinic:create-admin
```

Sign in at `https://your-domain`. If the administrator's password is ever lost:

```bash
docker compose exec app php artisan clinic:create-admin --reset
```

Other users' passwords are reset by the administrator under **Users**.

## Before the first patient

1. **Users**: add the doctor (with qualifications and registration number, which print on prescriptions) and the receptionist. Bookings and check-in need a doctor account. If the doctor also runs the clinic, tick administrator access on the doctor's account.
2. **Clinic settings**: address, phone, logo, hours, working days, consultation charges, privacy contact.
3. **Libraries > Treatments & prices**: every price starts at ₹0.
4. **Libraries > Medicines**: the doctor must check every medicine and its usual dose. They are starting points, not medical advice.
5. **Backups**: press **Back up now**, then arrange an off-server copy ([Backup and restore](BACKUP_AND_RESTORE.md)).

## Upgrade

Take a backup first; database changes are applied when the new version starts.

```bash
docker compose exec app php artisan clinic:backup
```

```bash
git pull && docker compose up -d --build --wait
```

## Looking after it

```bash
docker compose ps
```

```bash
docker compose logs --tail=100 app scheduler
```

`https://your-domain/up` answers 200 while the application is running; point an uptime monitor at it. Keep the host patched, and rebuild monthly with `docker compose build --pull` for PHP and web server fixes.

## Without Docker

Any host with PHP 8.3 and `gd`, `mbstring`, `dom`, `xmlreader`, `zip`, `sodium`, `fileinfo` and `pdo_mysql` or `pdo_pgsql`, plus MariaDB 10.11+, MySQL 8+ or PostgreSQL 14+.

1. Copy `.env.example` to `.env` and set `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL`, the `DB_*` values, `SESSION_SECURE_COOKIE=true` and `FORCE_HTTPS=true`. If a proxy or load balancer handles HTTPS, set `TRUSTED_PROXIES` to its address, or redirects will loop.

2. Install and build.

   ```bash
   composer install --no-dev --optimize-autoloader && npm ci && npm run build
   ```

3. Run `php artisan key:generate` **once**, save the key elsewhere, then prepare the database.

   ```bash
   php artisan migrate --force && php artisan db:seed --force && php artisan optimize
   ```

4. Point the web server at the `public` folder, never the project folder. `storage` and `bootstrap/cache` must be writable by the web server user.

5. Add the scheduler to that user's crontab. Backups and reminders do not run without it.

   ```bash
   * * * * * cd /path/to/app && php artisan schedule:run >> /dev/null 2>&1
   ```

6. Create the administrator with `php artisan clinic:create-admin`.

## WhatsApp (optional)

Without any setup, staff can press **Open in WhatsApp**, which opens a chat with the message typed in, and send it themselves.

For automatic reminders you need a WhatsApp Business Platform account from Meta, which charges per message:

1. In Meta's console, create message templates whose variables `{{1}}`, `{{2}}`… follow the order of the placeholders in **Libraries > Reminder messages**, and wait for approval.
2. Enter each approved template name against the matching reminder message.
3. Enter the phone number ID and access token in **Clinic settings** and turn on automatic reminders.

Reminders go only to patients who agreed to WhatsApp messages.
