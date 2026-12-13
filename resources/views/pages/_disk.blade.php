@php
    $totalSize = max(1, (int) $stats['size']);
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
@endphp

<div class="fm-stat-grid">
    <div class="fm-stat-card">
        <span class="fm-stat-label">Total berkas</span>
        <strong>{{ number_format($stats['files']) }}</strong>
        <i class="bi bi-files"></i>
    </div>
    <div class="fm-stat-card">
        <span class="fm-stat-label">Total ukuran</span>
        <strong>{{ $formatSize($stats['size']) }}</strong>
        <i class="bi bi-hdd"></i>
    </div>
    <div class="fm-stat-card">
        <span class="fm-stat-label">Tipe berkas</span>
        <strong>{{ count($diskTypes) }}</strong>
        <i class="bi bi-diagram-3"></i>
    </div>
</div>

@if (empty($diskTypes))
    <div class="fm-empty">
        <i class="bi bi-pie-chart"></i>
        <h2>Belum ada file</h2>
        <p>Statistik penggunaan storage akan muncul setelah ada file diunggah.</p>
    </div>
@else
    <div class="fm-table-wrap mt-3">
        <table class="fm-table">
            <thead>
                <tr>
                    <th>Tipe</th>
                    <th>Jumlah berkas</th>
                    <th>Ukuran</th>
                    <th class="fm-col-share">Proporsi</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($diskTypes as $type)
                    <tr class="fm-row">
                        <td><span class="fm-badge fm-badge-neutral">{{ strtoupper($type['extension']) }}</span></td>
                        <td>{{ number_format($type['files']) }}</td>
                        <td>{{ $formatSize($type['size']) }}</td>
                        <td class="fm-col-share">
                            <div class="fm-usage-bar">
                                <span style="width: {{ min(100, ($type['size'] / $totalSize) * 100) }}%"></span>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif

@if ($largestFiles->isNotEmpty())
    <div class="fm-table-wrap fm-table-wrap-static mt-3">
        <table class="fm-table">
            <thead>
                <tr>
                    <th class="fm-col-check">#</th>
                    <th>Berkas terbesar</th>
                    <th class="fm-col-size">Ukuran</th>
                    <th class="fm-col-visibility">Tipe</th>
                    <th class="fm-col-date">Lokasi</th>
                    <th class="fm-col-actions-lg"></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($largestFiles as $index => $file)
                    <tr class="fm-row">
                        <td class="fm-col-check">{{ $index + 1 }}</td>
                        <td>
                            <div class="fm-name">
                                <span class="fm-name-icon">
                                    <i class="bi bi-file-earmark"></i>
                                </span>
                                <div class="fm-name-text">
                                    <span class="fm-name-link"
                                        title="{{ $file['name'] }}">{{ \Ganadev\FileManager\Support\FileName::shorten($file['name']) }}</span>
                                    <span class="fm-name-meta text-break">{{ $file['folder'] }}</span>
                                </div>
                            </div>
                        </td>
                        <td class="fm-col-size">{{ $formatSize($file['size']) }}</td>
                        <td class="fm-col-visibility">
                            <span
                                class="fm-badge fm-badge-{{ $file['visibility'] }}">{{ $file['visibility'] === 'public' ? 'Publik' : 'Privat' }}</span>
                            <span class="fm-muted">{{ strtoupper($file['extension']) }}</span>
                        </td>
                        <td class="fm-col-date text-break fm-muted">{{ $file['folder'] }}</td>
                        <td class="fm-col-actions-lg">
                            @if ($file['can_manage'])
                                <button type="button" class="fm-btn fm-btn-danger fm-btn-sm"
                                    data-fm-trash-path="{{ $file['path'] }}">
                                    <i class="bi bi-trash3"></i> Sampah
                                </button>
                            @else
                                <span class="text-muted">—</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
