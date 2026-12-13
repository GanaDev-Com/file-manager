# GanaDev File Manager

File manager untuk Laravel. Mengelola gambar dan dokumen, menyimpan file publik dan privat, menyediakan tempat sampah, activity log, dan komponen picker untuk form.

## Fitur utama

- Upload file, gambar otomatis dikonversi ke WebP dan dibuatkan thumbnail
- Folder, rename, pindah, salin, compress ZIP, dan download
- Crop, rotate, dan replace gambar
- Editor teks untuk file teks dan kode
- Visibilitas publik dan privat
- Tempat sampah dengan restore dan hapus permanen
- Activity log
- Laporan pemakaian disk dan daftar file terbesar
- Favorit, pencarian, pengurutan, tampilan list dan grid
- Picker untuk form: komponen Blade, tombol standalone, dan integrasi JavaScript
- Dukungan protokol CKEditor (`CKEditorFuncNum`)

## Kebutuhan

- PHP 8.3 atau lebih baru
- Laravel 13 atau lebih baru
- `ext-mbstring`
- GD atau Imagick
- `ext-zip` (opsional, untuk compress ZIP)

## Instalasi cepat

```bash
composer require ganadev/file-manager
php artisan file-manager:install
php artisan migrate
php artisan storage:link
```

Buka `/admin/file-manager`.

Kalau package belum tersedia di Packagist, lihat panduan path repository di [DOCS/installation.md](DOCS/installation.md).

## Dokumentasi

| Dokumen | Isi |
|---|---|
| [Home](DOCS/home.md) | gambaran package, fitur, konsep publik/privat |
| [Installation](DOCS/installation.md) | requirement, instalasi lengkap, versi alpha |
| [Integration](DOCS/integration.md) | picker, tombol standalone, JavaScript, WYSIWYG, embed |
| [Config](DOCS/config.md) | penjelasan semua key konfigurasi |
| [Customization](DOCS/customization.md) | routes, views, translations |
| [Events](DOCS/events.md) | event yang tersedia |
| [Upgrade](DOCS/upgrade.md) | cara memperbarui package |
| [Contribution](DOCS/contribution.md) | cara berkontribusi |
| [Security](DOCS/security.md) | keamanan file dan rekomendasi production |

Panduan untuk pengelola package ada di [DEVELOPMENT.md](DEVELOPMENT.md).

## Lisensi

MIT.
