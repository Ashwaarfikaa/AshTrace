# Deployment

CargoTrace needs: PHP 8.3+, MySQL 8, a web server pointing at `public/`, Node (build step only) and one cron entry.

## A. VPS (Ubuntu 24.04, Nginx + PHP-FPM + MySQL)

```bash
sudo apt install nginx mysql-server php8.3-fpm php8.3-{mysql,mbstring,xml,curl,zip,intl,bcmath} composer unzip git
sudo mysql -e "CREATE DATABASE cargotrace CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
               CREATE USER 'cargotrace'@'localhost' IDENTIFIED BY 'STRONG_PASSWORD';
               GRANT ALL ON cargotrace.* TO 'cargotrace'@'localhost';"

cd /var/www && sudo git clone <repo-url> cargotrace && cd cargotrace
composer install --no-dev --optimize-autoloader
cp .env.example .env && php artisan key:generate
# edit .env: APP_ENV=production APP_DEBUG=false APP_URL=https://your-domain DB_* TRUSTED_PROXIES=* (if behind a proxy)
npm ci && npm run build                      # build assets (can be done on your laptop and uploaded)
php artisan migrate --force
php artisan db:seed --force                  # demo data + demo accounts (skip for real data)
php artisan config:cache && php artisan route:cache && php artisan view:cache
sudo chown -R www-data:www-data storage bootstrap/cache
```

Nginx site (`/etc/nginx/sites-available/cargotrace`):
```nginx
server {
    listen 80;
    server_name your-domain;
    root /var/www/cargotrace/public;
    index index.php;
    location / { try_files $uri $uri/ /index.php?$query_string; }
    location ~ \.php$ { include snippets/fastcgi-php.conf; fastcgi_pass unix:/run/php/php8.3-fpm.sock; }
    location ~ /\.(?!well-known) { deny all; }
}
```
Enable HTTPS with `sudo certbot --nginx -d your-domain`.

**Scheduler** (hourly ETA recalculation):
```cron
* * * * * cd /var/www/cargotrace && php artisan schedule:run >> /dev/null 2>&1
```

**Update procedure**: `git pull && composer install --no-dev -o && npm ci && npm run build && php artisan migrate --force && php artisan config:cache route:cache view:cache`.

## B. Docker
`Dockerfile` (multi-stage: Node builds assets, PHP-Apache serves) and `docker-compose.yml` (app + MySQL):
```bash
cp .env.example .env
docker compose run --rm app php artisan key:generate --show     # paste into APP_KEY
docker compose up -d --build
docker compose exec app php artisan db:seed --force
```
App: http://localhost:8080. The container entrypoint runs migrations and starts the scheduler loop.

## C. Platform-as-a-service notes
Set the same environment variables, build command `composer install --no-dev && npm ci && npm run build`, release command
`php artisan migrate --force`, web root `public/`, and a scheduled job `php artisan schedule:run` every minute. Set `TRUSTED_PROXIES=*`.

## D. Vercel (Serverless Deployment)

The project includes ready-to-deploy configuration for Vercel:
* `vercel.json` with `vercel-php@0.7.4` serverless runtime
* `api/index.php` serverless bridge that prepares writable paths in `/tmp`
* `.vercelignore` to keep builds fast and clean
* Zero-setup pre-seeded SQLite fallback (`database/seed_demo.sqlite`) that copies to `/tmp/database.sqlite` automatically on Vercel if no external MySQL host is provided!

### How to deploy to Vercel:
1. Push your repository to GitHub.
2. Go to [Vercel](https://vercel.com) and click **"Add New Project"** -> **"Import"** your GitHub repository.
3. In **Environment Variables**, add:
   * `APP_KEY`: Your generated 32-character key (run `php artisan key:generate --show` locally). If omitted, the demo deployment falls back to a built-in demo key so the site still boots — always set your own key for production.
   * `APP_NAME`: `CargoTrace`
   * `APP_URL`: Your Vercel domain (e.g. `https://your-project.vercel.app`)
   * *(Optional for remote MySQL)*: `DB_CONNECTION=mysql`, `DB_HOST=...`, `DB_PORT=3306`, `DB_DATABASE=...`, `DB_USERNAME=...`, `DB_PASSWORD=...`
4. Click **Deploy**. Vercel will install dependencies, compile frontend assets with Vite, and launch your live application.
5. Turn off **Project Settings → Deployment Protection → Vercel Authentication** for Production, otherwise visitors are redirected to the Vercel login page instead of the app.

> Assets are served from `public/build` through `outputDirectory`, and every other request is rewritten to `api/index.php` (the PHP serverless function). Do not add a `routes` block alongside `rewrites` — Vercel rejects that combination. `public/index.php` is excluded from the upload (`.vercelignore`) because Vercel would otherwise serve it as the static directory index for `/` and download the raw PHP file; `api/index.php` bootstraps Laravel itself.

## Production checklist
- [ ] `APP_ENV=production`, `APP_DEBUG=false`, unique `APP_KEY`
- [ ] Database user is not root; `.env` is not in Git (`git ls-files | grep .env` shows only `.env.example`)
- [ ] HTTPS enabled; `SESSION_SECURE_COOKIE=true`
- [ ] Demo passwords changed or demo seed not run
- [ ] `NOMINATIM_USER_AGENT` contains a real contact e-mail
- [ ] Cron for `schedule:run` installed
- [ ] `SANCTUM_EXPIRATION` set (minutes) if tokens should expire
