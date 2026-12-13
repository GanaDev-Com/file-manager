# Contribution

Panduan ini untuk yang ingin memperbaiki bug atau menambah fitur ke package.

## Menyiapkan lingkungan

1. Clone repository package.
2. Pasang dependency PHP lewat Composer di project Laravel yang memakai package ini.
3. Pasang dependency JavaScript:

```bash
npm install
```

4. Daftarkan package sebagai path repository di project percobaan:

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

Panduan pengembangan lengkap ada di [DEVELOPMENT.md](../DEVELOPMENT.md).

## Alur kerja

1. Buat branch baru dari `main`.

```bash
git checkout -b fix/nama-perbaikan
```

2. Kerjakan perubahan.
3. Jalankan test dan pemeriksaan kode.
4. Commit dengan pesan yang jelas.
5. Buka pull request.

## Standar kode

### PHP

- Ikuti gaya Laravel.
- Jalankan Pint sebelum commit:

```bash
vendor/bin/pint
```

- Jalankan PHPStan:

```bash
vendor/bin/phpstan analyse --no-progress --memory-limit=1G
```

- Gunakan type hint dan return type.
- Jangan menambah dependency baru tanpa alasan jelas.

### JavaScript dan CSS

- Sumber ada di `resources/js` dan `resources/css`.
- Setelah mengubah sumber, build ulang:

```bash
npm run build
```

- Jangan mengedit file di `dist` secara langsung.

### Migration

- Package memakai satu file migration berisi skema lengkap.
- Jangan menambah file migration baru selama package belum dirilis.
- Perubahan skema dilakukan dengan mengubah file migration yang ada.
- Setelah mengubah migration, uji instalasi baru di database kosong.

## Test

Test berada di project Laravel yang memakai package.

### Test default

```bash
php artisan test
```

### Test integrasi

```bash
vendor/bin/phpunit --configuration phpunit.integration.xml
```

### Browser test

```bash
npm run test:e2e
```

Butuh variabel:

```bash
FM_BROWSER_TEST_TOKEN=local-browser-token
FM_TEST_EMAIL=admin@example.test
APP_URL=http://127.0.0.1:8000
```

## Checklist pull request

- [ ] Perubahan dijelaskan dengan singkat
- [ ] PHP memakai type hint
- [ ] `vendor/bin/pint` lulus
- [ ] `vendor/bin/phpstan analyse` tanpa error
- [ ] Test default lulus
- [ ] Test integrasi lulus
- [ ] Aset sudah di-build ulang kalau JS/CSS berubah
- [ ] Dokumentasi diperbarui kalau ada config, route, atau perilaku baru
- [ ] Tidak mengubah file migration lama setelah package dirilis

## Melaporkan bug

Sertakan:

- versi PHP dan Laravel,
- versi package,
- langkah untuk mereproduksi,
- hasil yang diharapkan dan hasil sebenarnya,
- isi log error bila ada.

Jangan menyertakan isi file privat, password, atau token.

## Menambah fitur

1. Jelaskan kasus pemakaian.
2. Cek apakah fitur bisa memakai config yang sudah ada.
3. Tambah test.
4. Perbarui dokumentasi di `DOCS/`.
5. Perbarui `README.md` kalau fitur termasuk unggulan.
