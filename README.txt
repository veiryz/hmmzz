SISTEM CV. ISTIQOMAH BETON (PHP + MySQL + Bootstrap)

Cara menjalankan (XAMPP / Laragon):
1. Pasang PHP 7.4 atau lebih baru dengan ekstensi pdo_mysql dan mbstring (sudah ada di XAMPP). Ekstrak folder ini ke htdocs.
2. Nyalakan Apache dan MySQL di XAMPP.
3. Siapkan database (pilih salah satu):
   a. Otomatis : cukup buka halaman web. Database "istiqomah_beton" dan semua tabel dibuat sendiri dari database.sql.
   b. Manual   : buka phpMyAdmin, buat database "istiqomah_beton" (utf8mb4_unicode_ci), lalu Import file database.sql.
4. Buka http://localhost/pagar-panel-php/  (katalog untuk pembeli). Admin masuk lewat login.php

Login awal : username admin, password admin123
Segera ganti password di menu Akun setelah masuk pertama.

PENGATURAN DATABASE (config.php)
- DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASS. Bawaan XAMPP: root tanpa password, database istiqomah_beton.
- Di hosting (cPanel): buat database dan user di "MySQL Databases", import database.sql lewat phpMyAdmin,
  lalu isi config.php sesuai nama database, user, dan password dari hosting (biasanya berawalan nama akun, mis. akun_istiqomah).
- Boleh juga memakai environment variable DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASS.
- Data tersimpan di MySQL, jadi cadangkan lewat phpMyAdmin (Export) secara berkala.
- Untuk mengulang dari data contoh baru: hapus (DROP) database istiqomah_beton, lalu buka lagi halaman web atau import ulang database.sql.

Tampilan memakai Bootstrap 5 ditambah tema sendiri di assets/style.css (warna biru, pola, dan font bisa diubah di sana). Logo ada di assets/logo-istiqomah.png.
Komputer perlu online agar Bootstrap dan ikon (CDN) termuat.

Data perusahaan untuk teks penawaran ada di bagian atas inc.php (PT_NAMA, PT_ALAMAT, PT_WA).

PERAN PENGGUNA
- Administrator / staf : panel admin (index.php dan menu di sidebar), wajib login. Dibuat oleh admin di menu Akun.
- Pembeli              : TIDAK perlu login. Buka toko.php, klik Pesan, isi nama + WhatsApp + alamat, kirim.
                         Setelah kirim, pembeli mendapat kode pesanan (8 karakter) dan tombol konfirmasi WhatsApp.
                         Status pesanan dilacak di lacak.php dengan kode + nomor WhatsApp.
- Akun pembeli (opsional): masih ada (daftar.php, pesanan_saya.php, profil.php) bagi yang ingin riwayat pesanan dan data terisi otomatis.
Pesanan masuk dengan status "Menunggu"; stok baru berkurang saat admin mengubahnya ke Diproses.
Pesanan tanpa akun tampil di menu Pesanan admin dengan label Online, kode pesanan, dan tautan WhatsApp pembeli.
Anti-spam: jeda 15 detik antar pesanan, maksimal 10 pesanan Menunggu per nomor WhatsApp, kolom jebakan bot, dan batas percobaan pada lacak pesanan.

CATALOG PAGAR (pembaruan)
- Foto contoh pagar ada di assets/img/ (pagar-1.jpg, pagar-2.jpg), tampil di halaman toko.php bagian "Pagar panel beton".
- Saat halaman dibuka pertama kali setelah pembaruan, sistem menambah kolom "spesifikasi" dan mengisi 7 produk pagar (tinggi 120 sampai 360 cm) serta Cerocok kayu. Hanya terjadi sekali.
- Harga produk baru diisi 0 dan tampil "hubungi kami" di katalog. Isi harga lewat menu Produk > Ubah harga / spesifikasi.

KATALOG GAYA MARKETPLACE
- Satu produk induk bisa punya beberapa pilihan jenis (mis. Pagar panel beton: Tinggi 120 sampai 360 cm, Panel satuan, Tiang satuan).
- Atur lewat menu Produk > Ubah harga / spesifikasi: isi "Produk induk" (sama untuk semua jenis) dan "Nama jenis".
- Produk tanpa produk induk tampil sebagai kartu biasa di "Produk lainnya".
- Teks perkenalan dan keunggulan produk ada di inc.php (PT_PERKENALAN dan PT_KEUNGGULAN).

URUTAN HALAMAN KATALOG (toko.php): Perkenalan perusahaan > Produk (semua produk tampil sama) > Keunggulan > Pemesanan (formulir).
Foto produk bisa diunggah lewat menu Produk > Ubah harga / spesifikasi. Batas ukuran file mengikuti pengaturan PHP (upload_max_filesize).
