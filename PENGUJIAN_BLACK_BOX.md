# Skenario Pengujian Black Box

Pengujian berikut ditujukan untuk aplikasi SPK Kafe Medan Timur, bukan aplikasi Gojek. Gojek/GoFood hanya menjadi sumber data observasi kafe.

| No. | Fitur yang diuji | Langkah pengujian | Hasil yang diharapkan |
|---:|---|---|---|
| 1 | Dashboard publik | Buka `/` | Enam kafe awal, total 133 ulasan, dan rating rata-rata 4,55 tampil. |
| 2 | Peta kafe | Buka `/peta-kafe` | Marker kafe, jaringan jalan, dan batas wilayah tampil. |
| 3 | Pencarian peta | Ketik “Winola” | Daftar menyisakan Winola Cafe dan marker dapat difokuskan. |
| 4 | Titik UMSU | Klik “Gunakan titik UMSU” | Koordinat `3.614449, 98.675392` menjadi lokasi awal. |
| 5 | Lokasi perangkat | Izinkan akses lokasi | Posisi perangkat menjadi titik awal. |
| 6 | Pilih titik peta | Klik “Pilih titik pada peta”, lalu klik peta | Marker lokasi awal muncul pada titik yang dipilih. |
| 7 | Rekomendasi tanpa filter | Gunakan titik UMSU dan hitung | K1 Golden Bells menjadi rekomendasi dengan jarak sekitar 816,578 m. |
| 8 | Filter rating 4,7 | Isi rating minimum 4,7 dan hitung | K1, K2, dan K6 lolos filter; rekomendasi terdekat ditampilkan. |
| 9 | Filter rating dan ulasan | Isi rating 4,8 serta ulasan 51 | Hanya K6 JC Vegetarian Food & Coffee yang lolos. |
| 10 | Filter tanpa hasil | Masukkan kriteria yang tidak dipenuhi kafe | Sistem menampilkan pesan bahwa tidak ada kafe yang memenuhi kriteria. |
| 11 | Rincian Dijkstra | Selesaikan satu pencarian | Snap awal, jarak graf, snap tujuan, total, node jalur, dan node diproses tampil. |
| 12 | Login benar | Login memakai admin/admin12345 | Dashboard administrator terbuka. |
| 13 | Login salah | Masukkan password salah | Sistem menolak login dan menampilkan pesan kesalahan. |
| 14 | Tambah kafe | Isi seluruh data valid dan simpan | Data tersimpan serta tampil di tabel admin. |
| 15 | Publikasi kafe | Aktifkan “Tampilkan kafe pada halaman publik” | Kafe tampil pada dashboard/peta dan ikut rekomendasi. |
| 16 | Sembunyikan kafe | Nonaktifkan status tampil | Kafe tidak tampil dan tidak ikut rekomendasi. |
| 17 | Edit kafe | Ubah rating atau koordinat | Perubahan tersimpan dan data publik diperbarui. |
| 18 | Hapus kafe | Klik Hapus dan konfirmasi | Data hilang dari panel serta halaman publik. |
| 19 | Validasi rating | Masukkan rating lebih dari 5 | Sistem menolak penyimpanan. |
| 20 | Kelola administrator | Tambahkan akun dengan password ≥8 karakter | Akun baru dapat digunakan untuk login. |
| 21 | Tampilan awal peta rute | Buka `/kafe-terdekat` tanpa parameter koordinat | Peta langsung menampilkan kawasan dan kafe Medan Timur tanpa harus menekan “Tampilkan semua”; koordinat `0,0` tidak terbentuk. |
| 22 | Zoom pemilihan titik | Klik “Pilih titik pada peta” | Peta otomatis berfokus ke kawasan kafe pada zoom 15 dan kursor berubah menjadi tanda pilih. |

Catat hasil aktual dengan status **Berhasil/Gagal**, tanggal uji, perangkat/peramban, dan bukti tangkapan layar.
