<?php
// Pengaturan koneksi database MySQL / MariaDB.
// XAMPP / Laragon bawaan: user "root" dengan password kosong. Di hosting, isi sesuai data dari panel hosting (cPanel > MySQL Databases).
// Boleh juga lewat environment variable DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASS.
define('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1');
define('DB_PORT', (int)(getenv('DB_PORT') ?: 3306));
define('DB_NAME', getenv('DB_NAME') ?: 'istiqomah_beton');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') !== false ? getenv('DB_PASS') : '');
