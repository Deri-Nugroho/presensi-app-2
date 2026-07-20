# 📋 Aplikasi Presensi Siswa — Backend & Frontend Terpisah (PHP + API)

Versi ini **benar-benar dipisah** antara backend dan frontend, dan **keduanya boleh
dijalankan di server/domain berbeda**. Frontend pakai **PHP** (bukan HTML+JS), dan
memanggil backend API pakai **cURL** (server-to-server), bukan `fetch()` dari browser.

## 🆕 Revisi Terbaru

1. **Info server frontend** — setiap halaman frontend menampilkan **IP & hostname**
   PC/server yang sedang menangani request, dalam banner mencolok (font monospace
   tebal warna kuning di atas latar gelap bergaris) di bagian paling atas halaman.
2. **Mode gelap/terang** — tombol 🌓 di navbar (dan pojok kanan atas halaman login)
   untuk beralih tema. Pilihan tersimpan di `localStorage` browser, jadi tetap
   dipakai walau halaman di-refresh.
3. **Akun login pindah ke database** — username diganti jadi `guru1`, `guru2`,
   `guru3`, semua password `123` **plain text tanpa hash**, dan disimpan di
   **tabel `users`** (bukan hardcoded di file PHP lagi).
4. **Konfigurasi per sisi** — karena frontend & backend boleh ditaruh di server
   berbeda, masing-masing punya file konfigurasinya sendiri:
   `backend/konfig.php` (koneksi Backend↔Database + `API_SECRET`) dan
   `frontend/konfig.php` (alamat backend, `API_BASE_URL`). Tidak ada lagi
   setting yang tercecer di file lain.
5. **Auto-generate database & tabel tetap jalan** — `users`, `siswa`, `presensi`
   otomatis dibuat kalau belum ada, termasuk seed akun `guru1/guru2/guru3` dan
   5 data contoh siswa.

## Arsitektur

```
Browser  <--HTML biasa-->  FRONTEND (PHP, render halaman)
                                  |
                                  | cURL (server-to-server, JSON)
                                  v
                            BACKEND (PHP API, akses MySQL)
                                  |
                                  v
                               MySQL
```

Karena pemanggilan API terjadi di **server frontend** (bukan langsung dari browser),
maka:
- Tidak butuh CORS untuk operasional normal (CORS di backend hanya jaga-jaga).
- Token API (`API_SECRET`) tidak pernah terlihat oleh browser — cukup diketahui backend & frontend.
- Kalau frontend & backend beda server, yang penting server frontend **bisa mengakses** alamat server backend (baik lewat domain maupun IP).

## Struktur Folder

```
presensi-app/
├── backend/                       # SERVER 1 — hanya backend
│   ├── konfig.php                 # ⭐ Koneksi Backend↔Database + API_SECRET
│   ├── config/
│   │   ├── database.php           # koneksi PDO + auto-create database/tabel (pakai konfig.php)
│   │   └── helpers.php            # CORS, response JSON, token auth (pakai konfig.php)
│   └── api/
│       ├── login.php              # POST -> cek user ke tabel `users`, keluarkan token
│       ├── siswa.php              # GET/POST/DELETE -> CRUD siswa
│       ├── presensi.php           # GET/POST -> input & lihat presensi harian
│       └── rekap.php              # GET -> rekap kehadiran per rentang tanggal
├── frontend/                      # SERVER 2 — hanya frontend
│   ├── konfig.php                 # ⭐ Alamat backend (API_BASE_URL)
│   ├── includes/
│   │   ├── api_client.php         # fungsi callApi() pakai cURL ke backend (pakai konfig.php)
│   │   ├── header.php / footer.php  # banner info server + toggle tema
│   ├── css/style.css              # termasuk variabel warna mode gelap/terang
│   ├── login.php                  # form login -> panggil backend/api/login.php
│   ├── logout.php
│   ├── index.php                  # presensi harian -> panggil backend/api/presensi.php
│   ├── rekap.php                  # -> panggil backend/api/rekap.php
│   └── siswa.php                  # -> panggil backend/api/siswa.php
└── database/presensi_siswa.sql    # referensi struktur (opsional, tidak wajib di-import)
```

## Login

Akun disimpan di **tabel `users`** pada database (bukan hardcoded di kode lagi),
password **plain text tanpa hash** sesuai permintaan (hanya untuk pembelajaran):

| Username | Password |
|----------|----------|
| guru1 / guru2 / guru3 | 123 |

Tabel & akun ini otomatis dibuat oleh `ensureSchema()` di `backend/config/database.php`
saat backend pertama kali diakses, kalau belum ada.

## Konfigurasi (`backend/konfig.php` & `frontend/konfig.php`)

Karena backend & frontend boleh dipisah ke server berbeda, konfigurasinya juga
dipisah — masing-masing folder punya `konfig.php` sendiri.

**`backend/konfig.php`** (koneksi Backend → Database + kunci token):
```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'presensi_siswa');
define('DB_USER', 'root');
define('DB_PASS', '');

define('API_SECRET', 'ganti-dengan-string-rahasia-kamu');
```

**`frontend/konfig.php`** (alamat backend yang dipanggil frontend):
```php
define('API_BASE_URL', 'http://localhost/presensi-app/backend/api');
```

- `backend/config/database.php` & `backend/config/helpers.php` meng-`require`
  `backend/konfig.php`.
- `frontend/includes/api_client.php` meng-`require` `frontend/konfig.php`.
- Frontend **tidak perlu tahu** `API_SECRET` — token dibuat & divalidasi sepenuhnya
  di backend; frontend hanya menyimpan token itu di sesi PHP-nya sendiri.
- Saat deploy ke 2 server: cukup edit `DB_*`/`API_SECRET` di `backend/konfig.php`
  pada server backend, dan `API_BASE_URL` di `frontend/konfig.php` pada server
  frontend supaya menunjuk ke alamat backend yang benar.

## Setup Database Otomatis

Backend akan **otomatis membuat database dan tabel** (`users`, `siswa`, `presensi`) saat
pertama kali diakses, kalau belum ada — lihat `ensureSchema()` di `backend/config/database.php`.
Jadi kamu **tidak perlu** import file `database/presensi_siswa.sql` secara manual;
file itu disediakan hanya sebagai referensi struktur tabel.

Syaratnya cuma: user MySQL yang dipakai (`DB_USER` / `DB_PASS`) punya izin `CREATE DATABASE`
dan `CREATE TABLE`. Kalau pakai `root` di XAMPP/Laragon default, biasanya sudah cukup.

Saat pertama kali dijalankan, backend otomatis mengisi:
- Tabel `users`: akun `guru1`, `guru2`, `guru3` (password `123`).
- Tabel `siswa`: 5 data contoh siswa.

## Fitur Baru di Frontend

### Info IP & hostname server
Setiap halaman frontend (termasuk halaman login) menampilkan banner di paling atas berisi
hostname dan IP server yang sedang memproses request, memakai `gethostname()` dan
`$_SERVER['SERVER_ADDR']` di `frontend/includes/api_client.php` (fungsi `infoServerFrontend()`).
Berguna untuk memastikan request benar-benar ditangani oleh server frontend yang dimaksud,
terutama saat ada beberapa instance/PC frontend.

### Mode gelap/terang
Tombol 🌓 di navbar (dan pojok kanan atas halaman login) mengganti atribut `data-theme`
pada `<html>` antara `light` dan `dark`. Semua warna diatur lewat CSS variable di
`frontend/css/style.css`, dan pilihan tema disimpan di `localStorage` browser supaya
tetap dipakai di kunjungan berikutnya.

## Cara Menjalankan (2 server terpisah, atau simulasi lokal beda port)

### 1. Deploy backend
- Taruh folder `backend/` (sudah termasuk `backend/konfig.php`) di server 1, misal `http://api.presensi.local` atau `http://192.168.1.10/backend`.
- Sesuaikan `DB_HOST` / `DB_USER` / `DB_PASS` di `backend/konfig.php`.
- Ganti `API_SECRET` di `backend/konfig.php` dengan string rahasia sendiri.

### 2. Deploy frontend
- Taruh folder `frontend/` (sudah termasuk `frontend/konfig.php`) di server 2, misal `http://presensi.local` atau `http://192.168.1.20/frontend`.
- Ubah `API_BASE_URL` di `frontend/konfig.php`:
  ```php
  define('API_BASE_URL', 'http://192.168.1.10/backend/api');
  ```

### 3. Simulasi 2 server di 1 laptop (untuk belajar/testing)
Gunakan built-in server PHP dengan port berbeda:
```bash
# Terminal 1 - jalankan backend di port 8001
cd presensi-app/backend
php -S localhost:8001

# Terminal 2 - jalankan frontend di port 8000
cd presensi-app/frontend
php -S localhost:8000
```
Lalu set `API_BASE_URL` di `frontend/konfig.php` jadi `http://localhost:8001/api`, dan buka
`http://localhost:8000/login.php` di browser.

## Alur Request

1. User isi form login di **frontend** (`login.php`).
2. Frontend kirim `username` & `password` ke **backend** lewat cURL (`POST /api/login.php`).
3. Backend cek ke tabel `users` di database, kalau cocok balikin **token**.
4. Frontend simpan token itu di `$_SESSION['token']` milik frontend sendiri.
5. Setiap request berikutnya (lihat/simpan presensi, dll), frontend kirim token itu
   lewat header `Authorization: Bearer <token>` saat memanggil backend.
6. Backend validasi token, baru proses ke database dan balikin JSON.
7. Frontend terima JSON, lalu render jadi HTML biasa untuk ditampilkan ke user.

## Catatan

- Backend **satu-satunya** yang boleh konek ke MySQL. Frontend tidak punya kredensial database sama sekali.
- Kalau backend & frontend beda domain sungguhan (bukan localhost), pastikan pasang HTTPS di keduanya,
  terutama karena password dikirim lewat jaringan.
- Password plain text & akun `guru1/guru2/guru3` ini sengaja disederhanakan untuk pembelajaran
  struktur backend-frontend terpisah — bukan contoh keamanan yang layak dipakai di aplikasi nyata.
