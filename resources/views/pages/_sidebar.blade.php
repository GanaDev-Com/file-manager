<aside class="fm-sidebar" id="fm-sidebar"
    :class="{ 'is-open': sidebarOpen, 'is-collapsed': sidebarCollapsed }">
    <div class="fm-sidebar-mobile-head">
        <span>Menu</span>
        <button type="button" class="fm-icon-btn" @click="sidebarOpen = false" aria-label="Tutup menu">
            <i class="bi bi-x-lg"></i>
        </button>
    </div>

    <div class="fm-sidebar-section">
        <div class="fm-sidebar-label">Akses cepat</div>
        <nav class="fm-nav">
            <a href="{{ route($fmRouteName.'.index', ['mode' => 'files', 'folder' => $root]) }}" title="Home" aria-label="Home"
                class="fm-nav-link {{ $mode === 'files' && $folder === $root ? 'active' : '' }}">
                <i class="bi bi-house-door"></i><span>Beranda</span>
            </a>
            <a href="{{ route($fmRouteName.'.index', ['mode' => 'recent']) }}" title="Recent" aria-label="Recent"
                class="fm-nav-link {{ $mode === 'recent' ? 'active' : '' }}">
                <i class="bi bi-clock-history"></i><span>Terbaru</span>
            </a>
            <a href="{{ route($fmRouteName.'.index', ['mode' => 'favorites']) }}" title="Favorites" aria-label="Favorites"
                class="fm-nav-link {{ $mode === 'favorites' ? 'active' : '' }}">
                <i class="bi bi-star"></i><span>Favorit</span>
            </a>
            <a href="{{ route($fmRouteName.'.index', ['mode' => 'trash']) }}" title="Trash" aria-label="Trash"
                class="fm-nav-link {{ $mode === 'trash' ? 'active' : '' }}">
                <i class="bi bi-trash3"></i><span>Trash</span>
            </a>
            <a href="{{ route($fmRouteName.'.index', ['mode' => 'activity']) }}" title="Activity" aria-label="Activity"
                class="fm-nav-link {{ $mode === 'activity' ? 'active' : '' }}">
                <i class="bi bi-activity"></i><span>Aktivitas</span>
            </a>
            <a href="{{ route($fmRouteName.'.index', ['mode' => 'disk']) }}" title="Disk usage" aria-label="Disk usage"
                class="fm-nav-link {{ $mode === 'disk' ? 'active' : '' }}">
                <i class="bi bi-pie-chart"></i><span>Penggunaan disk</span>
            </a>
        </nav>
    </div>

    <div class="fm-sidebar-section fm-sidebar-folders">
        <div class="fm-sidebar-label">Folder</div>
        <ul class="fm-tree list-unstyled mb-0">
            <li>
                <div class="fm-tree-row">
                    <span class="fm-tree-spacer"></span>
                    <a href="{{ route($fmRouteName.'.index', ['mode' => 'files', 'folder' => $root]) }}"
                        title="Media" aria-label="Media" class="fm-tree-link {{ $mode === 'files' && $folder === $root ? 'active' : '' }}">
                        <i class="bi bi-hdd"></i><span class="text-truncate">Media</span>
                    </a>
                </div>
            </li>
        </ul>
        <ul class="fm-tree list-unstyled mb-0">
            @include('file-manager::pages._tree', ['nodes' => $tree, 'folder' => $folder])
        </ul>
    </div>

    <div class="fm-sidebar-footer">
        <div class="fm-storage-card">
            <div class="fm-storage-label"><i class="bi bi-hdd"></i> Penyimpanan</div>
            <div class="fm-storage-value">{{ number_format($stats['size'] / 1048576, 1) }} MB</div>
            <div class="fm-storage-meta">{{ $stats['files'] }} file</div>
        </div>
    </div>
</aside>
