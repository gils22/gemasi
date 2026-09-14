# Deployment GEMASI

## Persyaratan Server

- PHP 8.2 atau lebih baru dan Composer
- Node.js/npm untuk build frontend
- MySQL
- PHP-FPM dengan extension Laravel dan driver database
- Nginx atau Apache
- HTTPS/SSL
- Cron dan proses background untuk queue worker

## Deployment Pertama

Jalankan dari folder project:

```bash
composer install --no-dev --optimize-autoloader
cp .env.example .env
php artisan key:generate
php artisan migrate --force
php artisan storage:link
npm ci
npm run build
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Document root web server harus menunjuk ke folder `public`, bukan root project.

## `.env` Production

```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://domain-production.example

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=gemasi
DB_USERNAME=gemasi_user
DB_PASSWORD=strong-password

SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=database

MAIL_MAILER=resend
RESEND_API_KEY=replace-with-resend-key
MAIL_FROM_ADDRESS=noreply@verified-email-domain.example
MAIL_FROM_NAME="GEMASI"
```

`MAIL_FROM_ADDRESS` harus berasal dari domain yang sudah diverifikasi di Resend. `APP_URL` harus memakai domain production karena dipakai pada link email.

## Queue Worker

Email nominasi menggunakan database queue. Worker harus berjalan terus:

```bash
php artisan queue:work database --queue=emails,default --sleep=3 --tries=3
```

Pada VPS, gunakan Supervisor atau systemd. Contoh Supervisor:

```ini
[program:gemasi-worker]
command=php /var/www/gemasi/artisan queue:work database --queue=emails,default --sleep=3 --tries=3
directory=/var/www/gemasi
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
user=www-data
redirect_stderr=true
stdout_logfile=/var/www/gemasi/storage/logs/worker.log
stopwaitsecs=3600
```

Sesuaikan path dan user server. Setelah konfigurasi:

```bash
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl restart gemasi-worker
```

## Scheduler Cron

Tambahkan satu cron job:

```cron
* * * * * cd /var/www/gemasi && php artisan schedule:run >> /dev/null 2>&1
```

Jika memakai hosting bersama, gunakan menu **Cron Jobs** pada panel hosting.

## Setelah Update Kode

```bash
git pull origin main
composer install --no-dev --optimize-autoloader
npm ci
npm run build
php artisan migrate --force
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
sudo supervisorctl restart gemasi-worker
```

Jangan menjalankan `migrate:fresh` pada production.

## Checklist Verifikasi

- Website dapat dibuka melalui HTTPS.
- Login Google kembali ke domain production.
- `APP_URL` tidak mengarah ke localhost.
- Upload file dan preview dapat digunakan.
- Queue worker berstatus running.
- Cron scheduler aktif.
- Email test Resend masuk ke inbox atau spam.
- Email nominasi memakai link dashboard production.
- Backup database dan storage sudah dijadwalkan.
