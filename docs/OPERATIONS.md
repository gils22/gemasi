# Panduan Operasional GEMASI

## Urutan Pengelolaan Edisi

1. Buat atau clone edisi pada menu **Edisi Tahun**.
2. Periksa kategori dan aktif/nonaktifkan kategori yang digunakan.
3. Lengkapi guideline, bobot penilaian, dan template yang diperlukan.
4. Atur timeline lomba, terutama tanggal selesai penjurian.
5. Atur user admin, juri, dan penugasan kategori.
6. Periksa konten landing page, carousel, gallery, dan link pameran.
7. Ubah status edisi menjadi aktif ketika siap digunakan.

## Alur Admin

- **Dashboard**: memantau ringkasan karya, kategori, timeline, dan progres.
- **Edisi Tahun**: membuat, mengedit, clone, mengaktifkan, atau mengarsipkan edisi.
- **Kategori Lomba**: mengatur kategori per edisi.
- **Guideline**: mengatur ketentuan, bobot penilaian, dan panduan penjurian.
- **Submission**: melihat dan mengelola karya peserta.
- **Penjurian**: mengatur penugasan, nilai, nominasi, dan rekap.
- **Pemenang**: mengatur juara dan karya favorit.
- **Pameran Karya**: mengelola data karya yang ditampilkan pada pameran.
- **Landing**: mengatur konten publik, timeline, carousel, gallery, dan logo.

## Alur Juri

1. Login dengan akun yang sudah ditugaskan pada edisi.
2. Pilih edisi melalui dropdown sidebar.
3. Buka menu **Penjurian**.
4. Pilih tahap yang tersedia.
5. Isi nilai atau status nominasi sesuai penugasan.
6. Simpan sebelum timeline tahap berakhir.

Setelah timeline tahap selesai atau edisi menjadi arsip, juri tetap dapat membuka data, tetapi tidak dapat mengubah nilai maupun nominasi.

## Alur Peserta

1. Login melalui landing page.
2. Lengkapi data pendaftaran dan anggota tim.
3. Unggah proposal dan lampiran.
4. Kirim karya sampai status menjadi submitted.
5. Pantau progres pada dashboard peserta.
6. Jika lolos nominasi, lengkapi kebutuhan pameran.
7. Jika memperoleh juara atau favorit, data tampil pada halaman terkait.

## Email Nominasi

Menjadwalkan email secara manual:

```bash
php artisan gemasi:queue-nomination-announcement-emails
```

Testing satu penerima:

```bash
php artisan gemasi:queue-nomination-announcement-emails --only-email=alamat@example.com --delay=0
php artisan gemasi:test-nomination-email alamat@example.com
```

Periksa antrean dan job gagal:

```bash
php artisan queue:failed
php artisan queue:retry all
```

Log aplikasi berada di `storage/logs/laravel.log`.

## Backup dan Keamanan

- Jangan membagikan `.env` atau API key Resend.
- Ganti API key jika pernah terpublikasi.
- Backup database dan `storage/app` secara berkala.
- Gunakan HTTPS dan `APP_DEBUG=false` pada production.
- Batasi akses admin sesuai kebutuhan operasional prodi.
- Jangan menjalankan seeder data contoh di database production.

## Troubleshooting

### Email tidak terkirim

1. Pastikan `RESEND_API_KEY` valid.
2. Pastikan domain pengirim sudah verified.
3. Pastikan queue worker aktif.
4. Periksa `php artisan queue:failed`.
5. Periksa `storage/logs/laravel.log`.

### Email memakai link localhost

Perbarui `APP_URL`, lalu jalankan:

```bash
php artisan optimize:clear
php artisan config:cache
```

### Perubahan frontend belum terlihat

```bash
npm run build
```

Setelah itu bersihkan cache browser atau lakukan hard refresh.
