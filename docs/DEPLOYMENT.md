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

## Production checklist
- [ ] `APP_ENV=production`, `APP_DEBUG=false`, unique `APP_KEY`
- [ ] Database user is not root; `.env` is not in Git (`git ls-files | grep .env` shows only `.env.example`)
- [ ] HTTPS enabled; `SESSION_SECURE_COOKIE=true`
- [ ] Demo passwords changed or demo seed not run
- [ ] `NOMINATIM_USER_AGENT` contains a real contact e-mail
- [ ] Cron for `schedule:run` installed
- [ ] `SANCTUM_EXPIRATION` set (minutes) if tokens should expire
