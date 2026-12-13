# Installation

## Requirement

| Kebutuhan | Keterangan |
|---|---|
| PHP | 8.3 atau lebih baru |
| Laravel | 13 atau lebih baru |
| `ext-mbstring` | untuk nama file non-ASCII |
| GD atau Imagick | untuk resize dan konversi gambar |
| `ext-zip` | untuk fitur compress ZIP |
| Composer | untuk memasang package |
| Node.js | hanya untuk mengubah aset package, bukan untuk instalasi |

Package akan menolak instalasi kalau versi PHP atau Laravel tidak sesuai.

## TL;DR

```bash
composer require ganadev/file-manager
php artisan file-manager:install
php artisan migrate
php artisan storage:link
```

Lalu buka `/admin/file-manager`.

Kalau route dilindungi middleware login, pastikan Anda sudah login sebagai user yang diizinkan.

## Full Installation Guide

### 1. Pasang package

```bash
composer require ganadev/file-manager
```

Kalau perlu mengunci versi stabil:

```bash
composer require ganadev/file-manager:^1.0
```

Kalau butuh versi pengembangan, lihat bagian [Installation Alpha Edition](#installation-alpha-edition).

### 2. Jalankan installer

```bash
php artisan file-manager:install
```

Perintah ini:

- menyalin `config/file-manager.php` ke folder `config` project,
- menyalin CSS/JS ke `public/vendor/file-manager`,
- membuat folder `storage/app/file-manager-private`.

Kalau config sudah ada dan ingin ditimpa:

```bash
php artisan file-manager:install --force
```

Kalau ingin sekaligus menjalankan migration:

```bash
php artisan file-manager:install --migrate
```

### 3. Jalankan migration

```bash
php artisan migrate
```

Migration membuat dua tabel:

- `file_manager_files`
- `file_manager_activities`

### 4. Buat storage link

```bash
php artisan storage:link
```

Dibutuhkan agar file publik bisa dibuka lewat URL `/storage/...`.

### 5. Atur middleware

Buka `config/file-manager.php`:

```php
'middleware' => ['web', 'auth'],
```

Ganti dengan middleware admin di project Anda. Contoh:

```php
'middleware' => ['web', 'auth', 'check.role:super_admin|admin'],
```

Tanpa middleware yang benar, halaman file manager bisa diakses user yang tidak berhak.

### 6. Atur super admin

Hapus folder hanya boleh dilakukan super admin.

```php
'super_admin_middleware' => ['check.role:super_admin'],
'super_admin_attribute' => 'is_super_admin',
```

- `super_admin_middleware` mengikuti nama middleware role di project.
- `super_admin_attribute` adalah kolom boolean di tabel `users`.

Kalau project belum punya middleware role, biarkan `super_admin_middleware` kosong dan lindungi route lewat middleware utama.

### 7. Sesuaikan layout (opsional)

Default package memakai layout sendiri:

```php
'layout' => 'file-manager::layouts.app',
'content_section' => 'content',
'script_section' => 'scripts',
'load_vendor_assets' => true,
```

Kalau project sudah punya layout admin:

```php
'layout' => 'admin.layouts.app',
'content_section' => 'main',
'script_section' => 'customJs',
'load_vendor_assets' => false,
```

`load_vendor_assets` di-set `false` kalau layout sudah memuat Bootstrap CSS/JS dan Bootstrap Icons.

### 8. Atur usage resolver (opsional)

Supaya panel "Dipakai di" berisi data, daftarkan class resolver:

```php
'usage_resolver' => App\FileManager\ContentMediaUsageResolver::class,
```

Penjelasan lengkap ada di [Config](config.md#usage_resolver).

### 9. Buka halaman

```
/admin/file-manager
```

Sesuaikan dengan `route_prefix` kalau diubah.

### 10. Periksa hasil instalasi

```bash
php artisan route:list --name=admin.file-manager
```

Pastikan route muncul dan middleware-nya benar.

Periksa juga:

- `public/vendor/file-manager` berisi `file-manager.js`, `picker.js`, `vendor.js`, folder `assets`, dan `chunks`
- `storage/app/file-manager-private` ada
- `public/storage` ada (hasil `storage:link`)
- `config/file-manager.php` ada

## Installation Alpha Edition

Alpha Edition adalah versi pengembangan, yaitu branch `main` yang belum diberi tag rilis. Versi stabil terbaru tersedia di Packagist.

Gunakan Alpha Edition hanya kalau Anda butuh perubahan yang belum masuk rilis stabil.

### 1. Pasang dari Packagist

```bash
composer require ganadev/file-manager:dev-main
```

### 2. Atau pasang dari folder lokal

Cara ini dipakai saat mengembangkan package.

Tambahkan path repository ke `composer.json` project:

```json
"repositories": [
    {
        "type": "path",
        "url": "../../package/ganadev-file-manager",
        "options": {
            "symlink": true
        }
    }
]
```

`url` adalah jalur relatif dari folder project ke folder package. Sesuaikan dengan lokasi package di komputer Anda.

Lalu pasang versi dev:

```bash
composer require ganadev/file-manager:@dev
```

### 3. Kalau symlink gagal

Di Windows, symlink butuh Developer Mode atau hak administrator. Kalau muncul error, ubah opsi menjadi:

```json
"options": {
    "symlink": false
}
```

Dengan `symlink: false`, Composer menyalin isi package ke `vendor`. Setelah mengubah kode package, jalankan lagi:

```bash
composer update ganadev/file-manager
```

### 4. Lanjutkan seperti instalasi biasa

```bash
php artisan file-manager:install
php artisan migrate
php artisan storage:link
```

### Catatan Alpha Edition

- `dev-main` berubah setiap ada commit baru di branch `main`.
- Jangan pakai `dev-main` atau path repository di server production.
- Untuk production, gunakan `^1.0`.
- Kalau memakai path repository, project bergantung pada folder package. Kalau folder dihapus, `composer install` gagal sampai path diperbaiki.

## What's Next

1. [Integration](integration.md) — pasang picker di form.
2. [Config](config.md) — sesuaikan batas upload, format gambar, dan route.
3. [Customization](customization.md) — ubah tampilan atau teks.
4. [Security](security.md) — periksa pengaturan sebelum production.
