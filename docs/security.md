# Security

Dokumen ini menjelaskan kontrol keamanan yang sudah ada di package dan hal yang perlu Anda atur sendiri di project.

## Ringkasan kontrol

| Kontrol | Lokasi |
|---|---|
| Middleware route | `config/file-manager.php` |
| Hak akses per file | `FileAccessService` |
| Pemisahan file publik dan privat | dua disk terpisah |
| Pencegahan path traversal | `MediaStorageService` |
| Sanitasi nama file | `FileName` |
| Whitelist ekstensi upload | `allowed_extensions` |
| Batas ukuran upload | `max_upload_kb` |
| Batas file yang bisa diedit | `editable_extensions`, `editable_max_kb` |
| Proteksi file yang dipakai konten | `MediaUsageResolver` |
| Picker hanya file publik | `includePrivate: false` |

## Akses halaman

Semua route memakai middleware dari config:

```php
'middleware' => ['web', 'auth'],
```

- `web` memberi proteksi CSRF untuk POST, PATCH, dan DELETE.
- `auth` memastikan hanya user login yang bisa masuk.

Jangan menghapus `web` dari daftar middleware. Tanpa `web`, form upload dan hapus kehilangan proteksi CSRF.

Tambahkan middleware role project:

```php
'middleware' => ['web', 'auth', 'check.role:super_admin|admin'],
```

## Hak akses per file

Setiap aksi dicek lewat `FileAccessService`.

| Aksi | Aturan |
|---|---|
| Lihat file publik | semua user yang lolos middleware |
| Lihat file privat | pengunggah atau super admin |
| Download dan preview | mengikuti aturan lihat |
| Rename, pindah, salin, hapus, replace | pengunggah atau super admin |
| Ubah visibilitas | pengunggah atau super admin |
| Hapus folder | middleware `super_admin_middleware` |

Super admin ditentukan oleh kolom `super_admin_attribute` (default `is_super_admin`).

Kalau file tidak punya pemilik (`uploaded_by` kosong), hanya super admin yang bisa mengelola.

## File publik dan privat

| Jenis | Disk | URL | Akses |
|---|---|---|---|
| Publik | `public` | `/storage/...` | siapa saja yang punya URL |
| Privat | `file-manager-private` | tidak ada | lewat route, dicek `canView` |

Disk privat memakai konfigurasi:

```php
'serve' => false,
```

Artinya file tidak disajikan langsung oleh filesystem Laravel. File privat hanya keluar lewat route `preview` dan `download` yang memeriksa hak akses.

Respons preview memakai header:

```
Cache-Control: private, no-store
X-Content-Type-Options: nosniff
```

`no-store` mencegah file privat tersimpan di cache browser atau proxy.

## Pencegahan path traversal

Input path dan folder dinormalisasi sebelum dipakai:

- folder yang mengandung `..` ditolak,
- path yang mengandung `..` ditolak,
- nama file diambil dengan `basename` setelah garis miring diseragamkan.

Tujuannya mencegah permintaan seperti `../../.env`.

## Sanitasi nama file

`FileName::normalizeBase()`:

- mengganti karakter `<>:"/\|?*` dan karakter kontrol,
- mengganti spasi dengan tanda hubung bila `filename_hyphenate` aktif,
- memotong nama yang terlalu panjang,
- menolak nama `.` dan `..`,
- memberi awalan `_` pada nama khusus Windows seperti `CON`, `PRN`, `AUX`, `NUL`, `COM1`, dan `LPT1`.

## Upload

| Pemeriksaan | Keterangan |
|---|---|
| Ukuran | dibatasi `max_upload_kb` |
| Ekstensi | harus ada di `allowed_extensions` |
| Gambar | dikenali dari MIME, dikonversi ulang, lalu disimpan sebagai WebP atau GIF |

File gambar dikonversi ulang, sehingga isi asli tidak disimpan mentah.

## Editor teks

- Hanya file dengan ekstensi di `editable_extensions` yang bisa dibuka.
- Ukuran dibatasi `editable_max_kb`.
- File di luar daftar tidak menampilkan tombol Edit.

## File yang dipakai konten

Kalau `usage_resolver` diisi, package memanggil `isUsed()` sebelum:

- menghapus file,
- mengganti file (replace),
- mengubah visibilitas.

File yang masih dipakai ditolak. Pengguna tetap bisa memilih "Simpan sebagai salinan" saat replace.

## Picker

Halaman picker memanggil daftar file dengan:

```php
includePrivate: false
```

File privat tidak pernah muncul di picker, meskipun user adalah pengunggahnya.

## Yang perlu Anda atur sendiri

### 1. Hati-hati dengan ekstensi berbahaya

Default `allowed_extensions` berisi:

```
php, js, css, html, sql
```

File tersebut disimpan di disk `public`, yang bisa diakses lewat `/storage/...`.

Risiko:

- Kalau web server dikonfigurasi mengeksekusi `.php` di semua folder, file `.php` yang diunggah bisa dijalankan.
- File `.html` atau `.js` yang dibuka lewat preview bisa dijalankan browser pada origin yang sama.

Rekomendasi:

- Hapus `php`, `html`, dan `js` dari `allowed_extensions` kalau tidak benar-benar dibutuhkan.
- Pastikan web server tidak mengeksekusi PHP di folder `storage` dan `public/storage`.
- Atau simpan dokumen seperti itu sebagai file privat.

Contoh pembatasan:

```php
'allowed_extensions' => [
    'jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp',
    'pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx',
    'txt', 'csv', 'zip',
],
```

### 2. Batasi ukuran upload

Sesuaikan `max_upload_kb` dengan batas `upload_max_filesize` dan `post_max_size` di PHP. Kalau batas PHP lebih kecil, upload akan gagal sebelum sampai ke package.

### 3. Gunakan HTTPS

URL file publik dan halaman admin sebaiknya hanya lewat HTTPS.

### 4. Batasi akses storage publik

Folder `public/storage` adalah symlink ke `storage/app/public`. Pastikan hanya file yang memang publik yang disimpan di sana. File privat sudah otomatis berada di disk terpisah.

### 5. Cadangkan database dan storage

File manager menyimpan data di dua tempat:

- tabel `file_manager_files` dan `file_manager_activities`,
- folder `storage/app/public` dan `storage/app/file-manager-private`.

Keduanya harus dicadangkan bersama. Memulihkan database tanpa file, atau sebaliknya, akan membuat data tidak konsisten.

### 6. Jangan tampilkan pesan error mentah di production

Set `APP_DEBUG=false` di production agar pesan exception tidak terbaca pengguna.

### 7. Periksa middleware super admin

Kalau `super_admin_middleware` kosong, route hapus folder hanya dilindungi middleware utama. Pastikan middleware utama sudah membatasi user yang berhak.

### 8. Lindungi config

`config/file-manager.php` berisi nama disk dan aturan akses. Jangan membagikan isi config atau file `.env` ke publik.

## Batasan yang perlu diketahui

- Package tidak menyediakan rate limit khusus untuk upload. Tambahkan `throttle` di middleware kalau perlu.
- Package tidak memindai isi file (antivirus). Kalau menerima file dari publik, tambahkan pemeriksaan sendiri.
- Package tidak menandatangani URL file privat. Akses selalu lewat session login.
