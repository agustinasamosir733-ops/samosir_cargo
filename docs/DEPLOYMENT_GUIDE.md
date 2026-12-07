# Panduan Deployment Website SAMOSIR CARGO (GitHub + Render + PostgreSQL)

Dokumen ini berisi panduan lengkap untuk meng-online-kan website **SAMOSIR CARGO** (Laravel 12/13 + Blade + Tailwind CSS + REST API + Leaflet.js + PostgreSQL) menggunakan **GitHub** dan **Render**.

> **Catatan Arsitektur Hosting:**  
> SAMOSIR CARGO adalah aplikasi **Laravel Monolith** (Frontend Blade + Backend REST API + Session + Sanctum dalam satu project PHP). Oleh karena itu, platform yang paling tepat adalah **Render (Docker Web Service)** + **Render PostgreSQL**, bukan Vercel (yang dikhususkan untuk frontend JS/static).

---

## 1. Persiapan Akun & Upload Project ke GitHub

1. Buat akun di [https://github.com](https://github.com) jika belum memiliki akun.
2. Buat repository baru bernama `samosir-cargo` (bisa **Private** atau **Public**), **tanpa** mencentang "Add a README file".
3. Pastikan Git sudah terpasang di komputer Anda ([https://git-scm.com/downloads](https://git-scm.com/downloads)).
4. Buka terminal di folder project `c:\xampp_new\htdocs\cargotrace` dan jalankan perintah berikut secara berurutan:
   ```bash
   git init
   git add .
   git status
   ```
   > **PENTING:** Pastikan file `.env` **TIDAK** muncul di daftar `git status` (sudah diblokir otomatis oleh `.gitignore`).
5. Commit dan upload ke GitHub:
   ```bash
   git commit -m "Prepare SAMOSIR CARGO for production deployment"
   git branch -M main
   git remote add origin https://github.com/USERNAME_ANDA/samosir-cargo.git
   git push -u origin main
   ```

---

## 2. Deployment Otomatis ke Render (Menggunakan Blueprint `render.yaml`)

Project ini sudah dilengkapi file `Dockerfile`, `docker/entrypoint.sh`, dan `render.yaml` sehingga database PostgreSQL dan web service Laravel bisa langsung dibuat otomatis.

1. Daftar / login ke [https://dashboard.render.com](https://dashboard.render.com) menggunakan akun GitHub Anda.
2. Klik **New +** → pilih **Blueprint**.
3. Hubungkan repository GitHub `samosir-cargo` Anda.
4. Render akan otomatis membaca file `render.yaml` dan menyiapkan:
   - **Web Service**: `samosir-cargo` (Docker, region Singapore).
   - **PostgreSQL Database**: `samosir-cargo-db` (Free tier, region Singapore).
5. Klik **Apply** untuk memulai proses build & deploy pertama (biasanya memakan waktu 3–5 menit).
6. Setelah status berubah menjadi **Live**, buka **Environment** pada service `samosir-cargo` dan isi nilai:
   - `APP_URL`: isi dengan URL Render Anda (contoh: `https://samosir-cargo.onrender.com`).
   - `SANCTUM_STATEFUL_DOMAINS`: tambahkan domain Render Anda (contoh: `samosir-cargo.onrender.com`).
7. Klik **Save Changes** agar Render me-restart service dengan `APP_URL` yang benar.

---

## 3. Verifikasi Website Online

1. Buka URL `https://samosir-cargo.onrender.com`.
2. Cek endpoint healthcheck: `https://samosir-cargo.onrender.com/up`.
3. Cek halaman Login dan masuk menggunakan akun demo seeder (atau daftar akun Customer baru via `/register`).
4. Cek fitur:
   - Dashboard statistik & grafik Chart.js.
   - Daftar Shipments & detail pengiriman.
   - Live Real-Time Tracking Map (Leaflet.js + OpenStreetMap).
   - Public Tracking API: `GET https://samosir-cargo.onrender.com/api/track/SC-2026-0001`.

---

## 4. Cara Memperbarui Website Setelah Hosting

Setiap kali Anda mengubah kode di komputer lokal:
```bash
php artisan test
git add .
git commit -m "Update fitur atau perbaikan bug"
git push origin main
```
Render akan **otomatis** mendeteksi commit baru di GitHub, membangun ulang image Docker, menjalankan `php artisan migrate --force`, dan me-restart website tanpa menghapus data database.

---

## 5. Panduan Mengatasi Error Hosting

| Gejala / Error | Penyebab Umum | Solusi |
|---|---|---|
| **500 Internal Server Error** | `APP_KEY` kosong atau cache config bermasalah | Cek **Environment** di Render, pastikan `APP_KEY` terisi (`base64:...`), lalu jalankan **Manual Deploy → Clear build cache & deploy**. |
| **Database connection refused / SSL error** | `DB_URL` belum terhubung atau `DB_SSLMODE` salah | Pastikan `DB_CONNECTION=pgsql`, `DB_SSLMODE=require`, dan `DB_URL` berasal dari database `samosir-cargo-db`. |
| **419 Page Expired saat Login/Form** | `APP_URL` tidak sesuai domain HTTPS atau `trustProxies` belum aktif | Pastikan `APP_URL` menggunakan `https://...` tanpa garis miring di akhir. |
| **Tampilan CSS/JS berantakan (Mixed Content)** | Asset/form dipanggil lewat `http://` di halaman `https://` | Sudah ditangani oleh `URL::forceScheme('https')` di `AppServiceProvider.php` dan `trustProxies` di `bootstrap/app.php`. |
| **Cold Start lambat (~30 detik)** | Render Free Web Service sleep setelah 15 menit tidak ada trafik | Normal pada paket gratis Render; tunggu 30 detik saat pertama dibuka, atau upgrade ke Starter plan. |
| **Database Free Render expired setelah 30 hari** | Batas masa berlaku PostgreSQL Free tier di Render | Lakukan backup `pg_dump` sebelum 30 hari atau gunakan database PostgreSQL permanen (misal Neon.tech / Supabase) dan isi `DB_URL`-nya di Render. |
