# Panduan Pengembangan

Dokumen ini untuk orang yang mengubah isi package, bukan untuk yang memasangnya. Untuk instalasi, baca `README.md`.

Dokumentasi pengguna ada di folder [`DOCS/`](DOCS/home.md).

## Lokasi package

Package ini dikembangkan di luar project Laravel, lalu dipakai project lewat path repository.

Contoh di mesin pengembangan:

```
Package : E:\laragon\www\package\ganadev-file-manager
Project : E:\laragon\www\laravel\dukuh-karangasem.desa.id
```

Di `composer.json` project:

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

Setelah mengubah kode PHP, tidak perlu menjalankan apa pun. Composer memakai symlink, jadi perubahan langsung terbaca.

Setelah mengubah CSS/JS atau migration, ikuti langkah di bawah.

## Build aset

```bash
cd E:\laragon\www\package\ganadev-file-manager
npm install
npm run build
```

Hasil build masuk ke folder `dist/`. Folder ini ikut disimpan di Git karena dipakai saat publish aset.

Setelah build, publish ke project:

```bash
cd E:\laragon\www\laravel\dukuh-karangasem.desa.id
php artisan file-manager:assets --force
```

Tanpa langkah ini, browser masih memakai aset lama di `public/vendor/file-manager`.

## Migration

Package hanya punya satu file migration:

```
database/migrations/2026_12_12_060000_create_file_manager_tables.php
```

File ini membuat dua tabel sekaligus:

- `file_manager_files`
- `file_manager_activities`

Migration diawali pengecekan:

```php
if (Schema::hasTable('file_manager_files')) {
    return;
}
```

Tujuannya agar instalasi lama yang tabelnya sudah ada tidak error saat `php artisan migrate`.

Aturan saat menambah kolom:

1. Ubah file migration yang ada, jangan menambah file migration baru.
2. Setelah mengubah, jalankan pada database bersih untuk memastikan skema terbentuk benar.
3. Untuk database yang sudah terpakai, tambahkan kolomnya secara manual atau lewat query terpisah.

Menambah file migration baru akan membuat folder migration berisi lebih dari satu file dan melanggar aturan satu skema di atas.

## Test

Test berada di project, bukan di package.

### Test default

```bash
cd E:\laragon\www\laravel\dukuh-karangasem.desa.id
php artisan test
```

### Test integrasi (PostgreSQL)

Siapkan database test, lalu:

```bash
set DB_DATABASE=db_dukuh_karangasem_test
vendor\bin\phpunit --configuration phpunit.integration.xml
```

Test integrasi memakai `RefreshDatabase`, jadi skema dibuat ulang dari migration package. Ini sekaligus menguji instalasi baru.

### Browser test

Butuh server lokal dan user test.

```bash
php artisan serve
```

Di terminal lain:

```bash
set FM_BROWSER_TEST_TOKEN=local-browser-token
set FM_TEST_EMAIL=browser-test@example.test
set APP_URL=http://127.0.0.1:8000
npm run test:e2e
```

Route login test hanya aktif kalau:

- `APP_ENV=local`,
- `FM_BROWSER_TEST_TOKEN` diisi,
- email di `FM_TEST_EMAIL` ada di tabel `users`.

Jangan aktifkan route ini di production.

### PHPStan dan Pint

```bash
vendor\bin\phpstan analyse --no-progress --memory-limit=1G
vendor\bin\pint
```

## Struktur `src/`

| Folder | Isi |
|---|---|
| `Console/Commands` | perintah artisan |
| `Contracts` | interface `MediaUsageResolver` |
| `Http/Controllers` | controller route |
| `Http/Interfaces` | interface use case |
| `Http/UseCases` | logika permintaan halaman |
| `Models` | model `FileManagerFile`, `FileManagerActivity` |
| `Services` | akses file, storage, gambar, trash, audit, disk |
| `Support` | helper aset dan nama file |
| `View/Components` | komponen `Picker` |

## Alur menambah fitur

1. Tambah route di `routes/web.php`.
2. Tambah method di `FileManagerController`.
3. Tambah method di `FileManagerUseCase`.
4. Taruh logika file di salah satu service (`MediaStorageService`, `TrashService`, dan seterusnya).
5. Tambah UI di `resources/views/pages/`.
6. Tambah perilaku di `resources/js/file-manager.js`.
7. Build aset dan publish.
8. Tambah test di project.

## Menambah config

1. Tambah key di `config/file-manager.php`.
2. Baca nilainya dengan `config('file-manager.nama_key')`.
3. Tulis di `README.md` kalau key tersebut perlu diubah pengguna.

## Sebelum rilis

1. `npm run build`
2. `php artisan file-manager:assets --force`
3. `php artisan view:cache`
4. `php artisan test`
5. test integrasi
6. browser test
7. Pint dan PHPStan
8. commit di repo package
9. buat tag versi, misalnya `v1.0.0`
