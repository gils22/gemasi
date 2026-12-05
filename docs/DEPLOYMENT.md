# Panduan Deploy GEMASI

Panduan ini menjelaskan deployment GEMASI ke server production melalui Docker Compose atau instalasi langsung di VPS. Repo menyediakan `Dockerfile`, `Dockerfile.nginx`, dan `docker-compose.yml` untuk jalur Docker.

## Persiapan server

Untuk deployment Docker, siapkan server Linux dengan Docker Engine dan Docker Compose plugin, domain yang mengarah ke server, serta reverse proxy atau load balancer yang menyediakan HTTPS. Aplikasi pada konfigurasi Compose mendengarkan port `8091` di host.

Untuk deployment langsung, siapkan PHP 8.2 atau lebih baru, Composer, Node.js/npm, MySQL, PHP-FPM dengan extension Laravel dan driver database, Nginx atau Apache, HTTPS, cron, dan process manager untuk queue worker.

## Konfigurasi production

Salin `.env.example` menjadi `.env` dan sesuaikan nilainya untuk production. Contoh variabel penting untuk Docker Compose:

```env
APP_NAME=GEMASI
APP_ENV=production
APP_KEY=
APP_DEBUG=false
APP_URL=https://domain-anda.example
# Opsional: mengganti allowlist bawaan superadmin.
# SUPERADMIN_EMAILS=info.si@amikom.ac.id,gilangaryatama12@gmail.com

DB_CONNECTION=mysql
DB_HOST=mysql
DB_PORT=3306
DB_DATABASE=gemasi
DB_USERNAME=gemasi
DB_PASSWORD=ganti-dengan-password-kuat

SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=database
FILESYSTEM_DISK=local

MAIL_MAILER=resend
RESEND_API_KEY=ganti-dengan-api-key-resend
MAIL_FROM_ADDRESS=noreply@domain-email-terverifikasi.example
MAIL_FROM_NAME="GEMASI"

GOOGLE_CLIENT_ID=...
GOOGLE_CLIENT_SECRET=...
GOOGLE_REDIRECT_URI=https://domain-anda.example/auth/google/callback
```

Secara bawaan, `info.si@amikom.ac.id` dan `gilangaryatama12@gmail.com` adalah superadmin, sedangkan `fajri@amikom.ac.id` dan `arifrahman@amikom.ac.id` adalah admin. `SUPERADMIN_EMAILS` opsional; jika diisi, nilainya menggantikan daftar superadmin bawaan. Jika variabel ini diatur, masukkan semua email superadmin yang tetap memerlukan akses. Alamat tersebut tidak dibuat oleh migrasi atau seeder; akses diberikan berdasarkan kecocokan email saat login Google. Setelah mengubah `.env`, jalankan `php artisan optimize:clear` lalu `php artisan config:cache` (gunakan `docker compose exec app` untuk Docker) agar konfigurasi terbaru dipakai.

Untuk Docker Compose, `DB_HOST` harus `mysql`, yaitu nama service MySQL pada jaringan internal Compose. Pastikan nama database, user, dan password konsisten; nilai tersebut digunakan untuk inisialisasi MySQL saat volume database masih kosong. Pada instalasi langsung, gunakan host database yang sesuai, misalnya `127.0.0.1`.

Rahasiakan `.env`, `APP_KEY`, password database, credential Google OAuth, dan API key Resend. Redirect URI Google OAuth harus sama persis dengan callback production. `MAIL_FROM_ADDRESS` harus berasal dari domain yang sudah diverifikasi di Resend. Pastikan `APP_URL` menggunakan domain HTTPS production karena URL ini dipakai pada link email.

## Opsi A: Deployment dengan Docker Compose

Ambil kode dan masuk ke direktori project:

```bash
git clone <URL_REPOSITORY> gemasi
cd gemasi
cp .env.example .env
```

Isi konfigurasi `.env`, kemudian build dan jalankan container:

```bash
docker compose build
docker compose up -d
docker compose ps
```

Inisialisasi aplikasi:

```bash
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate --force
docker compose exec app php artisan storage:link
docker compose exec app php artisan optimize:clear
docker compose exec app php artisan config:cache
docker compose exec app php artisan route:cache
docker compose exec app php artisan view:cache
```

`key:generate` mengubah `.env` dan hanya boleh dijalankan saat instalasi pertama. Pada deployment berikutnya, pertahankan `APP_KEY`; menggantinya dapat membuat data terenkripsi dan sesi tidak dapat dibaca.

Nginx Compose memetakan port `8091:80`. Atur reverse proxy HTTPS agar meneruskan trafik ke port tersebut. Compose juga memetakan MySQL ke port host `3316`; hapus pemetaan ini atau batasi aksesnya dengan firewall bila koneksi database dari host tidak dibutuhkan. Periksa log dengan `docker compose logs -f app nginx mysql`.

Volume `gemasi_data` menyimpan database. Jangan menghapus volume itu saat memperbarui container. Backup database dan `storage/app` secara terjadwal, lalu uji pemulihan backup.

## Opsi B: Deployment langsung di VPS

Document root Nginx/Apache harus menunjuk ke folder `public`, bukan root project. Jalankan dari direktori project:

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

Isi `.env` sebelum migrasi. Untuk database lokal, biasanya gunakan `DB_HOST=127.0.0.1`. Pastikan user PHP-FPM dapat menulis ke `storage` dan `bootstrap/cache`.

## Queue worker

Email nominasi menggunakan database queue. Worker harus selalu berjalan. Pada VPS, kelola dengan Supervisor atau systemd. Contoh perintah worker:

```bash
php artisan queue:work database --queue=emails,default --sleep=3 --tries=3
```

Contoh konfigurasi Supervisor:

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

Sesuaikan path dan user server. Setelah konfigurasi Supervisor, jalankan:

```bash
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl restart gemasi-worker
```

Untuk container, kelola worker sebagai proses yang otomatis hidup kembali setelah restart atau gagal. Setelah deployment kode baru, restart worker agar memuat kode terbaru:

```bash
docker compose exec app php artisan queue:restart
```

## Scheduler

Laravel scheduler memeriksa email nominasi setiap menit. Untuk VPS, tambahkan cron berikut:

```cron
* * * * * cd /var/www/gemasi && php artisan schedule:run >> /dev/null 2>&1
```

Untuk Docker Compose, cron di host dapat memanggil scheduler di container:

```cron
* * * * * cd /path/ke/gemasi && docker compose exec -T app php artisan schedule:run >> /dev/null 2>&1
```

Sesuaikan direktori project. Pada hosting bersama, gunakan menu **Cron Jobs** di panel hosting.

## Deploy pembaruan

### Docker Compose

```bash
git pull origin main
docker compose build
docker compose up -d
docker compose exec app php artisan migrate --force
docker compose exec app php artisan optimize:clear
docker compose exec app php artisan config:cache
docker compose exec app php artisan route:cache
docker compose exec app php artisan view:cache
docker compose exec app php artisan queue:restart
```

### VPS tanpa Docker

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

Sesuaikan `main` dengan branch deployment. Backup database sebelum migrasi production yang berisiko dan siapkan rencana rollback. Jangan menjalankan `migrate:fresh` pada production karena perintah itu menghapus data.

## Verifikasi dan troubleshooting

- Website dapat dibuka melalui HTTPS dan halaman utama serta login dapat digunakan.
- Login Google kembali ke domain production.
- Upload dan akses file berfungsi.
- Queue worker aktif; periksa job gagal dengan `php artisan queue:failed`.
- Cron scheduler berjalan dan email Resend terkirim.
- Periksa `storage/logs/laravel.log` serta log container Docker.
- Backup database dan storage sudah dijadwalkan dan dapat dipulihkan.

Untuk prosedur operasional dan troubleshooting email lebih lanjut, lihat [Panduan Operasional](OPERATIONS.md).
