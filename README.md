# SPK Pemilihan Kafe Medan Timur — CodeIgniter 4

Aplikasi SPK pemilihan kafe di Kecamatan Medan Timur. Versi revisi 11 Agustus 2026 menggunakan **rating, harga representatif, kategori, dan ketersediaan pembayaran digital sebagai filter**, kemudian algoritma **Dijkstra** menentukan rute terpendek berdasarkan bobot jarak jaringan jalan.

> Dijkstra tidak menghitung rating, harga, atau pembayaran digital. Ketiga data tersebut digunakan untuk menyaring alternatif sebelum pencarian shortest path.

## Revisi 11 Agustus 2026

- navigasi admin baru **Menu Kafe**;
- 1.192 menu hasil scraping GoFood untuk K1–K20;
- data menu menyimpan kode kafe, nama kafe, kategori, nama menu, deskripsi, harga, URL sumber, dan status scraping;
- harga representatif K1–K20 otomatis disiapkan dari hasil validasi;
- restoran menggunakan **makanan utama termurah** sebagai harga representatif;
- kafe/coffee shop/beverage menggunakan **minuman siap konsumsi termurah**;
- condiment, topping/add-on, nasi putih/pelengkap, air mineral kemasan, kartu ucapan, dan item non-representatif tidak dijadikan dasar harga;
- field **Pembayaran Digital** pada Data Kafe: `1 = tersedia`, `0 = tidak tersedia`, `NULL = belum diverifikasi`;
- dashboard menampilkan statistik pembayaran digital seperti kartu status;
- halaman rekomendasi memakai filter **rating minimum, harga maksimum, pembayaran digital, dan kategori**;
- jumlah ulasan tidak lagi dipakai sebagai filter Dijkstra. Fitur ulasan lama tetap dipertahankan agar data lama tidak hilang.

## Navigasi administrator

```text
Dashboard
Data Kafe
Menu Kafe
Koordinat
Ulasan
Administrator
Lihat Website
```

### Menu Kafe

Halaman `Menu Kafe` menyediakan:

- pencarian menu;
- filter berdasarkan kafe dan kategori menu;
- tabel 1.192 menu hasil scraping;
- tambah, edit, dan hapus menu;
- harga;
- URL sumber GoFood;
- status sumber scraping.

## Kolom baru pada tabel `cafes`

```text
representative_price
price_basis
price_menu
price_source_url
digital_payment
digital_payment_source
```

Definisi `digital_payment`:

```text
1    = tersedia pembayaran digital
0    = tidak tersedia pembayaran digital
NULL = belum diverifikasi
```

Nilai yang belum diverifikasi sengaja tidak otomatis dianggap `0` agar data penelitian tidak berubah menjadi asumsi.

## Persyaratan

- PHP 8.1+;
- Composer 2;
- MySQL/MariaDB;
- ekstensi PHP `intl`, `mbstring`, `mysqli`, `json`, dan `curl`.

## Cara memakai revisi pada database yang SUDAH ada

Jika database lokal Anda sudah berisi data kafe terbaru (misalnya K1–K20), **jangan impor ulang database utama karena dapat menimpa data lokal**.

### Pilihan A — migration, disarankan

Dari folder proyek:

```bash
composer install
php spark migrate
```

Migration `2026-08-11-000002_AddCafeMenusPriceAndDigitalPayment.php` akan:

1. menambah kolom harga dan pembayaran digital;
2. membuat tabel `cafe_menus`;
3. mengimpor `database/data/menu_gofood.csv`;
4. menerapkan harga representatif dari `database/data/harga_representatif.json` ke kafe yang kodenya cocok K1–K20.

### Pilihan B — phpMyAdmin

Jika lebih nyaman menggunakan phpMyAdmin, impor:

```text
database/sql/upgrade_menu_harga_pembayaran_20260811.sql
```

Script upgrade tersebut ditujukan untuk schema lama yang belum mempunyai kolom baru. Data menu hasil scraping akan dimuat ulang ke tabel `cafe_menus`.

## Instalasi baru dari nol

1. Ekstrak proyek.
2. Jalankan:

```bash
composer install
```

3. Buat database `gis_kafe_medan_timur`.
4. Impor:

```text
database/sql/gis_kafe_medan_timur.sql
```

5. Jalankan:

```bash
php spark serve
```

6. Buka:

```text
http://localhost:8080
```

Login awal:

```text
Username: admin
Password: admin12345
```

## Catatan master data kafe

SQL yang terdapat pada ZIP sumber pengguna masih memiliki master kafe awal sesuai snapshot proyek tersebut. Dataset **Menu Kafe sudah berisi K1–K20**. Jika database kerja Anda saat ini sudah mempunyai K1–K20, gunakan **migration/upgrade SQL pada database kerja tersebut**, bukan mengganti database kerja dengan snapshot SQL lama.

## Alur rekomendasi revisi

```text
Lokasi awal
   +
Rating minimum
Harga maksimum
Pembayaran digital
Kategori
        ↓
Filter alternatif kafe
        ↓
Kafe yang memenuhi kriteria
        ↓
Snap lokasi awal dan tujuan ke graf
        ↓
Dijkstra menghitung shortest path
        ↓
Urutkan total jarak terkecil
        ↓
Rekomendasi kafe terdekat
```

### Pembagian fungsi variabel

| Data | Fungsi |
|---|---|
| Rating | Filter alternatif |
| Harga representatif | Filter alternatif |
| Pembayaran digital | Filter biner/opsional |
| Kategori | Filter alternatif |
| Jarak edge | Bobot algoritma Dijkstra |

## Data harga representatif

Data sumber disimpan di:

```text
database/data/harga_representatif.json
```

Data menu lengkap disimpan di:

```text
database/data/menu_gofood.csv
```

Contoh:

```text
K1  Golden Bells  Rp27.000  Makanan utama
K2  Roda Baru     Rp13.000  Makanan utama
K5  Winola Cafe   Rp25.000  Minuman siap konsumsi
K9  Deka Coffee   Rp18.000  Minuman siap konsumsi
K20 Magnet Kopi   Rp10.000  Minuman siap konsumsi
```

## Pembayaran digital

Status pembayaran digital harus diisi melalui **Data Kafe → Edit** berdasarkan hasil observasi atau sumber resmi merchant.

Dashboard akan menghitung:

- ✓ tersedia pembayaran digital;
- × tidak tersedia;
- • belum diverifikasi, jika masih ada data yang belum ditetapkan.

## Struktur tambahan

```text
app/
├── Controllers/
│   └── CafeMenu.php
├── Models/
│   └── CafeMenuModel.php
├── Views/admin/
│   └── menu_kafe.php
└── Database/Migrations/
    └── 2026-08-11-000002_AddCafeMenusPriceAndDigitalPayment.php

database/
├── data/
│   ├── menu_gofood.csv
│   └── harga_representatif.json
└── sql/
    ├── gis_kafe_medan_timur.sql
    └── upgrade_menu_harga_pembayaran_20260811.sql
```

## Catatan metodologis

Harga pada tabel menu adalah data menu hasil scraping. **Harga representatif** adalah nilai yang dipilih dengan aturan konsisten berdasarkan jenis usaha dan tidak selalu sama dengan item paling murah pada seluruh menu.

Ketersediaan pembayaran digital tidak diasumsikan hanya karena merchant terdapat di GoFood. Isi `1` atau `0` berdasarkan bukti/observasi yang dapat dipertanggungjawabkan.
