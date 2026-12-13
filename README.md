# GanaDev File Manager

File manager untuk Laravel: media, dokumen, trash, activity log, private storage, dan picker file.

## Requirements

- PHP 8.3+
- Laravel 13+
- GD atau Imagick untuk optimasi gambar
- `ext-zip` untuk fitur compress
- `ext-mbstring` untuk penanganan nama file Unicode
- Storage public sudah di-link: `php artisan storage:link`

## Install

```bash
composer require ganadev/file-manager
php artisan file-manager:install
php artisan migrate
```

`file-manager:install` akan:

- publish `config/file-manager.php`
- publish CSS/JS ke `public/vendor/file-manager`
- membuat `storage/app/file-manager-private`

Buka:

```
/admin/file-manager
```

## Picker

### Blade component

```blade
<x-file-manager::picker
    name="image"
    :value="$blog->image_arr"
    :extensions="['jpg', 'jpeg', 'png', 'webp']"
/>
```

Multiple:

```blade
<x-file-manager::picker
    name="images"
    :multiple="true"
    :max="20"
    :extensions="['jpg', 'jpeg', 'png', 'webp']"
/>
```

Props:

| Prop | Default | Keterangan |
|---|---|---|
| `name` | required | Nama input |
| `value` | `null` | Comma separated URL |
| `multiple` | `false` | Pilih lebih dari satu |
| `extensions` | gambar | Array atau string ekstensi |
| `max` | `null` | Maksimal file |
| `label` | `null` | Label field |
| `preview` | `true` | Tampilkan preview |
| `showInput` | `true` | Tampilkan input URL |
| `buttonLabel` | `Choose` | Label tombol |
| `placeholder` | `Belum ada file dipilih.` | Teks saat kosong |

### Markup legacy

Markup lama tetap didukung:

```blade
@fileManagerPickerScripts

<a id="lfm1" data-input="thumbnail1" class="btn btn-primary">Choose</a>
<input id="thumbnail1" name="image">
<div id="holder1"></div>
```

Project yang sudah punya include lama bisa mempertahankan shim-nya:

```blade
{{-- resources/views/generals/_lfm_js.blade.php --}}
@fileManagerPickerScripts
```

## File naming

```php
'filename_hyphenate' => true,      // File KTP.jpg -> File-KTP.jpg
'filename_max_length' => 180,      // max base name length
'filename_preview_start' => 6,     // keep first 6 chars in list
'filename_preview_end' => 4,       // keep last 4 chars before extension
'duplicate_upload' => 'number',    // number | replace
'restore_collision' => 'replace',  // replace | suffix
'largest_files_limit' => 20,
```

- `filename_hyphenate` berlaku juga untuk rename, compress, dan restore.
- `duplicate_upload = replace` akan ditolak jika file sedang dipakai konten.
- `restore_collision = suffix` memakai format `name-1.ext`.
- Saat rename, ekstensi file dikunci.

## Preview & layout

- Klik file membuka rightbar detail.
- Tombol Preview membuka modal full-size / read-only editor.
- Sidebar bisa di-collapse menjadi icon-only.
- Rightbar default hidden agar area file lebih lebar.

## Layout

Default memakai layout standalone milik package:

```php
'layout' => 'file-manager::layouts.app',
'content_section' => 'content',
'script_section' => 'scripts',
```

Untuk memakai layout admin yang sudah ada:

```php
'layout' => 'admin.layouts.app',
'content_section' => 'main',
'script_section' => 'customJs',
'load_vendor_assets' => false,
```

`load_vendor_assets` di-set `false` jika project sudah memuat Bootstrap CSS/JS dan Bootstrap Icons.

## Assets

Publish ulang aset setelah update package:

```bash
php artisan file-manager:assets --force
```

Publish view untuk kustomisasi:

```bash
php artisan file-manager:views
```

## Routes

Route didaftarkan otomatis. Konfigurasi:

```php
'routes' => true,
'route_prefix' => 'admin/file-manager',
'route_name' => 'admin.file-manager',
'middleware' => ['web', 'auth'],
'super_admin_middleware' => ['check.role:super_admin'],
'super_admin_attribute' => 'is_super_admin',
```

Sesuaikan `super_admin_middleware` dengan middleware role di project. Jangan biarkan kosong jika route hapus folder hanya boleh untuk super admin.

Semua view memakai `route_name` dari config.

## Security

- File public: disk `public`, URL `/storage/...`.
- File private: disk `file-manager-private`, tidak punya URL publik.
- Private hanya bisa diakses uploader dan super admin.
- Public → private diblokir jika file dipakai konten.
- Picker hanya menampilkan file public.

## Commands

```bash
php artisan file-manager:install
php artisan file-manager:assets --force
php artisan file-manager:views
php artisan file-manager:purge-trash
```

Schedule purge in `routes/console.php`:

```php
Schedule::command('file-manager:purge-trash')->daily();
```

## Browser smoke test

Browser smoke tests use a local-only test login route. Set a test account and token, then:

```bash
FM_BROWSER_TEST_TOKEN=local-browser-token \
FM_TEST_EMAIL=admin@example.test \
APP_URL=http://127.0.0.1:8000 \
npm run test:e2e
```

The test login route is only registered when `APP_ENV=local` and `FM_BROWSER_TEST_TOKEN` is set.

Uses Playwright with Microsoft Edge by default. Override with `PLAYWRIGHT_CHANNEL`.

## Build assets (maintainer)

Aset hasil build disimpan di `packages/file-manager/dist`:

```bash
cd packages/file-manager
npm install
npm run build
```

Atau dari root project:

```bash
node node_modules/vite/bin/vite.js build --config packages/file-manager/vite.config.js
```
