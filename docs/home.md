# Home

GanaDev File Manager adalah package Laravel untuk mengelola file dari halaman admin. Package ini menangani upload, penyimpanan, pengelolaan, dan pemilihan file, sehingga project tidak perlu menulis ulang logika tersebut.

Cocok dipakai untuk website desa, CMS, blog, atau panel admin yang butuh tempat menyimpan gambar dan dokumen.

## Konsep dasar

### Dua jenis penyimpanan

| Jenis | Disk Laravel | URL |
|---|---|---|
| Publik | `public` | `/storage/...` |
| Privat | `file-manager-private` | tidak ada URL publik |

File publik bisa diakses siapa saja yang punya URL. File privat hanya bisa dibuka lewat route package oleh pengunggah atau super admin.

Disk privat didaftarkan otomatis oleh package di `storage/app/file-manager-private`. Tidak perlu menambah konfigurasi di `config/filesystems.php`.

### Dua tabel

| Tabel | Isi |
|---|---|
| `file_manager_files` | data setiap file: path, nama, ukuran, visibilitas, status trash, pemilik |
| `file_manager_activities` | activity log, favorit, dan file terakhir dibuka |

Keduanya dibuat oleh satu migration di folder `database/migrations` package.

### Satu folder akar

Semua file berada di bawah `root` (default `files/shares`) di dalam disk. Folder di dalamnya dibuat lewat halaman file manager.

## Fitur unggulan

### Upload gambar otomatis dioptimalkan

Gambar JPG, PNG, WebP, dan BMP dikonversi ke WebP, diperkecil sesuai `max_width` dan `max_height`, lalu dibuatkan thumbnail. GIF dibiarkan apa adanya agar animasinya tidak hilang.

### File publik dan privat

Setiap file punya visibilitas. File publik muncul di picker. File privat tidak muncul di picker dan tidak bisa dibuka tanpa izin.

Visibilitas bisa diubah selama file belum dipakai konten.

### Picker untuk form

Ada tiga cara memakai picker:

1. komponen Blade `<x-file-manager::picker>` untuk form baru,
2. tombol standalone dengan atribut `data-fm-picker` untuk form yang sudah ada,
3. integrasi JavaScript untuk editor atau komponen khusus.

Picker membuka jendela popup, lalu mengirim URL file yang dipilih kembali ke halaman form.

### Editor teks

File dengan ekstensi tertentu (default: `txt`, `md`, `csv`, `json`, `xml`, `yml`, `yaml`, `php`, `js`, `css`, `html`, `sql`) bisa dibuka dan disimpan langsung dari browser.

Batas ukuran file yang bisa diedit diatur lewat `editable_max_kb`.

### Crop, rotate, dan replace

Gambar bisa dipotong, diputar, dan diganti tanpa mengubah path file. Replace bisa menimpa file asal atau menyimpan sebagai salinan.

Replace dan crop diblokir kalau file sedang dipakai konten, kecuali memilih simpan sebagai salinan.

### Tempat sampah

File yang dihapus dipindahkan ke trash, bukan langsung hilang. File bisa dipulihkan atau dihapus permanen. File trash yang lebih tua dari `trash_retention_days` dibersihkan oleh perintah `file-manager:purge-trash`.

### Activity log

Setiap aksi penting dicatat: upload, rename, pindah, salin, hapus, restore, dan replace. Log bisa dilihat di halaman Activity.

### Pemakaian disk

Halaman Disk menampilkan total file, jumlah per tipe, dan daftar file terbesar.

### Favorit dan pencarian

File bisa ditandai favorit. Daftar file bisa dicari, diurutkan, dan ditampilkan sebagai list atau grid.

## Alur kerja singkat

```
Upload  -> file masuk ke disk publik atau privat
        -> data dicatat di file_manager_files
        -> aktivitas dicatat di file_manager_activities

Pilih   -> picker membuka halaman browse (hanya file publik)
        -> user memilih file
        -> URL dikirim ke form lewat popup

Hapus   -> file dipindah ke trash
        -> bisa direstore
        -> bisa dihapus permanen
```

## Dokumentasi

| Dokumen | Isi |
|---|---|
| [Installation](installation.md) | requirement, instalasi lengkap, versi alpha |
| [Integration](integration.md) | picker, tombol standalone, JavaScript, WYSIWYG, embed |
| [Config](config.md) | semua key konfigurasi |
| [Customization](customization.md) | routes, views, translations |
| [Events](events.md) | event yang tersedia |
| [Upgrade](upgrade.md) | cara memperbarui package |
| [Contribution](contribution.md) | cara berkontribusi |
| [Security](security.md) | keamanan dan rekomendasi production |
