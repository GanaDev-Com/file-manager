# GanaDev File Manager

File manager untuk Laravel. Dipakai untuk mengelola gambar dan dokumen, memilih file lewat picker, dan menyimpan file privat.

Isi package:

- halaman file manager (upload, folder, rename, pindah, salin, ZIP, crop, replace),
- file publik dan privat,
- tempat sampah (trash) dan activity log,
- laporan pemakaian disk,
- komponen picker untuk form.

---

## 1. Kebutuhan

| Kebutuhan | Keterangan |
|---|---|
| PHP | 8.3 atau lebih baru |
| Laravel | 13 atau lebih baru |
| `ext-mbstring` | untuk nama file non-ASCII |
| GD atau Imagick | untuk resize dan konversi gambar |
| `ext-zip` | hanya untuk fitur compress ZIP |

Package `intervention/image` ikut terpasang otomatis oleh Composer.

---

## 2. Instalasi

### Dari Packagist

```bash
composer require ganadev/file-manager
```

### Kalau package belum tersedia di Packagist

Daftarkan dulu lokasi package di `composer.json`:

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

Lalu:

```bash
composer require ganadev/file-manager:@dev
```

`url` di atas adalah jalur relatif dari folder project ke folder package. Sesuaikan dengan lokasi package di komputer Anda.

Di Windows, `symlink` bisa gagal kalau Developer Mode tidak aktif. Kalau muncul pesan error symlink, ubah menjadi:

```json
"options": {
    "symlink": false
}
```

Dengan `symlink: false`, Composer menyalin isi package ke `vendor`. Setiap kali package diubah, jalankan `composer update ganadev/file-manager` lagi.

### Langkah setelah Composer selesai

```bash
php artisan file-manager:install
php artisan migrate
php artisan storage:link
```

`file-manager:install` melakukan tiga hal:

1. publish `config/file-manager.php`,
2. publish CSS/JS ke `public/vendor/file-manager`,
3. membuat folder `storage/app/file-manager-private`.

Kalau ingin sekaligus menjalankan migration:

```bash
php artisan file-manager:install --migrate
```

`php artisan storage:link` diperlukan agar file publik bisa dibuka lewat URL `/storage/...`.

---

## 3. Konfigurasi

Setelah install, buka `config/file-manager.php`.

### Middleware

```php
'middleware' => ['web', 'auth'],
```

Isi dengan middleware yang melindungi halaman admin di project Anda. Contoh:

```php
'middleware' => ['web', 'auth', 'check.role:super_admin|admin'],
```

### Super admin

Beberapa aksi hanya boleh dilakukan super admin, yaitu menghapus folder.

```php
'super_admin_middleware' => ['check.role:super_admin'],
'super_admin_attribute' => 'is_super_admin',
```

- `super_admin_middleware` adalah middleware role di project Anda. Sesuaikan namanya.
- `super_admin_attribute` adalah kolom boolean di tabel `users` yang menandai super admin.

Kalau `super_admin_middleware` dibiarkan kosong, route hapus folder hanya dilindungi middleware utama.

### Layout

Default memakai layout milik package:

```php
'layout' => 'file-manager::layouts.app',
'content_section' => 'content',
'script_section' => 'scripts',
'load_vendor_assets' => true,
```

Kalau project sudah punya layout admin sendiri:

```php
'layout' => 'admin.layouts.app',
'content_section' => 'main',
'script_section' => 'customJs',
'load_vendor_assets' => false,
```

- `content_section`: nama `@section` tempat isi halaman dimasukkan.
- `script_section`: nama `@section` untuk script halaman.
- `load_vendor_assets`: set `false` kalau layout Anda sudah memuat Bootstrap CSS/JS dan Bootstrap Icons.

### Usage resolver

Panel "Dipakai di" menampilkan di halaman/artikel mana sebuah file dipakai. Agar panel ini berisi data, buat class yang mengimplementasikan `Ganadev\FileManager\Contracts\MediaUsageResolver`:

```php
use Ganadev\FileManager\Contracts\MediaUsageResolver;

class ContentMediaUsageResolver implements MediaUsageResolver
{
    public function findUsages(string $path): array
    {
        return [];
    }

    public function isUsed(string $path): bool
    {
        return false;
    }

    public function updateReferences(string $oldPath, string $newPath): int
    {
        return 0;
    }
}
```

Daftarkan di config:

```php
'usage_resolver' => App\FileManager\ContentMediaUsageResolver::class,
```

Kalau dibiarkan `null`, file dianggap tidak dipakai konten. Artinya file bisa dihapus, rename, atau diganti tanpa peringatan.

`isUsed()` dipakai untuk memblokir hapus dan replace file yang masih dipakai. `updateReferences()` dipanggil saat file di-rename agar path di konten ikut diperbarui.

### Konfigurasi lain yang sering diubah

| Key | Default | Keterangan |
|---|---|---|
| `disk` | `public` | disk untuk file publik |
| `root` | `files/shares` | folder awal di dalam disk |
| `per_page` | `25` | jumlah file per halaman |
| `picker_per_page` | `40` | jumlah file per halaman di picker |
| `max_upload_kb` | `51200` | batas ukuran upload (50 MB) |
| `allowed_extensions` | lihat config | ekstensi yang boleh diunggah |
| `format` | `webp` | format hasil konversi gambar |
| `quality` | `82` | kualitas gambar hasil konversi |
| `max_width`, `max_height` | `1920` | batas dimensi gambar |
| `trash_retention_days` | `30` | umur file di trash sebelum dibersihkan |
| `route_prefix` | `admin/file-manager` | URL halaman |
| `route_name` | `admin.file-manager` | prefix nama route |

---

## 4. Membuka halaman

```
/admin/file-manager
```

Kalau `route_prefix` diubah, sesuaikan URL-nya.

---

## 5. Picker

### Komponen Blade

```blade
<x-file-manager::picker name="image" :value="$post->image" />
```

Pilih banyak file:

```blade
<x-file-manager::picker
    name="images"
    :multiple="true"
    :max="10"
    :extensions="['jpg', 'jpeg', 'png', 'webp']"
/>
```

### Props

| Prop | Default | Keterangan |
|---|---|---|
| `name` | wajib | nama input |
| `id` | otomatis | id dasar elemen |
| `value` | `null` | URL file, pisahkan dengan koma untuk banyak file |
| `multiple` | `false` | boleh pilih lebih dari satu |
| `extensions` | gambar | array atau string ekstensi |
| `max` | `null` | jumlah maksimal file |
| `label` | `null` | label di atas field |
| `preview` | `true` | tampilkan preview |
| `showInput` | `true` | tampilkan input URL |
| `buttonLabel` | `Choose` | teks tombol |
| `placeholder` | `Belum ada file dipilih.` | teks saat kosong |

Nilai yang dikirim ke server adalah URL file, bukan path storage.

### Markup lama

Masih didukung untuk form yang sudah ada:

```blade
@fileManagerPickerScripts

<a id="lfm1" data-input="thumbnail1" class="btn btn-primary">Choose</a>
<input id="thumbnail1" name="image">
<div id="holder1"></div>
```

---

## 6. Fitur

- Upload dengan konversi gambar ke WebP dan pembuatan thumbnail.
- Folder: buat, buka, hapus (khusus super admin).
- File: rename, pindah, salin, compress ZIP, download.
- Gambar: crop, rotate, replace.
- Editor teks untuk file teks dan kode.
- Visibilitas publik/privat.
- Trash: restore dan hapus permanen.
- Activity log.
- Pemakaian disk dan daftar file terbesar.
- Favorit dan pencarian.
- Picker untuk form.

### Publik dan privat

| Jenis | Disk | URL |
|---|---|---|
| Publik | `public` | `/storage/...` |
| Privat | `file-manager-private` | tidak ada URL publik |

File privat hanya bisa diakses oleh pengunggah dan super admin.

File publik tidak bisa dijadikan privat, dan sebaliknya, kalau file sedang dipakai konten.

Picker hanya menampilkan file publik.

---

## 7. Perintah artisan

```bash
# publish config, aset, dan siapkan storage privat
php artisan file-manager:install

# publish ulang aset setelah update package
php artisan file-manager:assets --force

# publish view untuk dikustomisasi
php artisan file-manager:views

# hapus permanen file trash yang sudah kedaluwarsa
php artisan file-manager:purge-trash
```

Jalankan pembersihan trash otomatis di `routes/console.php`:

```php
use Illuminate\Support\Facades\Schedule;

Schedule::command('file-manager:purge-trash')->daily();
```

---

## 8. Setelah update package

```bash
composer update ganadev/file-manager
php artisan migrate
php artisan file-manager:assets --force
```

Kalau Anda mengubah view bawaan, publish ulang view hanya bila memang ingin menimpa kustomisasi:

```bash
php artisan file-manager:views --force
```

---

## 9. Troubleshooting

| Gejala | Penyebab | Solusi |
|---|---|---|
| `composer require` gagal, package tidak ditemukan | package belum ada di Packagist | tambahkan path repository seperti di bagian 2 |
| Error symlink saat `composer update` | symlink Windows butuh izin khusus | set `"symlink": false` |
| Halaman `/admin/file-manager` 404 | `routes` dimatikan atau `route_prefix` berbeda | cek `routes`, `route_prefix`, lalu `php artisan route:list` |
| CSS/JS tidak muncul | aset belum dipublish atau versi cache | `php artisan file-manager:assets --force`, lalu hard refresh |
| Gambar publik tidak tampil | `storage:link` belum dijalankan | `php artisan storage:link` |
| File privat tidak bisa dibuka | bukan pengunggah dan bukan super admin | akses lewat super admin atau unggah ulang sebagai publik |
| File tidak bisa dihapus | file sedang dipakai konten | hapus referensinya dulu, atau pakai resolver yang benar |
| Panel "Dipakai di" selalu kosong | `usage_resolver` masih `null` | daftarkan class resolver di config |
| Tombol hapus folder tidak muncul | user bukan super admin | cek `super_admin_attribute` dan middleware role |
| Upload gambar gagal | GD/Imagick tidak aktif | aktifkan ekstensi PHP yang sesuai |

---

## 10. Struktur folder

```
config/          konfigurasi default package
database/        migration
dist/            hasil build CSS/JS yang dipublish
resources/css/   sumber CSS
resources/js/    sumber JavaScript
resources/views/ Blade view
routes/          route package
src/             class PHP
```

---

## 11. Lisensi

MIT.
