# Arta Kuna

## Platform Lelang Online Barang Koleksi, Seni & Budaya Bali

Sistem aplikasi web **Single Page Application (SPA)** berbasis **Laravel 13** (Backend API, Websocket Reverb, Background Queue) dan **Vue 3** (Frontend SPA, Pinia Store, Laravel Echo) — khusus untuk lelang online produk kebudayaan, kerajinan tangan, barang antik, dan karya seni di Bali.

## Identitas Kelompok

| Nama | NIM | Program Studi |
|------|------|----------------------------|
| Ni Made Nanjita Adelyasari | 2401010042 | Sistem Informasi |
| I Nyoman Prema Duta | 2401010048 | Sistem Informasi |
| Ni Kadek Ditha Maheswari | 2401010055 | Sistem Informasi |

---

## Skema Database (ERD)

### Tabel `users`
Menyimpan data akun pengguna (dapat bertindak sebagai penjual maupun penawar).

| Kolom | Tipe Data | Keterangan |
|---|---|---|
| id | Bigint (PK) | Auto-increment primary key |
| name | String | Nama lengkap pengguna |
| email | String | Email unik pengguna |
| password | String | Hash password pengguna |
| remember_token | String | Token remember me (nullable) |
| timestamps | Timestamp | Waktu pembuatan & pembaruan data |

---

### Tabel `properties`
Menyimpan entitas barang/item seni dan budaya yang dilelang.

| Kolom | Tipe Data | Keterangan |
|---|---|---|
| id | Bigint (PK) | Auto-increment primary key |
| user_id | Bigint (FK) | ID Pemilik barang (Penjual) — relasi ke `users.id` (cascade) |
| title | String | Judul atau nama item lelang |
| description | Text | Deskripsi lengkap kondisi atau cerita item |
| category | Enum | Kategori item: `art`, `craft`, `textile`, `jewelry`, `antique`, `instrument`, `ceremony`, `other` |
| condition | String | Kondisi fisik barang (default: `Good`) |
| weight | Decimal(10,2) | Berat barang dalam kilogram (nullable) |
| dimensions | String | Dimensi/ukuran barang, contoh: `30x20x50 cm` (nullable) |
| origin | String | Daerah asal barang, contoh: `Ubud, Gianyar` (nullable) |
| pickup_address | Text | Alamat fisik pengambilan barang setelah lelang selesai (nullable) |
| starting_price | Decimal(15,2) | Harga penawaran awal |
| bid_increment | Decimal(15,2) | Kelipatan minimal kenaikan bid |
| current_highest_bid | Decimal(15,2) | Harga penawaran tertinggi saat ini |
| buy_now_price | Decimal(15,2) | Harga beli langsung tanpa lelang (nullable) |
| start_at | Datetime | Tanggal & waktu lelang dimulai |
| end_at | Datetime | Tanggal & waktu lelang berakhir |
| status | Enum | Status lelang: `scheduled`, `active`, `ended` (default: `scheduled`) |
| winner_id | Bigint (FK) | ID pemenang lelang (nullable) — relasi ke `users.id` (null on delete) |
| timestamps | Timestamp | Waktu pembuatan & pembaruan data |

---

### Tabel `property_galleries`
Menyimpan multi-upload foto dari item yang dilelang.

| Kolom | Tipe Data | Keterangan |
|---|---|---|
| id | Bigint (PK) | Auto-increment primary key |
| property_id | Bigint (FK) | ID Barang terkait — relasi ke `properties.id` (cascade delete) |
| image_path | String | Path penyimpanan file foto |
| timestamps | Timestamp | Waktu pembuatan & pembaruan data |

---

### Tabel `property_bids`
Mencatat seluruh riwayat penawaran harga dari para kolektor/penawar.

| Kolom | Tipe Data | Keterangan |
|---|---|---|
| id | Bigint (PK) | Auto-increment primary key |
| property_id | Bigint (FK) | ID Barang yang ditawar — relasi ke `properties.id` (cascade delete) |
| user_id | Bigint (FK) | ID Penawar — relasi ke `users.id` (cascade delete) |
| bid_amount | Decimal(15,2) | Jumlah nominal penawaran harga |
| is_outbid | Boolean | Menandai apakah bid tergeser/kalah (default: `false`) |
| timestamps | Timestamp | Waktu penawaran diajukan |

---

## Akun Demo (Seeder)

Gunakan kredensial berikut setelah menjalankan seeder database:

| Peran | Email | Password |
|---|---|---|
| Penjual (Seller/Owner) | `seller@example.com` | `password` |
| Penawar (Bidder/Collector) | `bidder@example.com` | `password` |

---

## Instalasi

### Langkah A — Backend (Laravel)

1. Masuk ke folder backend:
   ```bash
   cd backend
   ```

2. Install dependensi PHP:
   ```bash
   composer install
   ```

3. Salin file konfigurasi environment:
   ```bash
   copy .env.example .env
   ```

4. Buat database bernama `db_lelang_bali` di MySQL, lalu sesuaikan konfigurasi berikut di file `.env`:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=db_lelang_bali
   DB_USERNAME=root
   DB_PASSWORD=
   ```

5. Generate application key:
   ```bash
   php artisan key:generate
   ```

6. Jalankan migrasi database beserta data dummy seeder:
   ```bash
   php artisan migrate:fresh --seed
   ```

7. Hubungkan folder storage agar file gambar dapat diakses publik:
   ```bash
   php artisan storage:link
   ```

---

### Langkah B — Frontend (Vue 3)

1. Masuk ke folder frontend:
   ```bash
   cd ../frontend
   ```

2. Install dependensi Node.js:
   ```bash
   npm install
   ```

---

## Menjalankan Server

Jalankan **masing-masing perintah di terminal terpisah** untuk mengaktifkan seluruh fitur platform termasuk real-time bidding.

### 1. Backend API Server
```bash
cd backend
php artisan serve
```
> Tersedia di: `http://localhost:8000`

---

### 2. WebSocket Server (Laravel Reverb)
```bash
cd backend
php artisan reverb:start
```

---

### 3. Queue Worker
```bash
cd backend
php artisan queue:work
```

---

### 4. Task Scheduler
```bash
cd backend
php artisan schedule:work
```

---

### 5. Frontend Dev Server
```bash
cd frontend
npm run dev
```
> Tersedia di: `http://localhost:5173`

---

## Tech Stack

| Layer | Teknologi |
|---|---|
| Backend | Laravel 13 |
| Real-time | Laravel Reverb (WebSocket) |
| Background Jobs | Laravel Queue |
| Frontend | Vue 3 + Pinia |
| WebSocket Client | Laravel Echo |
| Database | MySQL |
