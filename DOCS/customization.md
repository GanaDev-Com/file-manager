# Customization

## Routes

Route package didaftarkan otomatis dari `routes/web.php` di dalam package. Pengaturannya ada di config.

```php
'routes' => true,
'route_prefix' => 'admin/file-manager',
'route_name' => 'admin.file-manager',
'middleware' => ['web', 'auth'],
'super_admin_middleware' => [],
```

### Mengubah URL

```php
'route_prefix' => 'admin/media',
```

Halaman pindah ke `/admin/media`. Semua link di view ikut menyesuaikan karena memakai `route_prefix` dan `route_name`.

### Mengubah nama route

```php
'route_name' => 'admin.media',
```

Nama route berubah dari `admin.file-manager.index` menjadi `admin.media.index`. Ini memengaruhi kode project yang memanggil `route('admin.file-manager...')`.

### Mengubah middleware

```php
'middleware' => ['web', 'auth', 'check.role:super_admin|admin'],
```

`super_admin_middleware` hanya berlaku untuk route hapus folder:

```php
'super_admin_middleware' => ['check.role:super_admin'],
```

### Mematikan route package

```php
'routes' => false,
```

Berguna kalau route ingin didaftarkan sendiri. Kalau dimatikan, halaman file manager dan picker tidak bisa diakses sampai route didaftarkan manual.

### Melihat route yang terdaftar

```bash
php artisan route:list --name=admin.file-manager
```

## Views

### Publish view

```bash
php artisan file-manager:views
```

View disalin ke:

```
resources/views/vendor/file-manager/
```

View di folder itu otomatis menimpa view package, karena Laravel memprioritaskan folder tersebut.

Kalau ingin menimpa view yang sudah pernah dipublish:

```bash
php artisan file-manager:views --force
```

### Daftar view

| File | Isi |
|---|---|
| `layouts/app.blade.php` | layout standalone package |
| `pages/index.blade.php` | halaman utama: header, sidebar, daftar file, rightbar, modal |
| `pages/browse.blade.php` | halaman picker dan browse |
| `pages/_header.blade.php` | header halaman |
| `pages/_sidebar.blade.php` | sidebar folder |
| `pages/_main.blade.php` | daftar file, list dan grid |
| `pages/_tree.blade.php` | pohon folder di sidebar |
| `pages/_trash.blade.php` | daftar trash |
| `pages/_activity.blade.php` | activity log |
| `pages/_disk.blade.php` | pemakaian disk |
| `components/picker.blade.php` | komponen picker |
| `components/pagination-compact.blade.php` | pagination ringkas |

### Yang perlu diperhatikan saat mengedit view

- Semua route memakai `$fmRouteName` dari config. Jangan menulis nama route secara langsung kalau ingin tetap fleksibel.
- Elemen dengan `id` dan `data-*` tertentu dipakai oleh `file-manager.js`. Kalau dihapus, fitur bisa berhenti bekerja.
- Setelah mengubah view, jalankan:

```bash
php artisan view:clear
php artisan view:cache
```

Kalau memakai layout project, pastikan nama section di config cocok dengan `@yield` di layout.

### Memakai layout sendiri

```php
'layout' => 'admin.layouts.app',
'content_section' => 'main',
'script_section' => 'customJs',
'load_vendor_assets' => false,
```

`load_vendor_assets` di-set `false` kalau layout sudah memuat Bootstrap CSS/JS dan Bootstrap Icons.

## Translations

Package belum memakai file `lang`. Teks antarmuka ditulis langsung di dua tempat:

| Lokasi | Contoh teks |
|---|---|
| Blade view | label tombol, judul modal, teks kosong |
| File JavaScript | toast, status, teks di jendela preview |

### Mengubah teks di Blade

1. Publish view:

```bash
php artisan file-manager:views
```

2. Edit file di `resources/views/vendor/file-manager/`.
3. Bersihkan cache view:

```bash
php artisan view:clear
```

Perubahan hanya berlaku untuk teks yang ada di view.

### Mengubah teks di JavaScript

Teks JavaScript berasal dari `resources/js` di dalam package, lalu di-build menjadi `dist` dan disalin ke `public/vendor/file-manager`.

Untuk mengubahnya:

1. Buka folder package.
2. Edit file di `resources/js/`.
3. Build ulang:

```bash
npm install
npm run build
```

4. Publish ulang aset ke project:

```bash
php artisan file-manager:assets --force
```

Kalau package dipasang lewat Composer tanpa symlink, folder `node_modules` dan `resources` tetap ada di `vendor`, tetapi perubahan akan hilang saat `composer update`.

### Teks yang tidak bisa diubah lewat view

Beberapa pesan disimpan di kode PHP, misalnya pesan sukses setelah restore atau hapus permanen. Pesan ini tidak bisa diubah tanpa mengedit package.

### Bahasa

Saat ini teks memakai Bahasa Indonesia. Untuk bahasa lain, ubah view dan JavaScript seperti langkah di atas.
