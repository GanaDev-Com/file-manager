# Upgrade

## Langkah upgrade

### 1. Perbarui package

```bash
composer update ganadev/file-manager
```

Untuk mengunci versi stabil:

```bash
composer require ganadev/file-manager:^1.0
```

Kalau ingin versi pengembangan:

```bash
composer require ganadev/file-manager:dev-main
```

Kalau memakai path repository, pastikan folder package masih ada di lokasi yang tercatat di `composer.json`.

### 2. Jalankan migration

```bash
php artisan migrate
```

Migration hanya menambah tabel atau kolom yang belum ada. Data lama tidak dihapus.

### 3. Publish ulang aset

```bash
php artisan file-manager:assets --force
```

Wajib dijalankan setiap update, karena CSS/JS baru tidak otomatis tersalin. Tanpa langkah ini browser bisa memakai file lama.

### 4. Bersihkan cache

```bash
php artisan view:clear
php artisan optimize:clear
```

Di production, setelah itu:

```bash
php artisan config:cache
php artisan view:cache
```

### 5. Publish ulang view (hanya kalau perlu)

```bash
php artisan file-manager:views --force
```

Jangan jalankan kalau Anda sudah mengubah view hasil publish, karena perubahan Anda akan tertimpa.

Publish ulang hanya kalau:

- ada view baru yang ingin dipakai,
- ada perubahan struktur yang membuat view lama error,
- Anda memang ingin mengulang kustomisasi dari awal.

### 6. Periksa config

Bandingkan `config/file-manager.php` project dengan file default di package. Key baru tidak otomatis masuk ke file project.

Cara cepat:

```bash
php artisan vendor:publish --tag=file-manager-config --force
```

Hati-hati: perintah ini menimpa config project. Cadangkan dulu kalau sudah ada penyesuaian.

Perbedaan key bisa dicek dengan membandingkan dua file:

- `config/file-manager.php` di project
- `vendor/ganadev/file-manager/config/file-manager.php`

### 7. Periksa hasil

```bash
php artisan route:list --name=admin.file-manager
php artisan migrate:status
```

Pastikan route dan migration sesuai.

## Catatan tentang migration

Package memakai satu file migration berisi skema lengkap.

- Instalasi baru: migration membuat semua tabel sekaligus.
- Instalasi lama: migration berhenti kalau tabel sudah ada.

Kalau update menambah kolom baru, kolom itu **tidak** otomatis muncul di database lama, karena file migration lama tidak dijalankan ulang. Penambahan kolom untuk database lama dilakukan lewat migration terpisah di sisi package atau query manual.

## Kalau upgrade gagal

### Aset tidak berubah

```bash
php artisan file-manager:assets --force
php artisan optimize:clear
```

Lalu hard refresh browser (`Ctrl+F5`).

### Halaman error setelah update

1. `php artisan optimize:clear`
2. `php artisan view:clear`
3. cek log di `storage/logs/laravel.log`
4. pastikan config project masih cocok dengan versi package

### Composer tidak menemukan package

Kalau memakai path repository, cek `url` di `composer.json` dan pastikan folder package ada.

### Rollback

```bash
composer require ganadev/file-manager:versi-sebelumnya
```

Setelah rollback, jalankan lagi:

```bash
php artisan file-manager:assets --force
php artisan optimize:clear
```

Rollback database tidak otomatis. Kalau migration terbaru sudah dijalankan, siapkan cara manual untuk membatalkannya.

## Cek versi terpasang

```bash
composer show ganadev/file-manager
```

Lihat baris `versions` dan `path`.
