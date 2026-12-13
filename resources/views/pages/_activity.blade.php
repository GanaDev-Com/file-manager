@if ($logs->isEmpty())
    <div class="fm-empty">
        <i class="bi bi-activity"></i>
        <h2>Belum ada aktivitas</h2>
        <p>Semua aksi upload, rename, move, dan delete akan tercatat di sini.</p>
    </div>
@else
    <div class="fm-table-wrap">
        <table class="fm-table">
            <thead>
                <tr>
                    <th class="fm-col-date">Waktu</th>
                    <th>Pengguna</th>
                    <th>Aksi</th>
                    <th>Lokasi</th>
                    <th>Status</th>
                    <th>Pesan</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($logs as $log)
                    <tr class="fm-row">
                        <td class="fm-col-date">
                            <span>{{ $log->created_at?->locale('id')->translatedFormat('d M Y') }}</span>
                            <span class="fm-muted">{{ $log->created_at?->format('H:i') }}</span>
                        </td>
                        <td>{{ $log->user?->name ?? '-' }}</td>
                        <td><span class="fm-badge fm-badge-neutral">{{ $log->action }}</span></td>
                        <td class="text-break fm-muted">{{ $log->path }}</td>
                        <td>
                            <span
                                class="fm-badge {{ $log->status === 'success' ? 'fm-badge-public' : ($log->status === 'blocked' ? 'fm-badge-warning' : 'fm-badge-danger') }}">
                                {{ $log->status }}
                            </span>
                        </td>
                        <td class="text-break fm-muted">{{ $log->message }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="fm-pagination fm-pagination-compact">
        {{ $logs->onEachSide(1)->appends(['mode' => 'activity'])->links('file-manager::components.pagination-compact') }}
    </div>
@endif
