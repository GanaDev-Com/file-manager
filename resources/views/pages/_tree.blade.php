@foreach ($nodes as $node)
    <li>
        <div class="fm-tree-row">
            @if (! empty($node['children']))
                <button type="button" class="fm-tree-toggle" data-tree-toggle aria-label="Tutup folder"
                    aria-expanded="true">
                    <i class="bi bi-chevron-right"></i>
                </button>
            @else
                <span class="fm-tree-spacer"></span>
            @endif
            <a href="{{ route($fmRouteName.'.index', ['mode' => 'files', 'folder' => $node['path']]) }}"
                class="fm-tree-link {{ $folder === $node['path'] ? 'active' : '' }}">
                <i class="bi bi-folder"></i>
                <span class="text-truncate">{{ $node['name'] }}</span>
            </a>
        </div>
        @if (! empty($node['children']))
            <ul class="fm-tree fm-tree-children list-unstyled mb-0">
                @include('file-manager::pages._tree', ['nodes' => $node['children'], 'folder' => $folder])
            </ul>
        @endif
    </li>
@endforeach
