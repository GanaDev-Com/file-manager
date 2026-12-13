# Events

## Event Laravel

Package belum mengirim event Laravel. Tidak ada event seperti `FileUploaded`, `FileDeleted`, atau sejenisnya.

Kalau project butuh event setelah upload, hapus, atau rename, event tersebut harus ditambahkan di kode package atau di project yang memanggil route package.

## Event browser

Ada dua event browser yang bisa dipakai.

### 1. `change` pada input picker

Setelah file dipilih, input picker diisi URL dan event `change` dipicu.

```js
document.getElementById('thumbnail1').addEventListener('change', (event) => {
    const value = event.target.value;

    // Kosong kalau picker ditutup tanpa memilih.
    if (value === '') {
        return;
    }

    const urls = value.split(',');
    console.log(urls);
});
```

Sifat event:

| Properti | Nilai |
|---|---|
| nama | `change` |
| target | input picker |
| `bubbles` | `true` |

Karena `bubbles: true`, listener di `document` juga menerima event:

```js
document.addEventListener('change', (event) => {
    if (event.target.matches('[id^=thumbnail]')) {
        console.log(event.target.value);
    }
});
```

Tombol reset form tidak memicu event ini. Reset hanya mengembalikan nilai input dan preview ke kondisi awal.

### 2. `message` dari jendela picker

Jendela picker mengirim pesan ke halaman pembuka setelah user memilih file.

```js
window.addEventListener('message', (event) => {
    if (event.origin !== window.location.origin) {
        return;
    }

    const data = event.data || {};

    if (data.type !== 'file-manager:selected') {
        return;
    }

    console.log(data.target, data.holder, data.urls);
});
```

Isi pesan:

| Key | Tipe | Keterangan |
|---|---|---|
| `type` | string | selalu `file-manager:selected` |
| `target` | string | id input tujuan |
| `holder` | string | id elemen preview |
| `urls` | array string | URL file yang dipilih |

Asal pesan selalu sama dengan origin project. Pesan dari origin lain diabaikan oleh script picker bawaan.

### Pesan tidak terkirim

Pesan hanya dikirim kalau:

- halaman picker dibuka lewat `window.open`,
- halaman pembuka masih terbuka,
- pemilihan file tidak kosong.

Kalau picker dibuka lewat iframe, pesan tidak sampai ke halaman induk karena package memakai `window.opener`.

## Event CKEditor

Kalau halaman browse dibuka dengan parameter `CKEditorFuncNum` dan **tanpa** `picker=1`, package memanggil fungsi CKEditor langsung:

```js
window.opener.CKEDITOR.tools.callFunction(funcNum, url);
```

Ini bukan event DOM, tetapi callback yang disediakan CKEditor 4. Detailnya ada di [Integration](integration.md#4-wysiwyg-editor).

## Yang bukan API publik

`window.fmShell` dipakai oleh Alpine.js untuk menyimpan state halaman. Isinya bisa berubah kapan saja dan tidak dijamin stabil. Jangan bergantung pada objek ini.

## Ringkasan

| Event | Dari | Dipakai untuk |
|---|---|---|
| `change` | input picker | mengambil URL file setelah dipilih |
| `message` `file-manager:selected` | jendela picker | integrasi JavaScript khusus |
| CKEditor `callFunction` | jendela picker | CKEditor 4 |
