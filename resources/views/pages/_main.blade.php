@php
    $isFiles = in_array($mode, ['files', 'favorites', 'recent'], true);
    $isSuperAdmin = $isSuperAdmin ?? false;
    $hasFilter = $search !== '' || $type !== '';
    $allowedExtensions = config('file-manager.allowed_extensions', []);
    $imageExtensions = config('file-manager.image_extensions', []);
    $sortUrl = function (string $column) use ($sort, $direction, $fmRouteName) {
        return route($fmRouteName.'.index', array_merge(request()->query(), [
            'sort' => $column,
            'dir' => $sort === $column && $direction === 'asc' ? 'desc' : 'asc',
        ]));
    };
    $formatSize = function (int|float $bytes): string {
        $bytes = (float) $bytes;
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 1) . ' MB';
        }
        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 1) . ' KB';
        }
        return (int) $bytes . ' B';
    };
    $fileIcon = function (string $extension): string {
        return match ($extension) {
            'pdf' => 'bi-file-earmark-pdf',
            'doc', 'docx' => 'bi-file-earmark-word',
            'xls', 'xlsx', 'csv' => 'bi-file-earmark-spreadsheet',
            'ppt', 'pptx' => 'bi-file-earmark-slides',
            'zip', 'rar', '7z' => 'bi-file-earmark-zip',
            'mp4', 'webm' => 'bi-file-earmark-play',
            'mp3', 'wav' => 'bi-file-earmark-music',
            'php', 'js', 'css', 'html', 'sql', 'json', 'xml', 'yml', 'yaml', 'md', 'txt' => 'bi-file-earmark-code',
            default => 'bi-file-earmark',
        };
    };
@endphp
                <main class="fm-main">
                    <div class="fm-toolbar">
                        <div class="fm-toolbar-left">
                            @if ($isFiles)
                                <div class="fm-view-toggle">
                                    <a href="{{ route($fmRouteName.'.index', array_merge(request()->query(), ['view' => 'list'])) }}"
                                        class="{{ $view === 'list' ? 'active' : '' }}" title="Tampilan daftar">
                                        <i class="bi bi-list-ul"></i>
                                    </a>
                                    <a href="{{ route($fmRouteName.'.index', array_merge(request()->query(), ['view' => 'grid'])) }}"
                                        class="{{ $view === 'grid' ? 'active' : '' }}" title="Tampilan grid">
                                        <i class="bi bi-grid"></i>
                                    </a>
                                </div>
                            @endif
                            @if ($isFiles && $view === 'grid')
                                <button type="button" class="fm-select-all" @click="toggleAll(!allSelected)"
                                    :aria-pressed="allSelected ? 'true' : 'false'">
                                    <i class="bi" :class="allSelected ? 'bi-check-square' : 'bi-square'"></i>
                                    <span x-text="allSelected ? 'Batal pilih' : 'Pilih semua'"></span>
                                </button>
                            @endif
                            <span class="fm-toolbar-count">
                                @if ($isFiles)
                                    {{ $files->total() }} item
                                @elseif ($mode === 'trash')
                                    {{ $trashItems->total() }} item
                                @elseif ($mode === 'activity')
                                    {{ $logs->total() }} entri
                                @else
                                    {{ count($diskTypes) }} tipe file
                                @endif
                            </span>
                        </div>

                        <div class="fm-toolbar-right">
                            @if ($isFiles)
                                <form method="GET" action="{{ route($fmRouteName.'.index') }}"
                                    class="fm-filter-form">
                                    <input type="hidden" name="mode" value="{{ $mode }}">
                                    <input type="hidden" name="folder" value="{{ $folder }}">
                                    <input type="hidden" name="q" value="{{ $search }}">
                                    <input type="hidden" name="sort" value="{{ $sort }}">
                                    <input type="hidden" name="dir" value="{{ $direction }}">
                                    <input type="hidden" name="view" value="{{ $view }}">
                                    <input type="hidden" name="per_page" value="{{ $perPage }}">
                                    <select name="type" class="fm-select" onchange="this.form.requestSubmit()">
                                        <option value="">Semua tipe</option>
                                        @foreach ($allowedExtensions as $extension)
                                            <option value="{{ $extension }}" @selected($type === $extension)>
                                                {{ strtoupper($extension) }}
                                            </option>
                                        @endforeach
                                    </select>
                                </form>
                            @endif
                        </div>
                    </div>

                    @if ($isFiles)
                        @if (! empty($folders))
                            <div class="fm-folder-chips">
                                @foreach ($folders as $subFolder)
                                    <div class="fm-folder-chip">
                                        <a
                                            href="{{ route($fmRouteName.'.index', ['folder' => $folder . '/' . $subFolder, 'mode' => 'files']) }}">
                                            <i class="bi bi-folder-fill"></i> {{ $subFolder }}
                                        </a>
                                        @if ($isSuperAdmin)
                                            <button type="button" class="media-folder-delete" title="Hapus folder kosong"
                                                data-folder="{{ $folder . '/' . $subFolder }}">&times;</button>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        <div class="fm-selection-bar" x-show="selected.length > 0" x-cloak>
                            <div class="fm-selection-count" aria-live="polite">
                                <span class="fm-selection-dot"></span>
                                <strong x-text="selected.length"></strong> dipilih
                            </div>
                            <div class="fm-selection-actions">
                                <button type="button" class="fm-selection-btn" @click="bulkAction('download')">
                                    <i class="bi bi-download"></i> Download
                                </button>
                                <button type="button" class="fm-selection-btn" @click="bulkAction('copy')">
                                    <i class="bi bi-files"></i> Copy
                                </button>
                                <button type="button" class="fm-selection-btn" @click="bulkAction('move')"
                                    x-show="canManageSelection">
                                    <i class="bi bi-folder-symlink"></i> Move
                                </button>
                                <button type="button" class="fm-selection-btn" @click="bulkAction('compress')">
                                    <i class="bi bi-file-earmark-zip"></i> Compress
                                </button>
                                <button type="button" class="fm-selection-btn is-danger" @click="bulkAction('delete')"
                                    x-show="canManageSelection">
                                    <i class="bi bi-trash3"></i> Delete
                                </button>
                                <button type="button" class="fm-selection-btn" @click="clearSelection()" title="Cancel">
                                    <i class="bi bi-x-lg"></i>
                                </button>
                            </div>
                        </div>

                        @if ($files->isEmpty())
                            <div class="fm-empty">
                                <i class="bi {{ $hasFilter ? 'bi-search' : 'bi-folder2-open' }}"></i>
                                @if ($mode === 'favorites' && ! $hasFilter)
                                    <h2>Belum ada favorit</h2>
                                    <p>Tandai file sebagai favorit agar mudah ditemukan kembali.</p>
                                @elseif ($mode === 'recent' && ! $hasFilter)
                                    <h2>Belum ada file recent</h2>
                                    <p>File yang baru dibuka akan muncul di sini.</p>
                                @elseif ($hasFilter)
                                    <h2>Tidak ada file yang cocok</h2>
                                    <p>Coba ubah kata kunci atau filter tipe file.</p>
                                    <a class="fm-btn fm-btn-soft fm-btn-sm mt-2"
                                        href="{{ route($fmRouteName.'.index', ['mode' => $mode, 'folder' => $folder]) }}">
                                        <i class="bi bi-arrow-counterclockwise"></i> Reset filter
                                    </a>
                                @else
                                    <h2>Folder kosong</h2>
                                    <p>Upload file atau buat folder baru untuk mulai mengelola media.</p>
                                @endif
                            </div>
                        @elseif ($view === 'list')
                            <div class="fm-table-wrap">
                                <table class="fm-table">
                                    <thead>
                                        <tr>
                                            <th class="fm-col-check">
                                                <input type="checkbox" class="fm-check" :checked="allSelected"
                                                    @change="toggleAll($event.target.checked)" aria-label="Pilih semua">
                                            </th>
                                            <th>
                                                <a href="{{ $sortUrl('name') }}" class="fm-sort">
                                                    Nama
                                                    @if ($sort === 'name')
                                                        <i class="bi bi-sort-{{ $direction === 'asc' ? 'down' : 'up' }}"></i>
                                                    @endif
                                                </a>
                                            </th>
                                            <th class="fm-col-size">
                                                <a href="{{ $sortUrl('size') }}" class="fm-sort">
                                                    Ukuran
                                                    @if ($sort === 'size')
                                                        <i class="bi bi-sort-{{ $direction === 'asc' ? 'down' : 'up' }}"></i>
                                                    @endif
                                                </a>
                                            </th>
                                            <th class="fm-col-date">
                                                <a href="{{ $sortUrl('modified') }}" class="fm-sort">
                                                    Diubah
                                                    @if ($sort === 'modified')
                                                        <i class="bi bi-sort-{{ $direction === 'asc' ? 'down' : 'up' }}"></i>
                                                    @endif
                                                </a>
                                            </th>
                                            <th class="fm-col-visibility">Visibilitas</th>
                                            <th class="fm-col-actions"></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($files as $file)
                                            @php $isImage = in_array($file['extension'], $imageExtensions, true); @endphp
                                            <tr class="media-card fm-row" data-path="{{ $file['path'] }}"
                                                @click="rowClick($event, @js($file['path']))"
                                                @dblclick.stop="openPreview(@js($file['path']))"
                                                @contextmenu.prevent="openMenu($event, @js($file['path']))"
                                                :class="{ 'fm-row-selected': isSelected(@js($file['path'])) }">
                                                <td class="fm-col-check">
                                                    <input type="checkbox" class="fm-check media-select"
                                                        value="{{ $file['path'] }}" x-model="selected"
                                                        aria-label="Pilih {{ $file['name'] }}" @click.stop>
                                                </td>
                                                <td>
                                                    <div class="fm-name">
                                                        <span class="fm-name-icon {{ $isImage ? 'is-image' : '' }}">
                                                            @if ($isImage)
                                                                <img src="{{ $file['url'] }}" alt="" loading="lazy">
                                                            @else
                                                                <i class="bi {{ $fileIcon($file['extension']) }}"></i>
                                                            @endif
                                                        </span>
                                                        <div class="fm-name-text">
                                                            <button type="button" class="fm-name-link"
                                                                title="{{ $file['name'] }}"
                                                                @click.stop="openDetails(@js($file['path']))">{{ \Ganadev\FileManager\Support\FileName::shorten($file['name']) }}</button>
                                                            <span class="fm-name-meta">
                                                                {{ strtoupper($file['extension']) }}
                                                                @if ($file['width'] && $file['height'])
                                                                    &middot; {{ $file['width'] }}×{{ $file['height'] }}
                                                                @endif
                                                            </span>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td class="fm-col-size">{{ $formatSize($file['size']) }}</td>
                                                <td class="fm-col-date">
                                                    <span>{{ \Illuminate\Support\Carbon::createFromTimestamp($file['modified'])->locale('id')->translatedFormat('d M Y') }}</span>
                                                    <span
                                                        class="fm-muted">{{ \Illuminate\Support\Carbon::createFromTimestamp($file['modified'])->format('H:i') }}</span>
                                                </td>
                                                <td class="fm-col-visibility">
                                                    <span class="fm-badge fm-badge-{{ $file['visibility'] }}"
                                                        data-visibility-for="{{ $file['path'] }}">{{ $file['visibility'] === 'public' ? 'Publik' : 'Privat' }}</span>
                                                </td>
                                                <td class="fm-col-actions">
                                                    <button type="button" class="fm-icon-btn"
                                                        @click.stop="openMenu($event, @js($file['path']))"
                                                        data-fm-menu-trigger aria-label="Menu file">
                                                        <i class="bi bi-three-dots"></i>
                                                    </button>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <div class="fm-grid">
                                @foreach ($files as $file)
                                    @php $isImage = in_array($file['extension'], $imageExtensions, true); @endphp
                                    <article class="media-card fm-grid-card" data-path="{{ $file['path'] }}"
                                        tabindex="0" role="button" aria-label="{{ $file['name'] }}"
                                        @click="rowClick($event, @js($file['path']))"
                                        @dblclick.stop="openPreview(@js($file['path']))"
                                        @keydown.enter.prevent="openDetails(@js($file['path']))"
                                        @keydown.space.prevent="openDetails(@js($file['path']))"
                                        @contextmenu.prevent="openMenu($event, @js($file['path']))"
                                        :class="{ 'fm-row-selected': isSelected(@js($file['path'])) }">
                                        <div class="fm-grid-thumb">
                                            @if ($isImage)
                                                <img src="{{ $file['url'] }}" alt="{{ $file['name'] }}" loading="lazy">
                                            @else
                                                <i class="bi {{ $fileIcon($file['extension']) }}"></i>
                                            @endif
                                            <input type="checkbox" class="fm-check fm-grid-check"
                                                value="{{ $file['path'] }}" x-model="selected"
                                                aria-label="Pilih {{ $file['name'] }}" @click.stop>
                                            <button type="button" class="fm-icon-btn fm-grid-menu"
                                                @click.stop="openMenu($event, @js($file['path']))"
                                                data-fm-menu-trigger aria-label="Menu file">
                                                <i class="bi bi-three-dots"></i>
                                            </button>
                                        </div>
                                        <div class="fm-grid-body">
                                            <div class="fm-grid-name" title="{{ $file['name'] }}">
                                                {{ \Ganadev\FileManager\Support\FileName::shorten($file['name']) }}
                                            </div>
                                            <div class="fm-grid-meta">
                                                <span>{{ $formatSize($file['size']) }}</span>
                                                <span class="fm-badge fm-badge-{{ $file['visibility'] }}"
                                                    data-visibility-for="{{ $file['path'] }}">{{ $file['visibility'] === 'public' ? 'Publik' : 'Privat' }}</span>
                                            </div>
                                        </div>
                                    </article>
                                @endforeach
                            </div>
                        @endif

                        <div class="fm-footer">
                            <div class="fm-footer-left">
                                <span>Menampilkan {{ $files->firstItem() ?? 0 }}–{{ $files->lastItem() ?? 0 }} dari
                                    {{ $files->total() }}</span>
                                <span class="fm-footer-selected" x-show="selected.length > 0" x-cloak aria-live="polite">
                                    &middot; <strong x-text="selected.length"></strong> dipilih
                                </span>
                            </div>

                            <div class="fm-footer-right">
                                <form method="GET" action="{{ route($fmRouteName.'.index') }}" class="fm-per-page">
                                    <input type="hidden" name="mode" value="{{ $mode }}">
                                    <input type="hidden" name="folder" value="{{ $folder }}">
                                    <input type="hidden" name="q" value="{{ $search }}">
                                    <input type="hidden" name="sort" value="{{ $sort }}">
                                    <input type="hidden" name="dir" value="{{ $direction }}">
                                    <input type="hidden" name="type" value="{{ $type }}">
                                    <input type="hidden" name="view" value="{{ $view }}">
                                    <label>Per halaman</label>
                                    <select name="per_page" onchange="this.form.requestSubmit()">
                                        @foreach ([25, 50, 100] as $option)
                                            <option value="{{ $option }}" @selected($perPage === $option)>{{ $option }}
                                            </option>
                                        @endforeach
                                    </select>
                                </form>

                                @if ($files->hasPages())
                                    <div class="fm-footer-pager">
                                        {{ $files->onEachSide(1)->appends(request()->query())->links('file-manager::components.pagination-compact') }}
                                    </div>
                                @endif

                                <div class="fm-help" x-data="{ open: false }">
                                    <button type="button" class="fm-help-btn" @click="open = !open"
                                        :aria-expanded="open ? 'true' : 'false'" aria-label="Pintasan keyboard">
                                        ?
                                    </button>
                                    <div class="fm-help-panel" :class="{ 'is-open': open }"
                                        @click.outside="open = false">
                                        <div class="fm-help-title">Pintasan keyboard</div>
                                        <div class="fm-help-row"><kbd>Enter</kbd><span>Pratinjau</span></div>
                                        <div class="fm-help-row"><kbd>F2</kbd><span>Ganti nama</span></div>
                                        <div class="fm-help-row"><kbd>Del</kbd><span>Hapus</span></div>
                                        <div class="fm-help-row"><span class="fm-help-keys"><kbd>Ctrl</kbd><kbd>A</kbd></span><span>Pilih semua</span></div>
                                        <div class="fm-help-row"><kbd>/</kbd><span>Cari</span></div>
                                        @if ($mode === 'files')
                                            <div class="fm-help-row"><kbd>Drop</kbd><span>Unggah file</span></div>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    @elseif ($mode === 'trash')
                        @include('file-manager::pages._trash', ['trashItems' => $trashItems])
                    @elseif ($mode === 'activity')
                        @include('file-manager::pages._activity', ['logs' => $logs])
                    @elseif ($mode === 'disk')
                        @include('file-manager::pages._disk', ['diskTypes' => $diskTypes, 'stats' => $stats, 'largestFiles' => $largestFiles ?? collect()])
                    @endif
                </main>
