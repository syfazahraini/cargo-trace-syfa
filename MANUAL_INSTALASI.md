# Manual Instalasi CargoTrace

Panduan ini menjelaskan cara menjalankan CargoTrace dari nol, dari komputer sendiri sampai online di hosting.
Ikuti bagian **A → D** untuk menjalankan di komputer lokal. Bagian **E** (Docker) dan **F** (hosting) opsional.

**Daftar isi**

- [A. Persiapan](#a-persiapan)
- [B. Instalasi di komputer lokal](#b-instalasi-di-komputer-lokal)
- [C. Membuat akun dan data awal](#c-membuat-akun-dan-data-awal)
- [D. Menjalankan tes otomatis](#d-menjalankan-tes-otomatis)
- [E. Alternatif: menjalankan dengan Docker](#e-alternatif-menjalankan-dengan-docker)
- [F. Deploy ke hosting](#f-deploy-ke-hosting)
- [G. Masalah yang sering muncul](#g-masalah-yang-sering-muncul)
- [H. Perintah yang berguna](#h-perintah-yang-berguna)

---

## A. Persiapan

### A.1 Software yang dibutuhkan

| Software | Versi | Keterangan |
|---|---|---|
| PHP | 8.2 atau lebih baru | Sudah termasuk di **XAMPP** atau **Laragon** |
| Composer | 2.x | Pengelola paket PHP: <https://getcomposer.org> |
| MySQL | 8 (MariaDB 10.4+ juga bisa) | Sudah termasuk di XAMPP / Laragon |
| Git | terbaru | <https://git-scm.com> |
| Browser | terbaru | **Wajib internet**: Tailwind, Leaflet, Chart.js dan peta dimuat dari CDN |

Tidak perlu Node.js atau npm.

### A.2 Ekstensi PHP yang harus aktif

`pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `fileinfo`
(untuk menjalankan tes: tambah `pdo_sqlite`).

Cek dengan perintah ini, lalu pastikan semua nama di atas muncul:

```bash
php -v
php -m
composer -V
```

> **XAMPP:** ekstensi diatur di `php.ini` (klik *Config → PHP (php.ini)* di panel XAMPP). Hapus tanda `;` di depan
> baris `extension=...` yang diperlukan, lalu restart Apache.

---

## B. Instalasi di komputer lokal

Jalankan semua perintah di **Terminal / Command Prompt / PowerShell**. Urutannya penting.

### Langkah 1. Ambil kode

```bash
git clone https://github.com/syfazahraini/cargo-trace-syfa.git
cd cargo-trace-syfa
```

Kalau memakai file ZIP, ekstrak dulu lalu masuk ke foldernya dengan `cd`.

### Langkah 2. Pasang dependensi PHP

```bash
composer install
```

Proses ini membuat folder `vendor/` dan butuh internet.

### Langkah 3. Buat file `.env`

```bash
# Windows (Command Prompt)
copy .env.example .env

# Windows (PowerShell) / macOS / Linux
cp .env.example .env
```

Lalu buat kunci aplikasi (mengisi `APP_KEY` otomatis):

```bash
php artisan key:generate
```

### Langkah 4. Buat database MySQL

1. Nyalakan **MySQL** dari panel XAMPP atau Laragon.
2. Buka **phpMyAdmin** (<http://localhost/phpmyadmin>) lalu buat database kosong bernama **`cargotrace`**
   (collation `utf8mb4_unicode_ci`).
   Atau lewat terminal: `mysql -u root -e "CREATE DATABASE cargotrace CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"`

### Langkah 5. Sesuaikan `.env`

Buka `.env` dengan editor teks dan periksa bagian ini:

```ini
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=cargotrace
DB_USERNAME=root
DB_PASSWORD=                 # kosongkan di XAMPP/Laragon bawaan, atau isi sesuai password MySQL Anda

# Wajib diganti dengan email asli Anda (aturan penggunaan Nominatim)
GEOCODING_USER_AGENT="CargoTrace/1.0 (emailanda@gmail.com)"
```

Bagian lain boleh dibiarkan seperti bawaan.

### Langkah 6. Buat tabel database

```bash
php artisan migrate
```

Kalau muncul pertanyaan konfirmasi, jawab `yes`. Hasil yang benar: daftar migrasi dengan status **DONE**.

### Langkah 7. Jalankan aplikasi

```bash
php artisan serve
```

Buka **<http://localhost:8000>** di browser. Untuk menghentikan server tekan `Ctrl + C`.

---

## C. Membuat akun dan data awal

Aplikasi sengaja dimulai **kosong** (tanpa akun dan tanpa data). Pilih salah satu cara berikut.

### Cara 1. Buat administrator sendiri (untuk pemakaian sungguhan)

```bash
php artisan cargotrace:make-admin emailanda@gmail.com
```

Perintah akan meminta password (minimal 8 karakter). Setelah itu login di halaman **Masuk → Administrator**.

Opsi tambahan:

```bash
# beri nama dan password langsung
php artisan cargotrace:make-admin emailanda@gmail.com --name="Nama Anda" --password=SandiBaru123
```

Kalau email sudah terdaftar, akunnya dinaikkan menjadi administrator. Perintah yang sama dengan `--password`
juga dipakai untuk **reset password admin**.

### Cara 2. Isi data contoh (untuk demo dan presentasi)

```bash
php artisan db:seed --class=DemoSeeder
```

Membuat 3 peran, carrier, lokasi, dan sekitar 36 pengiriman contoh.

| Peran | Email | Password |
|---|---|---|
| Administrator | `admin@cargotrace.test` | `password` |
| Operator | `operator1@cargotrace.test` | `password` |
| Pelanggan | `customer1@cargotrace.test` | `password` |

Password demo bisa diubah lewat `DEMO_PASSWORD` di `.env`. Isi `SHOW_DEMO_ACCOUNTS=true` kalau ingin akun demo
ditampilkan di halaman login.

> **Peringatan:** jangan jalankan DemoSeeder di server produksi yang berisi data asli.

### Cara membuat akun lain lewat aplikasi

| Peran | Cara |
|---|---|
| **Pelanggan** | Daftar sendiri di halaman **Daftar**; langsung aktif |
| **Operator** | Daftar sendiri (isi wilayah), lalu tunggu **disetujui administrator** di menu **Pengguna** |
| **Administrator** | Hanya dibuat dengan perintah `cargotrace:make-admin` atau oleh administrator lain |

---

## D. Menjalankan tes otomatis

Tes memakai database SQLite di memori dan API luar dipalsukan, jadi **MySQL tidak tersentuh** dan tidak perlu internet.

```bash
php artisan test
```

Hasil yang diharapkan: **179 tests, 5117 assertions, semuanya lulus**.

---

## E. Alternatif: menjalankan dengan Docker

Cocok kalau tidak ingin memasang PHP dan MySQL sendiri. Butuh **Docker Desktop**.

```bash
docker compose up --build
```

Buka **<http://localhost:8080>**. Migrasi database berjalan otomatis. Lalu buat administrator:

```bash
docker compose exec app php artisan cargotrace:make-admin emailanda@gmail.com
```

Ingin langsung ada data contoh? Ubah `SEED_ON_START` menjadi `"true"` di `docker-compose.yml` sebelum menjalankan
(hanya berlaku saat database masih kosong).

Hentikan dengan `docker compose down` (tambahkan `-v` untuk ikut menghapus data database).

---

## F. Deploy ke hosting

### F.1 Persiapan di komputer sendiri

1. Jalankan `composer install --no-dev --optimize-autoloader` (folder `vendor/` ikut diunggah kalau hosting tidak
   punya SSH/Composer).
2. Pastikan file `.env` lokal **tidak ikut** diunggah ke GitHub (sudah diabaikan oleh `.gitignore`).

### F.2 Siapkan database di hosting

1. Buka panel hosting, buat database MySQL, lalu catat **host, nama database, username dan password**.
2. Buat struktur tabel dengan salah satu cara:
   - **Ada SSH:** jalankan `php artisan migrate --force` di server.
   - **Tanpa SSH (hosting gratis):** jalankan `php artisan migrate` di komputer lokal, ekspor database
     `cargotrace` dari phpMyAdmin, lalu **Import** ke database hosting.

### F.3 Unggah dan atur file

1. Unggah semua file project lewat File Manager atau FTP.
2. Arahkan **document root** ke folder `public/`.
   Kalau hosting tidak bisa mengubah document root, isi folder `public/` dipindahkan ke folder web
   (`htdocs` / `public_html`), sedangkan sisa project diletakkan di folder lain, misalnya `cargotrace-app/`.
   Lalu ubah dua baris di `index.php`:

   ```php
   require __DIR__.'/../cargotrace-app/vendor/autoload.php';
   (require_once __DIR__.'/../cargotrace-app/bootstrap/app.php')->handleRequest(Request::capture());
   ```

   Sesuaikan juga baris `maintenance.php` bila ada.
3. Pastikan folder `storage/` dan `bootstrap/cache/` **bisa ditulis** (permission 775).

### F.4 Buat `.env` di server

```ini
APP_ENV=production
APP_DEBUG=false
APP_URL=https://domain-anda.com
APP_KEY=base64:...                 # buat di lokal: php artisan key:generate --show

DB_HOST=...                        # dari panel hosting
DB_DATABASE=...
DB_USERNAME=...
DB_PASSWORD=...

GEOCODING_USER_AGENT="CargoTrace/1.0 (emailanda@gmail.com)"
```

Gunakan **HTTPS**. Isi lengkap variabel ada di [`docs/DEPLOYMENT.md`](docs/DEPLOYMENT.md).

### F.5 Pembuatan administrator dan scheduler

- Buat admin: `php artisan cargotrace:make-admin emailanda@gmail.com`
  (tanpa SSH, daftar sebagai pelanggan dulu lalu ubah `role` menjadi `ADMIN` dan `is_active` menjadi `1`
  di tabel `users` lewat phpMyAdmin).
- Scheduler (menghitung ulang keterlambatan tiap jam). Tambahkan cron job:

  ```text
  * * * * * cd /path/ke/project && php artisan schedule:run >> /dev/null 2>&1
  ```

  Tanpa cron aplikasi tetap berjalan normal; hanya pengecekan otomatis per jam yang tidak aktif.

### F.6 Cek hasil

Buka `https://domain-anda.com/up`. Jika menampilkan status OK (HTTP 200), aplikasi sudah hidup.
Lalu coba login dan buka halaman Dasbor.

---

## G. Masalah yang sering muncul

| Gejala | Penyebab dan solusi |
|---|---|
| `could not find driver` | Ekstensi `pdo_mysql` belum aktif di `php.ini`. Aktifkan lalu restart. |
| `SQLSTATE[HY000] [1049] Unknown database` | Database `cargotrace` belum dibuat (langkah B.4) atau `DB_DATABASE` salah. |
| `SQLSTATE[HY000] [2002] Connection refused` | MySQL belum menyala atau `DB_HOST` / `DB_PORT` salah. |
| `Access denied for user 'root'` | `DB_USERNAME` / `DB_PASSWORD` di `.env` tidak cocok dengan MySQL Anda. |
| `No application encryption key has been specified` | Jalankan `php artisan key:generate`. |
| Halaman 500 di hosting | Lihat `storage/logs/laravel.log`; pastikan `storage/` bisa ditulis dan `APP_KEY` terisi. |
| Perubahan `.env` tidak berpengaruh | Jalankan `php artisan config:clear`. |
| Peta kosong atau abu-abu | Browser tidak bisa mengakses internet / server peta. Cek koneksi. |
| Pencarian lokasi gagal (503) | Nominatim menolak atau lambat. Pastikan `GEOCODING_USER_AGENT` berisi email asli; tunggu sebentar. |
| Operator tidak bisa login | Akun belum disetujui. Administrator harus mengaktifkannya di menu **Pengguna**. |
| Port 8000 sudah dipakai | `php artisan serve --port=8001` |

---

## H. Perintah yang berguna

| Perintah | Fungsi |
|---|---|
| `php artisan serve` | Menjalankan server lokal |
| `php artisan migrate` | Membuat / memperbarui tabel |
| `php artisan migrate:fresh` | ⚠ **Menghapus SEMUA data dan akun**, lalu membuat tabel ulang |
| `php artisan db:seed --class=DemoSeeder` | Mengisi data contoh |
| `php artisan cargotrace:make-admin email` | Membuat / menaikkan akun administrator |
| `php artisan shipments:refresh-delays` | Menghitung ulang keterlambatan semua pengiriman aktif |
| `php artisan config:clear` | Menghapus cache konfigurasi |
| `php artisan test` | Menjalankan 179 tes otomatis |
