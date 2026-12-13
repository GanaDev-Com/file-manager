@php
    $funcNum = request()->query('CKEditorFuncNum');
    $type = $type ?? request()->query('type', 'Images');
    $extensions = $extensions ?? config('file-manager.image_extensions', []);
    $extensionsParam = implode(',', $extensions);
    $picker = request()->boolean('picker');
    $multiple = request()->boolean('multiple');
    $target = request()->query('target');
    $holder = request()->query('holder');
    $max = request()->integer('max');
    $max = $max > 0 ? $max : null;
@endphp
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pilih File</title>
    @fileManagerVendorStyles
    <style>
        body {
            padding: 1rem;
            background: #f8f9fa;
        }

        body.picker-multiple {
            padding-bottom: 120px;
        }

        .picker-header {
            position: sticky;
            top: 0;
            z-index: 20;
            margin: -.25rem 0 .75rem;
            padding: .5rem 0;
            background: #f8f9fa;
            border-bottom: 1px solid #e2e6ef;
        }

        .picker-hint {
            font-size: .82rem;
        }

        .picker-pager-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: .65rem;
            margin-top: .55rem;
            padding-top: .55rem;
            border-top: 1px solid #e2e6ef;
            font-size: .78rem;
        }

        .picker-pager-label {
            color: #6b7488;
        }

        .picker-pager {
            margin-left: auto;
        }

        .media-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
            gap: .75rem;
        }

        .media-item {
            cursor: pointer;
            border: 2px solid transparent;
            border-radius: .5rem;
            overflow: hidden;
            background: #fff;
            position: relative;
        }

        .media-item:hover,
        .media-item.selected {
            border-color: #435ebe;
        }

        .media-item:focus-visible {
            outline: 3px solid rgba(67, 94, 190, .35);
            outline-offset: 2px;
        }

        .media-item img {
            width: 100%;
            height: 120px;
            object-fit: cover;
        }

        .media-check {
            position: absolute;
            top: .35rem;
            left: .35rem;
            z-index: 2;
        }

        .media-order {
            position: absolute;
            top: .35rem;
            right: .35rem;
            z-index: 2;
            display: none;
            align-items: center;
            justify-content: center;
            min-width: 24px;
            height: 24px;
            padding: 0 .35rem;
            border-radius: 999px;
            background: #435ebe;
            color: #fff;
            font-size: .75rem;
            font-weight: 700;
            box-shadow: 0 2px 8px rgba(31, 42, 68, .25);
        }

        .media-item.selected .media-order {
            display: inline-flex;
        }

        .media-file-icon {
            display: flex;
            align-items: center;
            justify-content: center;
            height: 120px;
            background: #eef1fb;
            color: #435ebe;
            font-size: 2rem;
        }

        .picker-actionbar {
            position: fixed;
            right: 0;
            bottom: 0;
            left: 0;
            z-index: 30;
            padding: .65rem 1rem calc(.65rem + env(safe-area-inset-bottom));
            background: #fff;
            border-top: 1px solid #e2e6ef;
            box-shadow: 0 -10px 30px rgba(31, 42, 68, .14);
        }

        .picker-actionbar-inner {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: .75rem;
            max-width: 1200px;
            margin: 0 auto;
        }

        .picker-selection-summary {
            display: flex;
            flex-direction: column;
            gap: .25rem;
            min-width: 0;
            font-size: .88rem;
        }

        .picker-selected-order {
            display: flex;
            gap: .3rem;
            max-width: 100%;
            overflow-x: auto;
            padding-bottom: .1rem;
            white-space: nowrap;
        }

        .picker-order-chip {
            display: inline-flex;
            align-items: center;
            max-width: 220px;
            padding: .15rem .45rem;
            border-radius: 999px;
            background: #eef1fb;
            color: #34499a;
            font-size: .72rem;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .picker-actionbar-actions {
            display: flex;
            flex-wrap: wrap;
            gap: .4rem;
        }

        @media (max-width: 575.98px) {
            body.picker-multiple {
                padding-bottom: 160px;
            }

            .picker-header form {
                width: 100%;
            }

            .picker-header form input[type="search"] {
                flex: 1;
                min-width: 0;
            }

            .picker-pager-row {
                flex-wrap: wrap;
            }

            .picker-actionbar-inner {
                align-items: stretch;
                flex-direction: column;
            }

            .picker-actionbar-actions {
                justify-content: stretch;
            }

            .picker-actionbar-actions .btn {
                flex: 1;
            }
        }
    </style>
</head>

<body class="{{ $picker && $multiple ? 'picker-multiple' : '' }}">
    <div class="picker-header">
        <div class="d-flex flex-wrap gap-2 align-items-center justify-content-between">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0">
                    @foreach ($breadcrumbs as $crumb)
                        <li class="breadcrumb-item"><a
                                href="{{ route($fmRouteName.'.browse', ['folder' => $crumb['path'], 'type' => $type, 'extensions' => $extensionsParam, 'picker' => $picker ? 1 : null, 'multiple' => $multiple ? 1 : null, 'target' => $target, 'holder' => $holder, 'max' => $max, 'CKEditorFuncNum' => $funcNum]) }}">{{ $crumb['label'] }}</a>
                        </li>
                    @endforeach
                </ol>
            </nav>

            <form method="GET" action="{{ route($fmRouteName.'.browse') }}" class="d-flex">
                <input type="hidden" name="folder" value="{{ $folder }}">
                <input type="hidden" name="type" value="{{ $type }}">
                <input type="hidden" name="extensions" value="{{ $extensionsParam }}">
                @if ($funcNum)
                    <input type="hidden" name="CKEditorFuncNum" value="{{ $funcNum }}">
                @endif
                @if ($picker)
                    <input type="hidden" name="picker" value="1">
                    <input type="hidden" name="multiple" value="{{ $multiple ? 1 : 0 }}">
                    <input type="hidden" name="target" value="{{ $target }}">
                    <input type="hidden" name="holder" value="{{ $holder }}">
                    @if ($max)
                        <input type="hidden" name="max" value="{{ $max }}">
                    @endif
                @endif
                <input type="search" name="q" value="{{ $search }}" class="form-control form-control-sm"
                    placeholder="Cari file...">
                <button type="submit" class="btn btn-sm btn-outline-secondary ms-1">Cari</button>
            </form>
        </div>

        @if ($files->hasPages())
            <div class="picker-pager-row">
                <span class="picker-pager-label d-none d-sm-inline">{{ $files->perPage() }} file per halaman</span>
                <div class="picker-pager">
                    {{ $files->onEachSide(1)->links('file-manager::components.pagination-compact') }}
                </div>
            </div>
        @endif
    </div>

    <div class="alert alert-light border py-2 picker-hint">
        Hanya file <strong>public</strong> dengan tipe
        <strong>{{ strtoupper(str_replace(',', ', ', $extensionsParam)) }}</strong> yang ditampilkan.
        @if ($multiple)
            <span class="text-muted">Klik file untuk memilih. Nomor menunjukkan urutan pilihan.</span>
        @endif
    </div>

    @if (! empty($folders))
        <div class="d-flex flex-wrap gap-2 mb-3">
            @foreach ($folders as $subFolder)
                <a class="badge bg-white text-dark border"
                    href="{{ route($fmRouteName.'.browse', ['folder' => $folder.'/'.$subFolder, 'type' => $type, 'extensions' => $extensionsParam, 'picker' => $picker ? 1 : null, 'multiple' => $multiple ? 1 : null, 'target' => $target, 'holder' => $holder, 'max' => $max, 'CKEditorFuncNum' => $funcNum]) }}">
                    <i class="bi bi-folder"></i> {{ $subFolder }}
                </a>
            @endforeach
        </div>
    @endif

    @if ($files->isEmpty())
        <div class="alert alert-light border text-center">
            Tidak ada file public dengan tipe yang diizinkan di folder ini.
        </div>
    @else
        <div class="media-grid">
            @php
                $imageExtensions = config('file-manager.image_extensions', []);
            @endphp
            @foreach ($files as $file)
                <div class="media-item" data-url="{{ $file['url'] }}" data-name="{{ $file['name'] }}"
                    data-short-name="{{ \Ganadev\FileManager\Support\FileName::shorten($file['name']) }}"
                    tabindex="0" role="button" aria-label="{{ $file['name'] }}">
                    @if ($picker && $multiple)
                        <input type="checkbox" class="form-check-input media-check" value="{{ $file['url'] }}">
                        <span class="media-order"></span>
                    @endif
                    @if (in_array($file['extension'], $imageExtensions, true))
                        <img src="{{ $file['url'] }}" alt="{{ $file['name'] }}" loading="lazy">
                    @else
                        <div class="media-file-icon"><i class="bi bi-file-earmark"></i></div>
                    @endif
                    <div class="small p-1 text-truncate" title="{{ $file['name'] }}">
                        {{ \Ganadev\FileManager\Support\FileName::shorten($file['name']) }}
                    </div>
                </div>
            @endforeach
        </div>

    @endif

    @if ($picker && $multiple)
        <div class="picker-actionbar" id="picker-actionbar">
            <div class="picker-actionbar-inner">
                <div class="picker-selection-summary">
                    <div aria-live="polite"><strong id="picker-selected-count">0</strong> file dipilih</div>
                    <div class="picker-selected-order" id="picker-selected-order"></div>
                    <div class="small text-danger" id="picker-max-hint"></div>
                </div>
                <div class="picker-actionbar-actions">
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="picker-clear">
                        Hapus pilihan
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="picker-cancel">
                        Batal
                    </button>
                    <button type="button" class="btn btn-primary" id="picker-confirm" disabled>
                        Pilih File
                    </button>
                </div>
            </div>
        </div>
    @endif

    <script>
        const funcNum = @json($funcNum);
        const picker = @json($picker);
        const multiple = @json($multiple);
        const target = @json($target);
        const holder = @json($holder);
        const max = @json($max);
        const previewStart = @json((int) config('file-manager.filename_preview_start', 6));
        const previewEnd = @json((int) config('file-manager.filename_preview_end', 4));

        const shortenFileName = (name) => {
            if (!name) {
                return '';
            }

            const dot = name.lastIndexOf('.');
            const extension = dot > 0 ? name.slice(dot) : '';
            const base = dot > 0 ? name.slice(0, dot) : name;

            if (base.length <= previewStart + previewEnd + 4) {
                return name;
            }

            return `${base.slice(0, previewStart)}....${base.slice(-previewEnd)}${extension}`;
        };

        const storageKey = picker && multiple && target && holder
            ? `fm-picker:${target}:${holder}`
            : null;
        const items = Array.from(document.querySelectorAll('.media-item'));

        const loadStoredSelection = () => {
            if (!storageKey) {
                return [];
            }

            try {
                const raw = window.sessionStorage.getItem(storageKey);
                const parsed = raw ? JSON.parse(raw) : null;

                if (Array.isArray(parsed)) {
                    return parsed.filter((url) => typeof url === 'string');
                }

                if (!parsed || !Array.isArray(parsed.urls) || !parsed.savedAt) {
                    return [];
                }

                if (Date.now() - Number(parsed.savedAt) > 6 * 60 * 60 * 1000) {
                    window.sessionStorage.removeItem(storageKey);

                    return [];
                }

                return parsed.urls.filter((url) => typeof url === 'string');
            } catch (error) {
                return [];
            }
        };

        const persistSelection = () => {
            if (!storageKey) {
                return;
            }

            try {
                if (selected.length > 0) {
                    window.sessionStorage.setItem(storageKey, JSON.stringify({
                        savedAt: Date.now(),
                        urls: selected,
                    }));
                } else {
                    window.sessionStorage.removeItem(storageKey);
                }
            } catch (error) {
                // Storage can be unavailable in private browsing.
            }
        };

        const clearStoredSelection = () => {
            if (!storageKey) {
                return;
            }

            try {
                window.sessionStorage.removeItem(storageKey);
            } catch (error) {
                // Storage can be unavailable in private browsing.
            }
        };

        const selected = loadStoredSelection();
        const selectedCount = document.getElementById('picker-selected-count');
        const selectedOrder = document.getElementById('picker-selected-order');
        const maxHint = document.getElementById('picker-max-hint');
        const confirmButton = document.getElementById('picker-confirm');

        const updateActionBar = () => {
            if (!selectedCount || !confirmButton) {
                return;
            }

            selectedCount.textContent = String(selected.length);
            selectedOrder.innerHTML = '';

            selected.forEach((url, index) => {
                const item = items.find((candidate) => candidate.dataset.url === url);
                const fullName = item?.dataset.name || url.split('/').pop();
                const chip = document.createElement('span');
                chip.className = 'picker-order-chip';
                chip.textContent = `${index + 1}. ${item?.dataset.shortName || shortenFileName(fullName)}`;
                chip.title = `${index + 1}. ${fullName}`;
                selectedOrder.appendChild(chip);
            });

            confirmButton.disabled = selected.length === 0;
            confirmButton.textContent = selected.length
                ? `Pilih ${selected.length} File`
                : 'Pilih File';
        };

        const renumber = () => {
            selected.forEach((url, index) => {
                const item = items.find((candidate) => candidate.dataset.url === url);
                const badge = item?.querySelector('.media-order');

                if (badge) {
                    badge.textContent = String(index + 1);
                }
            });

            updateActionBar();
        };

        const selectItem = (item, checked) => {
            const url = item.dataset.url;
            const index = selected.indexOf(url);

            if (checked && index === -1 && max && selected.length >= max) {
                const checkbox = item.querySelector('.media-check');

                if (checkbox) {
                    checkbox.checked = false;
                }

                if (maxHint) {
                    maxHint.textContent = `Maksimal ${max} file.`;
                }

                return;
            }

            if (checked && index === -1) {
                selected.push(url);
            } else if (!checked && index !== -1) {
                selected.splice(index, 1);
            }

            if (maxHint) {
                maxHint.textContent = '';
            }

            item.classList.toggle('selected', checked);
            renumber();
            persistSelection();
        };

        const selectedUrls = () => [...selected];

        const sendSelection = (urls) => {
            if (!urls.length) {
                return;
            }

            if (window.opener) {
                if (!picker && funcNum && window.opener.CKEDITOR) {
                    window.opener.CKEDITOR.tools.callFunction(funcNum, urls[0]);
                } else {
                    window.opener.postMessage(
                        { type: 'file-manager:selected', target, holder, urls },
                        window.location.origin,
                    );
                }
            }

            clearStoredSelection();
            window.close();
        };

        items.forEach((item) => {
            item.addEventListener('click', (event) => {
                const checkbox = item.querySelector('.media-check');

                if (event.target.closest('.media-check')) {
                    selectItem(item, event.target.checked);

                    return;
                }

                if (picker && multiple && checkbox) {
                    checkbox.checked = !checkbox.checked;
                    selectItem(item, checkbox.checked);

                    return;
                }

                sendSelection([item.dataset.url]);
            });

            item.addEventListener('keydown', (event) => {
                if (event.key === 'Enter' || event.key === ' ') {
                    event.preventDefault();
                    item.click();
                }
            });
        });

        document.getElementById('picker-confirm')?.addEventListener('click', () => {
            sendSelection(selectedUrls());
        });

        document.getElementById('picker-clear')?.addEventListener('click', () => {
            selected.length = 0;

            items.forEach((item) => {
                const checkbox = item.querySelector('.media-check');
                const badge = item.querySelector('.media-order');

                if (checkbox) {
                    checkbox.checked = false;
                }

                item.classList.remove('selected');

                if (badge) {
                    badge.textContent = '';
                }
            });

            if (maxHint) {
                maxHint.textContent = '';
            }

            clearStoredSelection();
            updateActionBar();
        });

        document.getElementById('picker-cancel')?.addEventListener('click', () => {
            clearStoredSelection();
            window.close();
        });

        items.forEach((item) => {
            if (!selected.includes(item.dataset.url)) {
                return;
            }

            const checkbox = item.querySelector('.media-check');

            if (checkbox) {
                checkbox.checked = true;
            }

            item.classList.add('selected');
        });

        renumber();
    </script>
</body>

</html>
