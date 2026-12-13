# Integration

Ada beberapa cara memakai file manager di project:

1. komponen Blade,
2. tombol standalone,
3. integrasi JavaScript,
4. integrasi editor WYSIWYG,
5. embed halaman file manager.

Semua cara picker memakai mekanisme yang sama: halaman form membuka jendela popup, user memilih file, lalu URL file dikirim kembali ke halaman form.

## Cara kerja picker

```
Halaman form
    |
    | window.open(browse?picker=1&target=...&holder=...)
    v
Halaman browse (hanya file publik)
    |
    | user memilih file, klik "Pilih"
    | window.opener.postMessage({ type: 'file-manager:selected', ... })
    v
Halaman form menerima pesan, mengisi input, memicu event change
```

Halaman picker hanya menampilkan file publik. File privat tidak pernah muncul.

## 1. Komponen Blade

Cara paling sederhana untuk form baru.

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

Komponen otomatis memuat `@fileManagerPickerScripts` satu kali per halaman.

## 2. Standalone Button

Dipakai kalau form sudah punya input sendiri dan hanya butuh tombol pemilih.

Pertama, muat script picker sekali di halaman:

```blade
@fileManagerPickerScripts
```

Lalu tambahkan tombol dan input:

```blade
<button type="button"
    data-fm-picker
    data-input="thumbnail1"
    data-holder="holder1"
    data-multiple="0"
    data-extensions="jpg,jpeg,png,webp"
    data-max="1">
    Pilih gambar
</button>

<input id="thumbnail1" name="image" readonly>
<div id="holder1"></div>
```

### Atribut tombol

| Atribut | Wajib | Keterangan |
|---|---|---|
| `data-fm-picker` | ya | penanda tombol picker |
| `data-input` | ya | id input yang diisi |
| `data-holder` | ya | id elemen preview |
| `data-multiple` | tidak | `1` atau `true` untuk banyak file |
| `data-extensions` | tidak | daftar ekstensi dipisah koma |
| `data-max` | tidak | jumlah maksimal file |

### Markup lama

Markup `lfm` tetap didukung untuk form yang sudah ada:

```blade
@fileManagerPickerScripts

<a id="lfm1" data-input="thumbnail1" class="btn btn-primary">Choose</a>
<input id="thumbnail1" name="image">
<div id="holder1"></div>
```

Tombol dengan id berawalan `lfm` otomatis terhubung ke `thumbnail{n}` dan `holder{n}`. Atribut `data-input`, `data-holder`, `data-multiple`, `data-extensions`, dan `data-accept` tetap bisa dipakai untuk menimpa perilaku default.

## 3. JavaScript Integration

### Event yang dipicu setelah memilih file

Setelah file dipilih, nilai input diisi URL (dipisah koma kalau banyak) dan event `change` dipicu:

```js
document.getElementById('thumbnail1').addEventListener('change', (event) => {
    const value = event.target.value;

    if (value === '') {
        return;
    }

    const urls = value.split(',');
    console.log(urls);
});
```

Event berjalan dengan `bubbles: true`, jadi listener di `document` juga bisa menangkapnya.

### Mendengarkan pesan picker sendiri

Kalau ingin menangani hasil pilihan tanpa input, dengarkan `message`:

```js
window.addEventListener('message', (event) => {
    if (event.origin !== window.location.origin) {
        return;
    }

    const data = event.data || {};

    if (data.type !== 'file-manager:selected') {
        return;
    }

    // data.target : id input
    // data.holder : id preview
    // data.urls   : array URL file
    console.log(data.urls);
});
```

### Membuka picker manual

```js
const url = new URL('{{ route('admin.file-manager.browse') }}', window.location.origin);

url.searchParams.set('picker', '1');
url.searchParams.set('multiple', '0');
url.searchParams.set('target', 'thumbnail1');
url.searchParams.set('holder', 'holder1');
url.searchParams.set('type', 'Images');
url.searchParams.set('extensions', 'jpg,jpeg,png,webp');
url.searchParams.set('max', '1');

window.open(url.toString(), 'file-manager-picker', 'width=1100,height=760');
```

### Parameter URL browse

| Parameter | Keterangan |
|---|---|
| `picker` | `1` untuk mode pilih. Tanpa ini halaman menjadi halaman browse biasa. |
| `multiple` | `1` untuk banyak file |
| `target` | id input tujuan |
| `holder` | id elemen preview |
| `type` | `Images` atau `Files` |
| `extensions` | daftar ekstensi dipisah koma |
| `max` | jumlah maksimal file |
| `folder` | folder awal |
| `q` | kata kunci pencarian |
| `picker_page` | nomor halaman |
| `CKEditorFuncNum` | khusus integrasi CKEditor |

### Konfigurasi global

Script picker membaca `window.FileManagerPickerConfig`, yang diisi otomatis oleh `@fileManagerPickerScripts`:

```js
window.FileManagerPickerConfig = {
    browseUrl: '{{ route('admin.file-manager.browse') }}',
};
```

Kalau ingin memakai URL lain, set sendiri sebelum `picker.js` dimuat.

## 4. WYSIWYG Editor

### CKEditor 4

Package mendukung protokol CKEditor 4. Daftarkan URL browse pada editor:

```js
CKEDITOR.replace('content', {
    filebrowserBrowseUrl: '{{ route('admin.file-manager.browse', ['type' => 'Images']) }}',
    filebrowserImageBrowseUrl: '{{ route('admin.file-manager.browse', ['type' => 'Images']) }}',
});
```

CKEditor menambahkan parameter `CKEditorFuncNum` secara otomatis. Setelah user memilih file, package memanggil:

```js
window.opener.CKEDITOR.tools.callFunction(funcNum, url);
```

Sehingga URL langsung masuk ke editor tanpa kode tambahan.

Catatan:

- Protokol ini milik CKEditor 4.
- Kalau halaman browse dibuka dengan `picker=1`, package memakai `postMessage`, bukan protokol CKEditor.

### Editor lain

Untuk editor yang tidak memakai protokol CKEditor (misalnya TinyMCE atau CKEditor 5), integrasi dilakukan di sisi project:

1. tampilkan tombol picker di dekat editor,
2. dengarkan event `change` pada input picker,
3. sisipkan URL ke editor lewat API editor tersebut.

Contoh pola umum:

```html
<textarea id="content"></textarea>

<x-file-manager::picker name="content_image" id="content-image" buttonLabel="Sisipkan gambar" />

<script>
const pickerInput = document.getElementById('content-image-input');

pickerInput.addEventListener('change', (event) => {
    const url = event.target.value;

    if (!url) {
        return;
    }

    // Ganti baris ini dengan API editor yang dipakai project.
    const editor = document.getElementById('content');
    editor.value += `\n<img src="${url}" alt="">`;
});
</script>
```

Bagian editor di atas adalah kode project, bukan bagian dari package. Nama API editor berbeda-beda, jadi sesuaikan sendiri.

## 5. Embed File Manager

Halaman file manager bisa ditampilkan di dalam iframe:

```html
<iframe
    src="{{ route('admin.file-manager.index') }}"
    style="width: 100%; height: 800px; border: 0;"
    title="File Manager">
</iframe>
```

Yang perlu diketahui:

- Iframe memakai session login yang sama karena satu origin.
- Navigasi di dalam file manager berjalan normal.
- Tombol picker di dalam iframe tidak bisa mengirim hasil ke halaman induk, karena package mengirim pesan lewat `window.opener`, bukan `window.parent`.
- Kalau project mengirim header `X-Frame-Options: DENY` atau CSP `frame-ancestors`, iframe akan diblokir.

Untuk memilih file dari halaman lain, gunakan popup picker, bukan iframe.

## Ringkasan pilihan

| Kebutuhan | Cara |
|---|---|
| form baru | komponen Blade |
| form lama dengan input sendiri | standalone button |
| kontrol penuh | JavaScript integration |
| CKEditor 4 | `filebrowserBrowseUrl` |
| editor lain | picker + event `change` |
| hanya melihat file manager di halaman lain | iframe |
