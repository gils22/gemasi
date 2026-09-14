# Arsitektur Sistem GEMASI

## Gambaran Umum

GEMASI menggunakan Laravel sebagai backend dan Vue 3 + Inertia.js sebagai frontend. Laravel menangani routing, autentikasi, otorisasi, validasi, database, upload file, queue, scheduler, dan email. Vue menangani halaman interaktif pada browser.

```text
Browser -> Web server/PHP-FPM -> Laravel -> MySQL
                                  |       -> Storage
                                  |       -> Database queue -> Resend
                                  -> Scheduler -> Queue email nominasi
```

## Struktur Backend

- `app/Http/Controllers`: endpoint untuk landing, admin, peserta, juri, submission, penjurian, dan edisi.
- `app/Models`: model Eloquent untuk edisi, karya, kategori, timeline, penilaian, user, dan konten landing.
- `app/Services`: logika bisnis bersama, termasuk email dan penguncian timeline penjurian.
- `app/Jobs`: pekerjaan asynchronous, terutama email pengumuman nominasi.
- `app/Mail`: definisi email Laravel.
- `app/Console/Commands`: perintah operasional.
- `database/migrations`: perubahan struktur database.
- `database/seeders`: data awal instalasi baru.
- `routes/web.php`: route HTTP berdasarkan role.
- `routes/console.php`: scheduler aplikasi.

## Struktur Frontend

- `resources/js/Pages`: halaman Inertia berdasarkan fitur dan role.
- `resources/js/components`: komponen UI bersama dan landing.
- `resources/js/Layouts`: layout landing, dashboard, dan administrasi.
- `resources/js/config/menu`: konfigurasi sidebar tiap role.

## Konsep Edisi

Sebagian besar data bisnis terhubung dengan `edisi_lomba_id`. Edisi aktif disimpan sebagai konteks session agar admin, juri, dan peserta melihat data sesuai edisi yang dipilih.

- `draft`: masih disiapkan dan belum ditampilkan sebagai edisi publik aktif.
- `aktif`: sedang digunakan untuk proses lomba.
- `arsip`: edisi selesai; data tetap dapat dilihat, tetapi penjurian tidak dapat diedit oleh juri.

## Penguncian Penjurian

`App\Services\PenjurianTimelineService` memeriksa status edisi dan `selesai_pada` pada timeline `penjurian_tahap_1` atau `penjurian_tahap_2`. Frontend mengubah tampilan menjadi read-only, sedangkan backend tetap menolak request perubahan setelah tahap selesai. Admin dapat melakukan koreksi.

## Alur Email Nominasi

1. Scheduler menjalankan `gemasi:queue-nomination-announcement-emails` setiap menit.
2. Service mencari timeline pengumuman nominasi yang aktif.
3. Job dimasukkan ke database queue pada queue `emails` dengan delay default lima menit.
4. Queue worker mengambil job dan mengirim email melalui Resend.
5. Timestamp queue dan sent mencegah pengiriman ganda.

## Storage

File upload membutuhkan storage persisten. Jalankan:

```bash
php artisan storage:link
```

Backup database saja tidak cukup jika file disimpan pada local disk; direktori storage juga harus dicadangkan.
