# E-Maqra' Web App

Aplikasi pengundian soal dan maqra' untuk Musabaqah Tilawatil Qur'an (MTQ), dijalankan di Replit tanpa XAMPP.

## Run & Operate

- Workflow **E-Maqra** otomatis start saat Replit dibuka
- Akses app: `/emaqra/` (user) dan `/emaqra/admin` (admin)
- Untuk rebuild database: `python3 emaqra-app/setup_db.py`
- API Server: `pnpm --filter @workspace/api-server run dev` (port 8080, path `/api`)

## Stack

- PHP 8.0 (built-in server) — via Nix
- Database: SQLite (dikonversi dari MySQL dump emaqra.sql)
- Shim: `emaqra-app/htdocs/mysqli_shim.php` — menggantikan semua `mysqli_*` ke PDO/SQLite
- Patch: `emaqra-app/patch_mysqli.py` — rename `mysqli_*` → `_eq_*` di semua PHP file

## Where things live

- `emaqra-app/htdocs/` — source PHP aplikasi (dari XAMPP htdocs/emaqra)
- `emaqra-app/emaqra.sqlite` — database SQLite (dikonversi dari emaqra.sql)
- `emaqra-app/start.sh` — startup script untuk PHP server
- `emaqra-app/router.php` — router PHP yang handle prefix /emaqra
- `emaqra-app/setup_db.py` — script konversi MySQL SQL dump → SQLite
- `emaqra-app/patch_mysqli.py` — script patch mysqli_* → _eq_* di PHP files
- `emaqra-app/htdocs/mysqli_shim.php` — shim SQLite (_eq_* functions)
- `emaqra-app/htdocs/koneksi.php` — modified connection file (uses shim)
- `artifacts/api-server/` — Express API server (unused by E-Maqra')

## Architecture decisions

- **MySQLi → SQLite via rename**: PHP built-in functions tidak bisa di-override, jadi semua panggilan `mysqli_*` di-rename ke `_eq_*` dengan patch Python, lalu `_eq_*` diimplementasikan dengan PDO/SQLite.
- **SQLite dipilih karena**: MariaDB tidak bisa jalan di sandbox Replit (syscall restrictions). SQLite file-based, tidak perlu server terpisah.
- **PHP built-in server**: Dijalankan dengan `php -S 0.0.0.0:5000` via custom router yang strip prefix `/emaqra`.
- **Static files di-serve manual**: PHP router baca dan output file statis secara langsung (readfile), karena `return false` di built-in server menggunakan URI asli (dengan prefix) sehingga file tidak ditemukan.

## Login

- **Admin**: URL `/emaqra/admin` — username: `admin`, password: (hubungi pembuat)
- **User/Hakim**: URL `/emaqra/` — username: `hakim`, password: `1234567`

## Gotchas

- Jangan jalankan `pnpm dev` di root — gunakan workflow "E-Maqra" saja
- Kalau database hilang/rusak, jalankan `python3 emaqra-app/setup_db.py` ulang
- Kalau ada PHP file baru yang pakai `mysqli_*`, jalankan `patch_mysqli.py` lagi
- File audio tidak diikutsertakan (terlalu besar, tidak diperlukan)
- PHP diinstall via `nix-env -iA nixpkgs.php nixpkgs.mariadb` (mariadb untuk tools saja)

## User preferences

_Populate as you build._
