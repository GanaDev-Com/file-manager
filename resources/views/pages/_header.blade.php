@php
    $isFiles = in_array($mode, ['files', 'favorites', 'recent'], true);
    $isSuperAdmin = $isSuperAdmin ?? false;
    $allowedExtensions = config('file-manager.allowed_extensions', []);
    $modeTitle = match ($mode) {
        'trash' => 'Trash',
        'activity' => 'Activity',
        'disk' => 'Disk usage',
        'favorites' => 'Favorites',
        'recent' => 'Recent',
        default => 'File Manager',
    };
@endphp
            <header class="fm-header">
                <div class="fm-header-left">
                    <button type="button" class="fm-icon-btn fm-sidebar-toggle" @click="sidebarOpen = !sidebarOpen"
                        :aria-expanded="sidebarOpen ? 'true' : 'false'" aria-controls="fm-sidebar"
                        title="Toggle sidebar">
                        <i class="bi bi-list"></i>
                    </button>
                    <button type="button" class="fm-icon-btn fm-sidebar-collapse"
                        @click="toggleSidebarCollapsed()" :aria-pressed="sidebarCollapsed ? 'true' : 'false'"
                        :title="sidebarCollapsed ? 'Perlebar sidebar' : 'Perkecil sidebar'">
                        <i class="bi" :class="sidebarCollapsed ? 'bi-layout-sidebar' : 'bi-layout-sidebar-inset'"></i>
                    </button>
                    <div class="fm-header-titles">
                        <h1 class="fm-title">{{ $modeTitle }}</h1>
                        @if ($mode === 'files')
                            <div class="fm-header-sub">
                                <nav class="fm-breadcrumbs" aria-label="breadcrumb">
                                    @foreach ($breadcrumbs as $index => $crumb)
                                        @if ($index > 0)
                                            <i class="bi bi-chevron-right"></i>
                                        @endif
                                        <a
                                            href="{{ route($fmRouteName.'.index', ['mode' => 'files', 'folder' => $crumb['path']]) }}">{{ $crumb['label'] }}</a>
                                    @endforeach
                                </nav>
                                <button type="button" class="fm-copy-path" id="media-copy-path"
                                    data-path="{{ $folder }}" title="Copy path">
                                    <i class="bi bi-clipboard"></i> Copy path
                                </button>
                            </div>
                        @else
                            <div class="fm-header-sub">
                                <a href="{{ route($fmRouteName.'.index', ['mode' => 'files', 'folder' => $folder]) }}"
                                    class="fm-header-back"><i class="bi bi-arrow-left"></i> Kembali ke file</a>
                            </div>
                        @endif
                    </div>
                </div>

                <div class="fm-header-actions">
                    @if ($isFiles)
                        <form method="GET" action="{{ route($fmRouteName.'.index') }}" class="fm-search">
                            <input type="hidden" name="mode" value="{{ $mode }}">
                            <input type="hidden" name="folder" value="{{ $folder }}">
                            <input type="hidden" name="sort" value="{{ $sort }}">
                            <input type="hidden" name="dir" value="{{ $direction }}">
                            <input type="hidden" name="type" value="{{ $type }}">
                            <input type="hidden" name="view" value="{{ $view }}">
                            <input type="hidden" name="per_page" value="{{ $perPage }}">
                            <i class="bi bi-search"></i>
                            <input type="search" name="q" id="media-search" value="{{ $search }}"
                                placeholder="Cari file..." autocomplete="off">
                            <kbd>/</kbd>
                        </form>

                        @if ($mode === 'files')
                            <label class="fm-btn fm-btn-primary fm-upload-btn">
                                <i class="bi bi-cloud-arrow-up"></i> <span>Unggah</span>
                                <input type="file" id="media-upload" multiple hidden
                                    accept="{{ collect($allowedExtensions)->map(fn ($extension) => '.' . $extension)->implode(',') }}">
                            </label>

                            <div class="dropdown">
                                <button class="fm-btn fm-btn-ghost dropdown-toggle" type="button"
                                    data-bs-toggle="dropdown">
                                    <i class="bi bi-plus-lg"></i> Baru
                                </button>
                                <ul class="dropdown-menu dropdown-menu-end fm-dropdown">
                                    <li><button type="button" class="dropdown-item" id="media-new-folder">
                                            <i class="bi bi-folder-plus"></i> Folder baru</button></li>
                                    <li><button type="button" class="dropdown-item" id="media-new-upload">
                                            <i class="bi bi-cloud-arrow-up"></i> Unggah file</button></li>
                                </ul>
                            </div>
                        @endif
                    @else
                        <a href="{{ route($fmRouteName.'.index', ['mode' => 'files', 'folder' => $folder]) }}"
                            class="fm-btn fm-btn-ghost"><i class="bi bi-grid"></i> Manajer file</a>
                    @endif
                </div>
            </header>
