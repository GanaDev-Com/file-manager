<?php

/*
|--------------------------------------------------------------------------
| GanaDev File Manager
|--------------------------------------------------------------------------
|
| Semua pengaturan package ada di file ini. Setelah menjalankan
| `php artisan file-manager:install`, file ini disalin ke config/file-manager.php
| di project Anda dan boleh diubah bebas.
|
| Nilai yang tertulis di sini adalah nilai default. Jangan mengubah file ini
| di dalam folder package kalau hanya ingin menyesuaikan project, karena
| perubahan akan hilang saat package di-update.
|
*/

return [
    /*
    |--------------------------------------------------------------------------
    | Storage
    |--------------------------------------------------------------------------
    |
    | private_disk : nama disk Laravel untuk file privat. Disk ini didaftarkan
    |                otomatis oleh package dan tidak perlu ada di config/filesystems.php.
    |                Lokasinya storage/app/file-manager-private.
    |
    | root         : folder awal di dalam disk. Semua file dan folder manager
    |                berada di bawah folder ini.
    |
    | disk         : disediakan untuk kompatibilitas konfigurasi. File publik
    |                saat ini selalu memakai disk "public".
    |
    */

    'disk' => 'public',
    'private_disk' => 'file-manager-private',
    'root' => 'files/shares',

    /*
    |--------------------------------------------------------------------------
    | Pagination dan daftar file
    |--------------------------------------------------------------------------
    |
    | per_page         : jumlah file per halaman di halaman utama. Pilihan yang
    |                    diterima: 25, 50, 100.
    |
    | picker_per_page  : jumlah file per halaman di jendela picker.
    |
    | largest_files_limit : jumlah file yang ditampilkan di daftar "Berkas
    |                    terbesar" pada halaman pemakaian disk.
    |
    */

    'per_page' => 25,
    'picker_per_page' => 40,
    'largest_files_limit' => 20,

    /*
    |--------------------------------------------------------------------------
    | Nama file
    |--------------------------------------------------------------------------
    |
    | filename_hyphenate     : true  -> spasi diganti tanda hubung.
    |                          false -> spasi dibiarkan.
    |                          Berlaku untuk upload, rename, compress, dan restore.
    |
    | filename_max_length    : panjang maksimal nama dasar file (tanpa ekstensi).
    |                          Minimal 16. Kelebihan dipotong.
    |
    | filename_preview_start : jumlah karakter awal yang ditampilkan di daftar.
    | filename_preview_end   : jumlah karakter akhir sebelum ekstensi.
    |                          Dipakai untuk mempersingkat nama panjang di UI.
    |
    | duplicate_upload       : number  -> file baru diberi akhiran angka (nama-1.jpg).
    |                          replace -> file lama ditimpa.
    |                          Mode replace ditolak kalau file sedang dipakai konten.
    |
    | restore_collision      : replace -> file dengan nama sama ditimpa saat restore.
    |                          suffix  -> file hasil restore diberi akhiran angka.
    |
    */

    'filename_hyphenate' => true,
    'filename_max_length' => 180,
    'filename_preview_start' => 6,
    'filename_preview_end' => 4,
    'duplicate_upload' => 'number',
    'restore_collision' => 'replace',

    /*
    |--------------------------------------------------------------------------
    | Upload dan validasi
    |--------------------------------------------------------------------------
    |
    | max_upload_kb        : batas ukuran upload dalam kilobyte. Default 51200
    |                        (50 MB). Berlaku juga untuk replace file.
    |
    | allowed_extensions   : daftar ekstensi yang boleh diunggah. File dengan
    |                        ekstensi lain ditolak.
    |
    | image_extensions     : ekstensi yang dianggap gambar. File gambar
    |                        dikonversi ke WebP dan dibuatkan thumbnail.
    |
    */

    'max_upload_kb' => 51200,
    'allowed_extensions' => [
        'jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp',
        'pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx',
        'txt', 'md', 'csv', 'json', 'xml', 'yml', 'yaml',
        'zip', 'rar', '7z', 'mp4', 'webm', 'mp3', 'wav',
        'php', 'js', 'css', 'html', 'sql',
    ],
    'image_extensions' => ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp'],

    /*
    |--------------------------------------------------------------------------
    | Pemrosesan gambar
    |--------------------------------------------------------------------------
    |
    | image_driver : gd atau imagick. Harus sesuai ekstensi PHP yang aktif.
    |
    | format       : format hasil konversi gambar. Default webp.
    |                Nilai lain yang didukung: jpg, png, avif, gif.
    |                GIF tidak dikonversi agar animasinya tidak hilang.
    |
    | quality      : kualitas hasil konversi, 0-100.
    |
    | max_width    : lebar maksimal gambar setelah dikonversi.
    | max_height   : tinggi maksimal gambar setelah dikonversi.
    |                Gambar yang lebih besar diperkecil, yang lebih kecil
    |                dibiarkan.
    |
    | thumb_folder : nama folder thumbnail di dalam folder file.
    |
    */

    'image_driver' => 'gd',
    'format' => 'webp',
    'quality' => 82,
    'max_width' => 1920,
    'max_height' => 1920,
    'thumb_folder' => 'thumbs',

    /*
    |--------------------------------------------------------------------------
    | Editor teks
    |--------------------------------------------------------------------------
    |
    | editable_extensions : ekstensi yang bisa dibuka di editor teks.
    | editable_max_kb     : batas ukuran file yang bisa dibuka di editor.
    |
    | Hanya file dengan ekstensi di daftar ini yang menampilkan tombol Edit.
    |
    */

    'editable_extensions' => [
        'txt', 'md', 'csv', 'json', 'xml', 'yml', 'yaml',
        'php', 'js', 'css', 'html', 'sql',
    ],
    'editable_max_kb' => 2048,

    /*
    |--------------------------------------------------------------------------
    | Trash
    |--------------------------------------------------------------------------
    |
    | trash_retention_days : umur file di trash sebelum dihapus permanen oleh
    |                        perintah `file-manager:purge-trash`.
    |
    */

    'trash_retention_days' => 30,

    /*
    |--------------------------------------------------------------------------
    | Pengguna dan akses
    |--------------------------------------------------------------------------
    |
    | user_model          : model user yang dipakai relasi. null berarti
    |                       memakai model dari config/auth.php.
    |
    | usage_resolver      : class yang mengimplementasikan
    |                       Ganadev\FileManager\Contracts\MediaUsageResolver.
    |                       Dipakai untuk panel "Dipakai di" dan untuk memblokir
    |                       hapus/replace file yang masih dipakai konten.
    |                       null berarti semua file dianggap tidak dipakai.
    |
    | super_admin_attribute : nama kolom boolean di tabel users yang menandai
    |                       super admin.
    |
    */

    'user_model' => null,
    'usage_resolver' => null,
    'super_admin_attribute' => 'is_super_admin',

    /*
    |--------------------------------------------------------------------------
    | Routes
    |--------------------------------------------------------------------------
    |
    | routes                : true untuk mendaftarkan route package.
    | route_prefix          : URL halaman file manager.
    | route_name            : prefix nama route.
    | middleware            : middleware untuk semua route package.
    | super_admin_middleware: middleware tambahan untuk route khusus super admin
    |                         (hapus folder). Kosongkan kalau tidak ada.
    |
    | Semua view memakai route_name dari config ini.
    |
    */

    'routes' => true,
    'route_prefix' => 'admin/file-manager',
    'route_name' => 'admin.file-manager',
    'middleware' => ['web', 'auth'],
    'super_admin_middleware' => [],

    /*
    |--------------------------------------------------------------------------
    | Layout
    |--------------------------------------------------------------------------
    |
    | layout          : view layout yang membungkus halaman file manager.
    | content_section : nama @section tempat isi halaman.
    | script_section  : nama @section tempat script halaman.
    |
    | Default memakai layout standalone milik package. Kalau project punya
    | layout admin sendiri, ganti ke layout tersebut dan sesuaikan nama section.
    |
    */

    'layout' => 'file-manager::layouts.app',
    'content_section' => 'content',
    'script_section' => 'scripts',

    /*
    |--------------------------------------------------------------------------
    | Aset
    |--------------------------------------------------------------------------
    |
    | asset_path         : folder publik tempat CSS/JS hasil publish.
    | asset_version      : versi aset kalau file hasil publish tidak ditemukan.
    |                      Kalau file ada, package memakai waktu modifikasi file.
    | load_vendor_assets : true  -> package memuat Bootstrap CSS/JS dan ikon.
    |                      false -> project sudah memuatnya sendiri.
    |
    */

    'asset_path' => 'vendor/file-manager',
    'asset_version' => '1.0.0',
    'load_vendor_assets' => true,
];
