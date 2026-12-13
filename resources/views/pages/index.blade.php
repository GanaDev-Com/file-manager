@extends(config('file-manager.layout', 'file-manager::layouts.app'))

@section('title', 'File Manager')

@if (config('file-manager.layout', 'file-manager::layouts.app') !== 'file-manager::layouts.app')
    @section('customCss')
        @fileManagerStyles
    @endsection
@endif

@php
    $isFiles = in_array($mode, ['files', 'favorites', 'recent'], true);
    $isSuperAdmin = $isSuperAdmin ?? false;
@endphp

@section(config('file-manager.content_section', 'content'))
    <div class="fm-page">
        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="alert alert-danger">{{ session('error') }}</div>
        @endif

        <div id="media-library" class="fm-workspace" x-data="fileManagerShell"
            data-upload-url="{{ route($fmRouteName.'.upload') }}"
            data-delete-url="{{ route($fmRouteName.'.items.delete') }}"
            data-rename-url="{{ route($fmRouteName.'.items.rename') }}"
            data-move-url="{{ route($fmRouteName.'.items.move') }}"
            data-copy-url="{{ route($fmRouteName.'.items.copy') }}"
            data-folder-delete-url="{{ route($fmRouteName.'.folders.delete') }}"
            data-download-url="{{ route($fmRouteName.'.items.download') }}"
            data-folder-url="{{ route($fmRouteName.'.folders.store') }}"
            data-usage-url="{{ route($fmRouteName.'.usage') }}"
            data-favorite-url="{{ route($fmRouteName.'.items.favorite') }}"
            data-visibility-url="{{ route($fmRouteName.'.items.visibility') }}"
            data-content-url="{{ route($fmRouteName.'.items.content') }}"
            data-content-save-url="{{ route($fmRouteName.'.items.content.save') }}"
            data-replace-url="{{ route($fmRouteName.'.items.replace') }}"
            data-recent-url="{{ route($fmRouteName.'.items.recent') }}"
            data-compress-url="{{ route($fmRouteName.'.items.compress') }}"
            data-disk-url="{{ route($fmRouteName.'.disk-usage') }}"
            data-base-path="{{ route($fmRouteName.'.index', [], false) }}"
            data-max-upload-kb="{{ (int) config('file-manager.max_upload_kb', 51200) }}"
            data-allowed-extensions="{{ implode(',', config('file-manager.allowed_extensions', [])) }}"
            data-folder="{{ $folder }}" data-mode="{{ $mode }}"
            data-files="{{ json_encode($fileMeta ?? [], JSON_HEX_APOS | JSON_HEX_QUOT) }}"
            data-paths="{{ json_encode(collect($fileMeta ?? [])->pluck('path')->all(), JSON_HEX_APOS | JSON_HEX_QUOT) }}"
            data-favorites="{{ json_encode($favoritePaths ?? [], JSON_HEX_APOS | JSON_HEX_QUOT) }}"
            data-folders="{{ json_encode($allFolders, JSON_HEX_APOS | JSON_HEX_QUOT) }}"
            data-super-admin="{{ $isSuperAdmin ? '1' : '0' }}">

            <div class="fm-loading" id="fm-loading" aria-hidden="true"></div>

            @include('file-manager::pages._header')

            <div class="fm-body no-details"
                :class="{
                    'has-details': detailsOpen && {{ $isFiles ? 'true' : 'false' }},
                    'no-details': !detailsOpen || {{ $isFiles ? 'false' : 'true' }},
                    'is-collapsed': sidebarCollapsed
                }">
                <div class="fm-sidebar-backdrop" :class="{ 'is-open': sidebarOpen }"
                    @click="sidebarOpen = false"></div>

                @include('file-manager::pages._sidebar', ['root' => $root])

                @include('file-manager::pages._main')
                    <div class="fm-details-backdrop" :class="{ 'is-open': detailsOpen }"
                        @click="detailsOpen = false"></div>

                    <aside class="fm-details" id="media-details" :class="{ 'is-open': detailsOpen }">
                        <button type="button" class="fm-details-close" @click="detailsOpen = false"
                            aria-label="Tutup detail">
                            <i class="bi bi-x-lg"></i>
                        </button>
                        <div class="fm-details-empty" id="media-details-empty">
                            <i class="bi bi-file-earmark-image"></i>
                            <h3>Pilih berkas</h3>
                            <p>Klik berkas untuk melihat pratinjau dan detailnya di sini.</p>
                        </div>

                        <div class="fm-details-content d-none" id="media-details-content">
                            <div class="fm-preview" id="media-details-preview"></div>

                            <div class="fm-details-head">
                                <div class="fm-details-name" id="media-details-name"></div>
                                <span class="fm-badge" id="media-details-type"></span>
                            </div>

                            <dl class="fm-meta">
                                <div>
                                    <dt>Size</dt>
                                    <dd id="media-details-size"></dd>
                                </div>
                                <div>
                                    <dt>Modified</dt>
                                    <dd id="media-details-modified"></dd>
                                </div>
                                <div>
                                    <dt>Visibility</dt>
                                    <dd>
                                        <button type="button" class="fm-badge fm-badge-private"
                                            id="media-details-visibility" @click="toggleVisibility(activePath)">
                                            Private
                                        </button>
                                    </dd>
                                </div>
                                <div>
                                    <dt>Location</dt>
                                    <dd class="text-break" id="media-details-path"></dd>
                                </div>
                                <div>
                                    <dt>Dimensions</dt>
                                    <dd id="media-details-dimensions"></dd>
                                </div>
                            </dl>

                            <button type="button" class="fm-btn fm-btn-soft w-100" id="media-details-favorite">
                                <i class="bi bi-star"></i> <span>Favorit</span>
                            </button>

                            <div class="fm-details-section">
                                <div class="fm-details-label">Dipakai di</div>
                                <ul class="fm-usage" id="media-details-usage">
                                    <li class="text-muted">Pilih berkas untuk memuat penggunaan.</li>
                                </ul>
                            </div>

                            <div class="fm-details-actions">
                                <a href="#" class="fm-btn fm-btn-primary" id="media-details-download">
                                    <i class="bi bi-download"></i> Unduh
                                </a>
                                <button type="button" class="fm-btn fm-btn-ghost" @click="openPreview(activePath)"
                                    title="Pratinjau penuh">
                                    <i class="bi bi-arrows-fullscreen"></i>
                                </button>
                                <button type="button" class="fm-btn fm-btn-ghost" id="media-details-copy">
                                    <i class="bi bi-link-45deg"></i> <span>Salin URL</span>
                                </button>
                                <button type="button" class="fm-btn fm-btn-ghost d-none" id="media-details-edit"
                                    @click="openEditor(activePath)" title="Edit teks">
                                    <i class="bi bi-pencil-square"></i>
                                </button>
                                <button type="button" class="fm-btn fm-btn-ghost d-none" id="media-details-crop"
                                    @click="openCrop(activePath)" title="Crop / rotate">
                                    <i class="bi bi-crop"></i>
                                </button>
                                <button type="button" class="fm-btn fm-btn-ghost" @click="openMenuForActive($event)"
                                    data-fm-menu-trigger title="More">
                                    <i class="bi bi-three-dots"></i>
                                </button>
                            </div>
                        </div>
                    </aside>
            </div>

            <div class="fm-context-menu" x-show="menu.open" x-cloak @click.outside="menu.open = false"
                role="menu" :style="`left: ${menu.x}px; top: ${menu.y}px`">
                <button type="button" class="fm-menu-item" @click="menuAction('open')">
                    <i class="bi bi-eye"></i> Pratinjau
                </button>
                <button type="button" class="fm-menu-item" @click="menuAction('edit')"
                    x-show="menu.editable && menu.canManage">
                    <i class="bi bi-pencil-square"></i> Edit
                </button>
                <button type="button" class="fm-menu-item" @click="menuAction('download')">
                    <i class="bi bi-download"></i> Unduh
                </button>
                <div class="fm-menu-separator" x-show="menu.canManage"></div>
                <button type="button" class="fm-menu-item" @click="menuAction('rename')" x-show="menu.canManage">
                    <i class="bi bi-pencil"></i> Ganti nama
                </button>
                <button type="button" class="fm-menu-item" @click="menuAction('move')" x-show="menu.canManage">
                    <i class="bi bi-folder-symlink"></i> Pindah ke
                </button>
                <button type="button" class="fm-menu-item" @click="menuAction('copy')">
                    <i class="bi bi-files"></i> Salin ke
                </button>
                <button type="button" class="fm-menu-item" @click="menuAction('compress')">
                    <i class="bi bi-file-earmark-zip"></i> Kompres ZIP
                </button>
                <div class="fm-menu-separator" x-show="menu.canManage"></div>
                <button type="button" class="fm-menu-item" @click="menuAction('crop')" x-show="menu.canCrop">
                    <i class="bi bi-crop"></i> Crop / putar
                </button>
                <button type="button" class="fm-menu-item" @click="menuAction('replace')" x-show="menu.canManage">
                    <i class="bi bi-arrow-repeat"></i> Ganti file
                </button>
                <button type="button" class="fm-menu-item" @click="menuAction('favorite')">
                    <i class="bi bi-star"></i> Ubah favorit
                </button>
                <button type="button" class="fm-menu-item" @click="menuAction('visibility')"
                    x-show="menu.canToggle">
                    <i class="bi bi-eye-slash"></i>
                    <span
                        x-text="menu.visibility === 'public' ? 'Jadikan privat' : 'Jadikan publik'">Ubah visibilitas</span>
                </button>
                <button type="button" class="fm-menu-item" @click="menuAction('copypath')">
                    <i class="bi bi-clipboard"></i> Salin path
                </button>
                <div class="fm-menu-separator" x-show="menu.canManage"></div>
                <button type="button" class="fm-menu-item is-danger" @click="menuAction('delete')"
                    x-show="menu.canManage">
                    <i class="bi bi-trash3"></i> Pindah ke sampah
                </button>
            </div>

            <div class="fm-drop-overlay" x-show="dragActive" x-cloak>
                <div>
                    <i class="bi bi-cloud-arrow-up"></i>
                    <p>Lepaskan file untuk upload ke folder ini</p>
                </div>
            </div>

            <div class="fm-upload-panel" x-show="upload.items.length > 0" x-cloak>
                <div class="fm-upload-head">
                    <span><i class="bi bi-cloud-arrow-up"></i> Antrean unggah</span>
                    <span class="fm-upload-head-right">
                        <span aria-live="polite"><strong x-text="upload.done"></strong>/<span
                            x-text="upload.items.length"></span></span>
                        <button type="button" class="fm-icon-btn fm-icon-btn-sm" @click="upload.items = []; upload.done = 0"
                            aria-label="Tutup antrean">
                            <i class="bi bi-x-lg"></i>
                        </button>
                    </span>
                </div>
                <div class="fm-upload-list">
                    <template x-for="(item, index) in upload.items" :key="index">
                        <div class="fm-upload-item">
                            <div class="fm-upload-item-top">
                                <span class="fm-upload-name" x-text="item.name"></span>
                                <span class="fm-upload-status" :class="`is-${item.status}`"
                                    :title="item.error || ''" x-text="item.label"></span>
                            </div>
                            <div class="fm-upload-track">
                                <div class="fm-upload-bar" :style="`width: ${item.progress}%`"></div>
                            </div>
                        </div>
                    </template>
                </div>
            </div>

            <div class="modal fade fm-light-modal" id="media-rename-modal" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">Ganti Nama Berkas</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <input type="hidden" id="media-rename-path">
                            <label class="form-label">Nama file</label>
                            <div class="input-group">
                                <input type="text" class="form-control" id="media-rename-name">
                                <span class="input-group-text" id="media-rename-extension"></span>
                            </div>
                            <div class="form-text">Ekstensi file tidak dapat diubah.</div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                            <button type="button" class="btn btn-primary" id="media-rename-save">Simpan</button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="modal fade fm-light-modal" id="media-transfer-modal" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title" id="media-transfer-title">Pindahkan File</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <input type="hidden" id="media-transfer-mode" value="move">
                            <label class="form-label">Folder tujuan</label>
                            <select class="form-select" id="media-transfer-folder"></select>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                            <button type="button" class="btn btn-primary" id="media-transfer-save">Proses</button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="modal fade fm-light-modal" id="media-editor-modal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
                <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
                    <div class="modal-content fm-editor-modal">
                        <div class="modal-header">
                            <div class="fm-editor-heading">
                                <h5 class="modal-title" id="media-editor-title">Edit berkas</h5>
                                <span class="fm-editor-path" id="media-editor-path"></span>
                            </div>
                            <span class="fm-badge fm-badge-neutral" id="media-editor-type"></span>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body p-0">
                            <div id="media-editor-host" class="fm-editor-host"></div>
                        </div>
                        <div class="modal-footer">
                            <span class="fm-editor-status" id="media-editor-status">Ctrl+S untuk simpan</span>
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                            <button type="button" class="btn btn-primary" id="media-editor-save">Simpan</button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="modal fade fm-light-modal" id="media-crop-modal" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-lg modal-dialog-centered">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">Crop / Putar</h5>
                            <span class="fm-editor-path" id="media-crop-name"></span>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <div class="fm-crop-toolbar">
                                <button type="button" class="fm-btn fm-btn-ghost fm-btn-sm" data-crop-rotate="-90">
                                    <i class="bi bi-arrow-counterclockwise"></i> Kiri
                                </button>
                                <button type="button" class="fm-btn fm-btn-ghost fm-btn-sm" data-crop-rotate="90">
                                    <i class="bi bi-arrow-clockwise"></i> Kanan
                                </button>
                                <button type="button" class="fm-btn fm-btn-ghost fm-btn-sm" data-crop-reset>
                                    <i class="bi bi-arrow-repeat"></i> Atur ulang
                                </button>
                                <span class="fm-crop-hint">Geser kotak untuk memilih area crop.</span>
                            </div>
                            <div class="fm-crop-stage">
                                <img id="media-crop-image" alt="">
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                            <button type="button" class="btn btn-outline-primary" id="media-crop-copy">Simpan
                                salinan</button>
                            <button type="button" class="btn btn-primary" id="media-crop-replace">Ganti</button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="modal fade fm-light-modal" id="media-replace-modal" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">Ganti Berkas</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <p class="mb-2">Berkas: <strong id="media-replace-name"></strong></p>
                            <p class="text-muted small mb-0">
                                <strong>Ganti</strong> menimpa berkas asal (path tetap). <strong>Simpan sebagai salinan</strong>
                                membuat berkas baru di folder yang sama.
                            </p>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                            <button type="button" class="btn btn-outline-primary" id="media-replace-copy">Simpan
                                salinan</button>
                            <button type="button" class="btn btn-primary" id="media-replace-confirm">Ganti</button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="modal fade fm-light-modal" id="media-preview-modal" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
                    <div class="modal-content fm-preview-modal">
                        <div class="modal-header">
                            <div class="fm-editor-heading">
                                <h5 class="modal-title" id="media-preview-title">Pratinjau</h5>
                                <span class="fm-editor-path" id="media-preview-path"></span>
                            </div>
                            <span class="fm-badge fm-badge-neutral" id="media-preview-type"></span>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body p-0">
                            <div id="media-preview-body" class="fm-preview-stage"></div>
                        </div>
                        <div class="modal-footer">
                            <span class="fm-editor-status" id="media-preview-status"></span>
                            <a href="#" class="btn btn-primary" id="media-preview-download">
                                <i class="bi bi-download"></i> Unduh
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <input type="file" id="media-replace-input" hidden>
        </div>
    </div>
@endsection

@section(config('file-manager.script_section', 'scripts'))
    @fileManagerScripts
@endsection
