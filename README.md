# GEMASI

GEMASI adalah aplikasi pengelolaan Gelar Karya Mahasiswa Sistem Informasi. Aplikasi ini menangani pendaftaran karya, edisi lomba, timeline, kategori, guideline, penjurian, nominasi, pemenang, pameran, gallery, dan konten landing page.

## Dokumentasi

- [Arsitektur sistem](docs/ARCHITECTURE.md)
- [Instalasi dan deployment](docs/DEPLOYMENT.md)
- [Panduan operasional](docs/OPERATIONS.md)

## Teknologi

- Laravel 12 dan PHP 8.2+
- Vue 3, Inertia.js, TypeScript, dan Vite
- MySQL
- Resend untuk pengiriman email
- Database queue untuk proses email tertunda
- Google OAuth untuk login

## Fitur Utama

- Landing page yang dapat dikelola admin
- Edisi lomba dengan status draft, aktif, dan arsip
- Clone data edisi untuk kategori, guideline, dan pengaturan terkait
- Timeline lomba dengan penguncian penjurian setelah tahap berakhir
- Pendaftaran karya dan lampiran peserta
- Penjurian tahap 1, nominasi, dan penjurian tahap 2
- Pengelolaan juri berdasarkan edisi dan kategori
- Penetapan juara dan karya favorit
- Pameran karya dan gallery landing page
- Export data pada menu yang tersedia
- Notifikasi pengumuman nominasi melalui Resend

## Instalasi Lokal

```bash
composer install
copy .env.example .env
php artisan key:generate
php artisan migrate
npm install
npm run build
```

Untuk pengembangan harian:

```bash
composer run dev
```

Perintah tersebut menjalankan Laravel server, queue listener, dan Vite secara bersamaan.

## Database Awal

Seeder utama menjalankan `RoleSeeder`, `EditionSeeder`, `AdminJuriSeeder`, `PesertaJuriSeeder`, dan `LandingSettingSeeder`.

```bash
php artisan migrate --seed
```

Jangan menjalankan `migrate:fresh --seed` pada production karena akan menghapus seluruh data.

## Konfigurasi Penting

```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://domain-production.example
QUEUE_CONNECTION=database
MAIL_MAILER=resend
RESEND_API_KEY=...
MAIL_FROM_ADDRESS=noreply@domain-email-terverifikasi.example
MAIL_FROM_NAME="GEMASI"
```

Jangan commit file `.env`, API key, password database, atau credential OAuth.

## Role

- **Superadmin**: memilih role dan edisi serta mengelola konfigurasi tingkat tinggi.
- **Admin**: mengelola edisi, kategori, guideline, peserta, juri, penjurian, pemenang, pameran, dan landing page.
- **Juri**: menilai karya sesuai kategori dan tahap yang ditugaskan.
- **Peserta**: mendaftarkan karya, melengkapi data, mengunggah kebutuhan pameran, dan melihat progres.

Daftar email superadmin dikonfigurasi melalui `SUPERADMIN_EMAILS` atau `config/superadmin.php`. Akun admin program studi dikonfigurasi melalui `config/admin.php`.

## Pengujian dan Build

```bash
php artisan test
npm run build
```

## Serah Terima

Sebelum aplikasi diserahkan ke prodi, siapkan domain dan SSL, database beserta backup, Google OAuth production, domain pengirim Resend, queue worker, scheduler, akun admin prodi, dan prosedur pergantian credential.
