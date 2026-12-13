@php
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

@if ($trashItems->isEmpty())
    <div class="fm-empty">
        <i class="bi bi-trash3"></i>
        <h2>Sampah kosong</h2>
        <p>Berkas yang dihapus akan muncul di sini dan bisa dipulihkan.</p>
    </div>
@else
    <div class="fm-table-wrap">
        <table class="fm-table">
            <thead>
                <tr>
                    <th>Berkas</th>
                    <th class="fm-col-size">Ukuran</th>
                    <th>Dihapus oleh</th>
                    <th class="fm-col-date">Waktu</th>
                    <th class="fm-col-actions-lg"></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($trashItems as $item)
                    <tr class="fm-row">
                        <td>
                            <div class="fm-name">
                                <span class="fm-name-icon"><i class="bi bi-file-earmark"></i></span>
                                <div class="fm-name-text">
                                    <span class="fm-name-link"
                                        title="{{ $item->name ?: basename($item->path) }}">{{ \Ganadev\FileManager\Support\FileName::shorten($item->name ?: basename($item->path)) }}</span>
                                    <span class="fm-name-meta text-break">{{ $item->path }}</span>
                                </div>
                            </div>
                        </td>
                        <td class="fm-col-size">{{ $formatSize($item->size) }}</td>
                        <td>{{ $item->deletedBy?->name ?? '-' }}</td>
                        <td class="fm-col-date">
                            {{ ($item->trashed_at ?? $item->created_at)?->locale('id')->translatedFormat('d M Y H:i') ?? '-' }}
                        </td>
                        <td class="fm-col-actions-lg">
                            @if ($item->can_manage ?? false)
                                <div class="fm-trash-actions">
                                    <form method="POST"
                                        action="{{ route($fmRouteName.'.trash.restore', $item->id) }}"
                                        data-fm-trash-form
                                        data-confirm="Restore file ini? {{ config('file-manager.restore_collision', 'replace') === 'replace' ? 'File dengan nama sama akan ditimpa.' : 'File akan diberi nama baru jika bentrok.' }}">
                                        @csrf
                                        <button type="submit" class="fm-btn fm-btn-soft fm-btn-sm">
                                            <i class="bi bi-arrow-counterclockwise"></i> Pulihkan
                                        </button>
                                    </form>
                                    <form method="POST"
                                        action="{{ route($fmRouteName.'.trash.purge', $item->id) }}"
                                        data-fm-trash-form
                                        data-confirm="Hapus permanen? Tindakan ini tidak bisa dibatalkan.">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="fm-btn fm-btn-danger fm-btn-sm">
                                            <i class="bi bi-trash3"></i> Hapus
                                        </button>
                                    </form>
                                </div>
                            @else
                                <span class="text-muted"
                                    title="Hanya super admin atau pemilik file private yang dapat restore/purge">—</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="fm-pagination fm-pagination-compact">
        {{ $trashItems->onEachSide(1)->appends(['mode' => 'trash'])->links('file-manager::components.pagination-compact') }}
    </div>
@endif
