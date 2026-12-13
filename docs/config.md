# Config

Semua pengaturan ada di `config/file-manager.php`. Setelah `php artisan file-manager:install`, file itu ada di project Anda dan boleh diubah. Nilai di folder package hanya default dan akan hilang saat update.

Setelah mengubah config di production, jalankan:

```bash
php artisan config:cache
```

Saat development, tidak perlu.

## Storage

| Key | Default | Nilai valid | Keterangan |
|---|---|---|---|
| `disk` | `public` | nama disk | Disediakan untuk kompatibilitas. File publik saat ini selalu memakai disk `public`. |
| `private_disk` | `file-manager-private` | nama disk | Disk untuk file privat. Didaftarkan otomatis, tidak perlu ada di `config/filesystems.php`. Lokasinya `storage/app/file-manager-private`. |
| `root` | `files/shares` | path relatif | Folder awal di dalam disk. Semua file manager berada di bawah folder ini. |

## Pagination dan daftar file

| Key | Default | Nilai valid | Keterangan |
|---|---|---|---|
| `per_page` | `25` | `25`, `50`, `100` | Jumlah file per halaman di halaman utama. Nilai lain jatuh ke 25. |
| `picker_per_page` | `40` | angka positif | Jumlah file per halaman di jendela picker. |
| `largest_files_limit` | `20` | angka | Jumlah file di daftar "Berkas terbesar" pada halaman disk. |

## Nama file

| Key | Default | Nilai valid | Keterangan |
|---|---|---|---|
| `filename_hyphenate` | `true` | `true`, `false` | `true` mengganti spasi dengan tanda hubung. Berlaku untuk upload, rename, compress, dan restore. |
| `filename_max_length` | `180` | minimal `16` | Panjang maksimal nama dasar (tanpa ekstensi). Kelebihan dipotong. |
| `filename_preview_start` | `6` | angka | Jumlah karakter awal yang ditampilkan saat nama dipersingkat di UI. |
| `filename_preview_end` | `4` | angka | Jumlah karakter akhir sebelum ekstensi. |
| `duplicate_upload` | `number` | `number`, `replace` | `number` memberi akhiran angka (`nama-1.jpg`). `replace` menimpa file lama. Mode `replace` ditolak kalau file sedang dipakai konten. |
| `restore_collision` | `replace` | `replace`, `suffix` | `replace` menimpa file dengan nama sama saat restore. `suffix` memberi akhiran angka. |

## Upload dan validasi

| Key | Default | Nilai valid | Keterangan |
|---|---|---|---|
| `max_upload_kb` | `51200` | angka (KB) | Batas ukuran upload dan replace. `51200` sama dengan 50 MB. |
| `allowed_extensions` | daftar di config | array string | Ekstensi yang boleh diunggah. File dengan ekstensi lain ditolak. |
| `image_extensions` | `jpg`, `jpeg`, `png`, `gif`, `webp`, `bmp` | array string | Ekstensi yang diperlakukan sebagai gambar. Gambar dikonversi dan dibuatkan thumbnail. |

Ekstensi dibandingkan tanpa titik dan tanpa membedakan huruf besar/kecil.

## Pemrosesan gambar

| Key | Default | Nilai valid | Keterangan |
|---|---|---|---|
| `image_driver` | `gd` | `gd`, `imagick` | Driver Intervention Image. Harus sesuai ekstensi PHP yang aktif. |
| `format` | `webp` | `webp`, `jpg`, `png`, `avif`, `gif` | Format hasil konversi. GIF tidak dikonversi agar animasinya tidak hilang. |
| `quality` | `82` | `0`-`100` | Kualitas hasil konversi. |
| `max_width` | `1920` | angka (px) | Lebar maksimal. Gambar lebih besar diperkecil, yang lebih kecil dibiarkan. |
| `max_height` | `1920` | angka (px) | Tinggi maksimal. |
| `thumb_folder` | `thumbs` | nama folder | Nama folder thumbnail di dalam folder file. |

Kalau `format` diubah setelah ada file lama, file lama tetap memakai format lamanya. Konversi hanya terjadi saat upload atau replace.

## Editor teks

| Key | Default | Nilai valid | Keterangan |
|---|---|---|---|
| `editable_extensions` | `txt`, `md`, `csv`, `json`, `xml`, `yml`, `yaml`, `php`, `js`, `css`, `html`, `sql` | array string | Ekstensi yang bisa dibuka di editor. Hanya file dengan ekstensi ini yang menampilkan tombol Edit. |
| `editable_max_kb` | `2048` | angka (KB) | Batas ukuran file yang bisa dibuka di editor. |

## Trash

| Key | Default | Nilai valid | Keterangan |
|---|---|---|---|
| `trash_retention_days` | `30` | angka (hari) | Umur file di trash sebelum dihapus permanen oleh `file-manager:purge-trash`. |

File yang dihapus manual dari trash tidak menunggu masa ini.

## Pengguna dan akses

| Key | Default | Nilai valid | Keterangan |
|---|---|---|---|
| `user_model` | `null` | class model | Model user untuk relasi. `null` berarti memakai model dari `config/auth.php`. |
| `usage_resolver` | `null` | class | Class yang mengimplementasikan `Ganadev\FileManager\Contracts\MediaUsageResolver`. |
| `super_admin_attribute` | `is_super_admin` | nama kolom | Kolom boolean di tabel `users` yang menandai super admin. |

<a id="usage_resolver"></a>
### usage_resolver

Resolver dipakai untuk dua hal:

1. mengisi panel "Dipakai di" pada detail file,
2. memblokir hapus dan replace file yang masih dipakai konten.

Interface-nya:

```php
namespace Ganadev\FileManager\Contracts;

interface MediaUsageResolver
{
    public function findUsages(string $path): array;

    public function isUsed(string $path): bool;

    public function updateReferences(string $oldPath, string $newPath): int;
}
```

- `findUsages()` mengembalikan daftar pemakaian. Setiap item berisi `label` dan `detail`.
- `isUsed()` mengembalikan `true` kalau file masih dipakai. Dipakai untuk memblokir hapus dan replace.
- `updateReferences()` dipanggil saat file di-rename. Kembalikan jumlah referensi yang diperbarui.

Kalau `usage_resolver` dibiarkan `null`, package memakai resolver kosong: semua file dianggap tidak dipakai, dan panel "Dipakai di" selalu kosong.

## Routes

| Key | Default | Nilai valid | Keterangan |
|---|---|---|---|
| `routes` | `true` | `true`, `false` | `false` berarti package tidak mendaftarkan route. Berguna kalau route didaftarkan sendiri. |
| `route_prefix` | `admin/file-manager` | path URL | URL halaman file manager. |
| `route_name` | `admin.file-manager` | string | Prefix nama route. Semua view memakai nilai ini. |
| `middleware` | `['web', 'auth']` | array middleware | Middleware untuk semua route package. |
| `super_admin_middleware` | `[]` | array middleware | Middleware tambahan untuk route hapus folder. Kosongkan kalau tidak ada. |

Contoh:

```php
'routes' => true,
'route_prefix' => 'admin/media',
'route_name' => 'admin.media',
'middleware' => ['web', 'auth', 'check.role:super_admin|admin'],
'super_admin_middleware' => ['check.role:super_admin'],
```

Kalau `route_prefix` diubah, URL halaman ikut berubah. Kalau `route_name` diubah, seluruh route dan view mengikuti.

## Layout

| Key | Default | Nilai valid | Keterangan |
|---|---|---|---|
| `layout` | `file-manager::layouts.app` | nama view | Layout yang membungkus halaman. |
| `content_section` | `content` | nama section | Section tempat isi halaman dimasukkan. |
| `script_section` | `scripts` | nama section | Section tempat script halaman dimasukkan. |
| `load_vendor_assets` | `true` | `true`, `false` | `false` kalau project sudah memuat Bootstrap CSS/JS dan Bootstrap Icons sendiri. |

Contoh memakai layout admin project:

```php
'layout' => 'admin.layouts.app',
'content_section' => 'main',
'script_section' => 'customJs',
'load_vendor_assets' => false,
```

Nama section harus sama dengan `@yield` di layout tersebut. Kalau tidak sama, isi halaman tidak muncul.

## Aset

| Key | Default | Nilai valid | Keterangan |
|---|---|---|---|
| `asset_path` | `vendor/file-manager` | path publik | Folder tempat CSS/JS hasil publish. |
| `asset_version` | `1.0.0` | string | Versi yang dipakai kalau file hasil publish tidak ditemukan. Kalau file ada, package memakai waktu modifikasi file sebagai versi. |
| `load_vendor_assets` | `true` | `true`, `false` | Lihat bagian Layout. |

`asset_path` diubah hanya kalau Anda ingin menaruh aset di folder publik lain. Setelah diubah, jalankan:

```bash
php artisan file-manager:assets --force
```

## Ringkasan urutan prioritas

1. File `config/file-manager.php` di project menimpa default package.
2. Kalau key tidak ada di file project, default dari package dipakai.
3. Beberapa nilai punya validasi tambahan di kode, misalnya `per_page` hanya menerima 25, 50, atau 100.
