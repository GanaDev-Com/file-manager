import '../css/file-manager.css';
import 'cropperjs/dist/cropper.css';
import Alpine from 'alpinejs';
import { confirmAction, promptText, toast } from './ui';

let fmShowDetails;
let fmOpenPreview;
let fmOpenMenu;
let fmToggleVisibility;
let fmToggleFavorite;
let fmDispatch;
let fmBulk;
let fmOpenEditor;
let fmOpenCrop;
let fmOpenReplace;

const root = document.getElementById('media-library');
const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
const basePath = root?.dataset.basePath || '/admin/file-manager';

const readSidebarCollapsed = () => {
    try {
        return window.localStorage.getItem('fm-sidebar-collapsed') === '1';
    } catch (error) {
        return false;
    }
};

const parseDataset = (name, fallback) => {
    if (!root) {
        return fallback;
    }

    try {
        const value = root.dataset[name];
        return value ? JSON.parse(value) : fallback;
    } catch (error) {
        return fallback;
    }
};

const fileList = parseDataset('files', []);
let filesByPath = Object.fromEntries(fileList.map((file) => [file.path, file]));
let favoriteSet = new Set(parseDataset('favorites', []));

const urls = {
    upload: root?.dataset.uploadUrl,
    delete: root?.dataset.deleteUrl,
    rename: root?.dataset.renameUrl,
    move: root?.dataset.moveUrl,
    copy: root?.dataset.copyUrl,
    folder: root?.dataset.folderUrl,
    folderDelete: root?.dataset.folderDeleteUrl,
    download: root?.dataset.downloadUrl,
    usage: root?.dataset.usageUrl,
    favorite: root?.dataset.favoriteUrl,
    visibility: root?.dataset.visibilityUrl,
    content: root?.dataset.contentUrl,
    contentSave: root?.dataset.contentSaveUrl,
    replace: root?.dataset.replaceUrl,
    recent: root?.dataset.recentUrl,
    compress: root?.dataset.compressUrl,
    disk: root?.dataset.diskUrl,
};

const imageExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp'];
const videoExtensions = ['mp4', 'webm'];
const audioExtensions = ['mp3', 'wav'];
const textExtensions = ['txt', 'md', 'csv', 'json', 'xml', 'yml', 'yaml', 'php', 'js', 'css', 'html', 'sql'];
const editableExtensions = ['txt', 'md', 'csv', 'json', 'xml', 'yml', 'yaml', 'php', 'js', 'css', 'html', 'sql'];
const croppableExtensions = ['jpg', 'jpeg', 'png', 'webp'];

Alpine.data('fileManagerShell', () => ({
    sidebarOpen: window.innerWidth >= 992,
    sidebarCollapsed: readSidebarCollapsed(),
    selected: [],
    allPaths: [],
    activePath: '',
    superAdmin: false,
    dragActive: false,
    detailsOpen: false,
    menu: { open: false, x: 0, y: 0, path: '', visibility: 'private', editable: false, croppable: false, canManage: false, canToggle: false, canCrop: false },
    upload: { items: [], done: 0, active: false },

    init() {
        this.allPaths = parseDataset('paths', []);
        this.superAdmin = this.$el.dataset.superAdmin === '1';
        window.fmShell = this;
    },

    get allSelected() {
        return this.allPaths.length > 0 && this.selected.length === this.allPaths.length;
    },

    get canManageSelection() {
        return this.selected.length > 0
            && this.selected.every((path) => Boolean(filesByPath[path]?.can_manage));
    },

    isSelected(path) {
        return this.selected.includes(path);
    },

    toggleSidebarCollapsed() {
        this.sidebarCollapsed = !this.sidebarCollapsed;

        try {
            window.localStorage.setItem('fm-sidebar-collapsed', this.sidebarCollapsed ? '1' : '0');
        } catch (error) {
            // Storage can be unavailable in private browsing.
        }
    },

    toggleAll(checked) {
        this.selected = checked ? [...this.allPaths] : [];
    },

    clearSelection() {
        this.selected = [];
    },

    rowClick(event, path) {
        if (event.target.closest('button, a, input, label')) {
            return;
        }

        this.openDetails(path);
    },

    openDetails(path) {
        fmShowDetails(path);
    },

    openPreview(path) {
        if (path) {
            fmOpenPreview(path);
        }
    },

    openMenu(event, path) {
        event.preventDefault();
        event.stopPropagation();

        if (this.menu.open && this.menu.path === path) {
            this.menu.open = false;

            return;
        }

        fmOpenMenu(this, event, path);
    },

    openMenuForActive(event) {
        if (this.activePath) {
            fmOpenMenu(this, event, this.activePath);
        }
    },

    menuAction(action) {
        const path = this.menu.path;
        this.menu.open = false;
        fmDispatch(action, path);
    },

    bulkAction(action) {
        fmBulk(action, [...this.selected]);
    },

    toggleVisibility(path) {
        fmToggleVisibility(path);
    },

    toggleFavorite(path) {
        fmToggleFavorite(path);
    },

    openEditor(path) {
        if (path) {
            fmOpenEditor(path);
        }
    },

    openCrop(path) {
        if (path) {
            fmOpenCrop(path);
        }
    },

    openReplace(path) {
        if (path) {
            fmOpenReplace(path);
        }
    },
}));

Alpine.start();

if (root) {
    const initTreeToggles = (scope = root) => {
        scope.querySelectorAll('[data-tree-toggle]').forEach((button) => {
            button.classList.add('is-open');
            button.setAttribute('aria-expanded', 'true');
            button.setAttribute('aria-label', 'Tutup folder');
        });
    };

    initTreeToggles();

    root.addEventListener('click', (event) => {
        const button = event.target.closest('[data-tree-toggle]');

        if (!button || !root.contains(button)) {
            return;
        }

        const children = button.closest('.fm-tree-row')?.nextElementSibling;

        if (!children || !children.classList.contains('fm-tree-children')) {
            return;
        }

        children.classList.toggle('is-collapsed');
        const open = !children.classList.contains('is-collapsed');

        button.classList.toggle('is-open', open);
        button.setAttribute('aria-expanded', open ? 'true' : 'false');
        button.setAttribute('aria-label', open ? 'Tutup folder' : 'Buka folder');
    });

    const requestJson = async (url, method, body) => {
        if (!url) {
            throw new Error('Endpoint tidak tersedia.');
        }

        const response = await fetch(url, {
            method,
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrf,
                Accept: 'application/json',
            },
            body: JSON.stringify(body),
        });

        const payload = await response.json().catch(() => ({}));

        if (!response.ok) {
            throw new Error((payload.errors || ['Terjadi kesalahan.']).join('\n'));
        }

        return payload;
    };

    const copyText = async (text, successMessage = 'Disalin.') => {
        try {
            if (navigator.clipboard && window.isSecureContext) {
                await navigator.clipboard.writeText(text);
            } else {
                const field = document.createElement('textarea');
                field.value = text;
                field.setAttribute('readonly', '');
                field.style.position = 'fixed';
                field.style.top = '-1000px';
                field.style.opacity = '0';
                document.body.appendChild(field);
                field.select();

                const copied = document.execCommand('copy');
                field.remove();

                if (!copied) {
                    throw new Error('Gagal menyalin.');
                }
            }

            toast(successMessage);
        } catch (error) {
            toast(error.message || 'Gagal menyalin.', 'error');
        }
    };

    // ---------- Partial navigation ----------
    let navigationAbort = null;

    const setLoading = (active) => {
        document.getElementById('fm-loading')?.classList.toggle('is-active', active);
    };

    const replaceElement = (selector, html) => {
        const current = root.querySelector(selector);

        if (!current || !html) {
            return null;
        }

        const template = document.createElement('template');
        template.innerHTML = html.trim();
        const next = template.content.firstElementChild;

        if (!next) {
            return null;
        }

        Alpine.destroyTree?.(current);
        current.replaceWith(next);
        Alpine.initTree?.(next);

        return next;
    };

    const resetDetailsPanel = () => {
        const empty = document.getElementById('media-details-empty');
        const content = document.getElementById('media-details-content');
        const preview = document.getElementById('media-details-preview');
        const usage = document.getElementById('media-details-usage');

        empty?.classList.remove('d-none');
        content?.classList.add('d-none');

        if (preview) {
            preview.innerHTML = '';
        }

        if (usage) {
            usage.innerHTML = '<li class="text-muted">Pilih file untuk memuat penggunaan.</li>';
        }
    };

    const applyPartial = (payload) => {
        const meta = payload.meta || {};

        root.dataset.folder = meta.folder || '';
        root.dataset.mode = meta.mode || 'files';
        root.dataset.files = JSON.stringify(meta.files || []);
        root.dataset.paths = JSON.stringify(meta.paths || []);
        root.dataset.favorites = JSON.stringify(meta.favorites || []);
        root.dataset.folders = JSON.stringify(meta.folders || []);

        filesByPath = Object.fromEntries((meta.files || []).map((file) => [file.path, file]));
        favoriteSet = new Set(meta.favorites || []);

        if (window.fmShell) {
            window.fmShell.selected = [];
            window.fmShell.allPaths = meta.paths || [];
            window.fmShell.activePath = '';
            window.fmShell.detailsOpen = false;
            window.fmShell.menu.open = false;

            if (!window.fmShell.upload.active) {
                window.fmShell.upload.items = [];
                window.fmShell.upload.done = 0;
            }
        }

        resetDetailsPanel();

        replaceElement('.fm-header', payload.header);
        replaceElement('.fm-sidebar', payload.sidebar);
        replaceElement('.fm-main', payload.main);

        uploadInput = document.getElementById('media-upload');
        initTreeToggles(root.querySelector('.fm-sidebar') || root);

        if (window.innerWidth < 992 && window.fmShell) {
            window.fmShell.sidebarOpen = false;
        }
    };

    const navigate = async (url, { push = true, preserveScroll = false } = {}) => {
        const oldTable = root.querySelector('.fm-table-wrap');
        const scrollTop = oldTable?.scrollTop || 0;

        navigationAbort?.abort();
        const controller = new AbortController();
        navigationAbort = controller;
        setLoading(true);

        try {
            const response = await fetch(url, {
                method: 'GET',
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'X-FM-Partial': '1',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                signal: controller.signal,
            });

            if (!response.ok) {
                throw new Error(`Request gagal (${response.status}).`);
            }

            const payload = await response.json();
            applyPartial(payload);

            if (push) {
                let nextUrl = url;

                if (payload.url) {
                    try {
                        const target = new URL(payload.url, window.location.href);

                        if (target.origin === window.location.origin) {
                            nextUrl = target.toString();
                        }
                    } catch (error) {
                        nextUrl = url;
                    }
                }

                window.history.pushState({ fm: true }, '', nextUrl);
            }

            if (preserveScroll) {
                const newTable = root.querySelector('.fm-table-wrap');

                if (newTable) {
                    newTable.scrollTop = scrollTop;
                }
            }
        } catch (error) {
            if (error.name === 'AbortError') {
                return;
            }

            window.location.href = url;
        } finally {
            if (navigationAbort === controller) {
                navigationAbort = null;
                setLoading(false);
            }
        }
    };

    const refresh = (options = {}) => navigate(window.location.href, { push: false, ...options });

    const closeTransientOverlays = () => {
        const shell = window.fmShell;

        if (!shell) {
            return;
        }

        shell.menu.open = false;
        shell.dragActive = false;
    };

    window.addEventListener('popstate', () => {
        navigate(window.location.href, { push: false });
    });

    root.addEventListener('click', (event) => {
        if (
            event.defaultPrevented
            || event.button !== 0
            || event.metaKey
            || event.ctrlKey
            || event.shiftKey
            || event.altKey
        ) {
            return;
        }

        const link = event.target.closest('a[href]');

        if (!link || !root.contains(link) || link.target || link.hasAttribute('download')) {
            return;
        }

        if (link.getAttribute('href') === '#') {
            return;
        }

        const url = new URL(link.href, window.location.href);

        if (url.origin !== window.location.origin) {
            return;
        }

        if (!url.pathname.startsWith(basePath)) {
            return;
        }

        if (url.pathname.includes('/items/download')) {
            return;
        }

        if (window.innerWidth < 992 && window.fmShell) {
            window.fmShell.sidebarOpen = false;
        }

        event.preventDefault();
        navigate(url.toString());
    });

    root.addEventListener('submit', async (event) => {
        const form = event.target.closest('form');

        if (!form) {
            return;
        }

        const url = new URL(form.action, window.location.href);

        if (url.origin !== window.location.origin || !url.pathname.startsWith(basePath)) {
            return;
        }

        if ((form.method || 'get').toLowerCase() === 'get') {
            event.preventDefault();
            const params = new URLSearchParams(new FormData(form));
            const target = new URL(url.pathname, window.location.origin);
            target.search = params.toString();
            navigate(target.toString());

            return;
        }

        if (!form.hasAttribute('data-fm-trash-form')) {
            return;
        }

        event.preventDefault();

        if (form.dataset.confirm) {
            const confirmed = await confirmAction({
                title: 'Konfirmasi',
                message: form.dataset.confirm,
                confirmText: 'Lanjutkan',
                danger: true,
            });

            if (!confirmed) {
                return;
            }
        }

        // Submit normally so restore/purge success and error flashes are rendered.
        form.submit();
    });

    const formatSize = (bytes) => {
        const value = Number(bytes || 0);

        if (value >= 1048576) {
            return `${(value / 1048576).toFixed(1)} MB`;
        }

        if (value >= 1024) {
            return `${(value / 1024).toFixed(1)} KB`;
        }

        return `${Math.round(value)} B`;
    };

    const formatDate = (timestamp) => {
        const date = new Date(Number(timestamp || 0) * 1000);

        if (Number.isNaN(date.getTime())) {
            return '-';
        }

        return date.toLocaleString('id-ID', {
            day: '2-digit',
            month: 'short',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit',
        });
    };

    const iconFor = (extension) => {
        switch ((extension || '').toLowerCase()) {
            case 'pdf':
                return 'bi-file-earmark-pdf';
            case 'doc':
            case 'docx':
                return 'bi-file-earmark-word';
            case 'xls':
            case 'xlsx':
            case 'csv':
                return 'bi-file-earmark-spreadsheet';
            case 'ppt':
            case 'pptx':
                return 'bi-file-earmark-slides';
            case 'zip':
            case 'rar':
            case '7z':
                return 'bi-file-earmark-zip';
            case 'mp4':
            case 'webm':
                return 'bi-file-earmark-play';
            case 'mp3':
            case 'wav':
                return 'bi-file-earmark-music';
            case 'php':
            case 'js':
            case 'css':
            case 'html':
            case 'sql':
            case 'json':
            case 'xml':
            case 'yml':
            case 'yaml':
            case 'md':
            case 'txt':
                return 'bi-file-earmark-code';
            default:
                return 'bi-file-earmark';
        }
    };

    const touchRecent = (path) => {
        if (!urls.recent) {
            return;
        }

        fetch(urls.recent, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrf,
                Accept: 'application/json',
            },
            body: JSON.stringify({ path }),
        }).catch(() => {});
    };

    const updateFavoriteButton = (path) => {
        const button = document.getElementById('media-details-favorite');

        if (!button) {
            return;
        }

        const isFavorite = favoriteSet.has(path);

        button.classList.toggle('is-favorite', isFavorite);
        button.querySelector('span').textContent = isFavorite ? 'Hapus favorit' : 'Favorit';
        button.querySelector('i').className = isFavorite ? 'bi bi-star-fill' : 'bi bi-star';
    };

    const updateVisibilityButton = (meta) => {
        const button = document.getElementById('media-details-visibility');

        if (!button) {
            return;
        }

        button.textContent = meta.visibility === 'public' ? 'Publik' : 'Privat';
        button.className = `fm-badge fm-badge-${meta.visibility}`;
    };

    const renderPreview = (meta) => {
        const container = document.getElementById('media-details-preview');

        if (!container) {
            return;
        }

        container.innerHTML = '';

        const extension = (meta.extension || '').toLowerCase();
        const url = meta.url || '';

        if (imageExtensions.includes(extension)) {
            const image = document.createElement('img');
            image.src = url;
            image.alt = meta.name || '';
            container.appendChild(image);
            return;
        }

        if (videoExtensions.includes(extension)) {
            const video = document.createElement('video');
            video.src = url;
            video.controls = true;
            container.appendChild(video);
            return;
        }

        if (audioExtensions.includes(extension)) {
            const audio = document.createElement('audio');
            audio.src = url;
            audio.controls = true;
            container.appendChild(audio);
            return;
        }

        if (extension === 'pdf') {
            const frame = document.createElement('iframe');
            frame.src = url;
            frame.title = meta.name || 'PDF';
            container.appendChild(frame);
            return;
        }

        if (textExtensions.includes(extension)) {
            const pre = document.createElement('pre');
            pre.textContent = 'Memuat pratinjau...';
            container.appendChild(pre);

            fetch(url, { headers: { Accept: 'text/plain' } })
                .then((response) => response.text())
                .then((text) => {
                    if (window.fmShell?.activePath !== meta.path) {
                        return;
                    }

                    pre.textContent = text.slice(0, 20000) || '(file kosong)';
                })
                .catch(() => {
                    pre.textContent = 'Pratinjau tidak tersedia.';
                });

            return;
        }

        const wrapper = document.createElement('div');
        wrapper.className = 'fm-preview-file';
        const icon = document.createElement('i');
        icon.className = `bi ${iconFor(extension)}`;
        const label = document.createElement('span');
        label.textContent = extension ? extension.toUpperCase() : 'FILE';
        wrapper.append(icon, label);
        container.appendChild(wrapper);
    };

    const loadUsage = async (path) => {
        const list = document.getElementById('media-details-usage');

        if (!list) {
            return;
        }

        list.innerHTML = '<li class="text-muted">Memuat...</li>';

        try {
            const response = await fetch(`${urls.usage}?path=${encodeURIComponent(path)}`, {
                headers: { Accept: 'application/json' },
            });
            const payload = await response.json();
            const usages = payload.usages || [];

            if (window.fmShell?.activePath !== path) {
                return;
            }

            list.innerHTML = '';

            if (usages.length === 0) {
                const item = document.createElement('li');
                item.className = 'text-success';
                item.textContent = 'Tidak sedang dipakai.';
                list.appendChild(item);
                return;
            }

            usages.forEach((usage) => {
                const item = document.createElement('li');
                item.textContent = `${usage.label}${usage.detail ? `: ${usage.detail}` : ''}`;
                list.appendChild(item);
            });
        } catch (error) {
            list.innerHTML = '<li class="text-danger">Gagal memuat penggunaan.</li>';
        }
    };

    fmShowDetails = (path) => {
        const meta = filesByPath[path];
        const content = document.getElementById('media-details-content');
        const empty = document.getElementById('media-details-empty');

        if (!meta || !content) {
            return;
        }

        if (window.fmShell) {
            window.fmShell.activePath = path;
            window.fmShell.detailsOpen = true;
        }

        empty?.classList.add('d-none');
        content.classList.remove('d-none');

        renderPreview(meta);

        document.getElementById('media-details-name').textContent = meta.name || '';
        document.getElementById('media-details-type').textContent = (meta.extension || '').toUpperCase();
        document.getElementById('media-details-size').textContent = formatSize(meta.size);
        document.getElementById('media-details-modified').textContent = formatDate(meta.modified);
        document.getElementById('media-details-path').textContent = meta.path || '';
        document.getElementById('media-details-dimensions').textContent =
            meta.width && meta.height ? `${meta.width} × ${meta.height}` : '-';

        updateVisibilityButton(meta);
        updateFavoriteButton(path);

        const extension = (meta.extension || '').toLowerCase();
        const canManage = Boolean(meta.can_manage);

        document.getElementById('media-details-edit')?.classList.toggle(
            'd-none',
            !(canManage && editableExtensions.includes(extension)),
        );
        document.getElementById('media-details-crop')?.classList.toggle(
            'd-none',
            !(canManage && croppableExtensions.includes(extension)),
        );

        const visibilityButton = document.getElementById('media-details-visibility');
        if (visibilityButton) {
            visibilityButton.disabled = !Boolean(meta.can_toggle);
            visibilityButton.title = meta.can_toggle
                ? 'Klik untuk mengubah visibility'
                : 'Anda tidak dapat mengubah visibilitas berkas ini';
        }

        const download = document.getElementById('media-details-download');
        if (download) {
            download.href = `${urls.download}?path=${encodeURIComponent(path)}`;
        }

        const copy = document.getElementById('media-details-copy');
        if (copy) {
            const isPrivate = meta.visibility === 'private';
            const label = copy.querySelector('span');

            copy.dataset.url = meta.url || '';
            copy.title = isPrivate ? 'Link ini membutuhkan login' : 'Salin URL';

            if (label) {
                label.textContent = isPrivate ? 'Salin link privat' : 'Salin URL';
            }
        }

        loadUsage(path);
        touchRecent(path);
    };

    fmOpenMenu = (shell, event, path) => {
        const meta = filesByPath[path];

        if (!meta || !shell) {
            return;
        }

        const extension = (meta.extension || '').toLowerCase();
        const canManage = Boolean(meta.can_manage);
        const width = 220;
        const height = 380;
        const x = Math.min(event.clientX || 0, window.innerWidth - width - 12);
        const y = Math.min(event.clientY || 0, window.innerHeight - height - 12);

        shell.menu = {
            open: true,
            x: Math.max(8, x),
            y: Math.max(8, y),
            path,
            visibility: meta.visibility || 'private',
            editable: canManage && editableExtensions.includes(extension),
            croppable: canManage && croppableExtensions.includes(extension),
            canManage,
            canToggle: Boolean(meta.can_toggle),
            canCrop: canManage && croppableExtensions.includes(extension),
        };

        window.requestAnimationFrame(() => {
            const menu = document.querySelector('.fm-context-menu');

            if (!menu || !shell.menu.open) {
                return;
            }

            const rect = menu.getBoundingClientRect();

            if (shell.menu.x + rect.width > window.innerWidth - 8) {
                shell.menu.x = Math.max(8, window.innerWidth - rect.width - 12);
            }

            if (shell.menu.y + rect.height > window.innerHeight - 8) {
                shell.menu.y = Math.max(8, window.innerHeight - rect.height - 12);
            }
        });
    };

    const setRowVisibility = (path, visibility) => {
        document.querySelectorAll('[data-visibility-for]').forEach((badge) => {
            if (badge.dataset.visibilityFor !== path) {
                return;
            }

            badge.textContent = visibility === 'public' ? 'Publik' : 'Privat';
            badge.className = `fm-badge fm-badge-${visibility}`;
        });
    };

    fmToggleVisibility = async (path) => {
        const meta = filesByPath[path];

        if (!meta || !meta.can_toggle) {
            return;
        }

        const next = meta.visibility === 'public' ? 'private' : 'public';

        try {
            const payload = await requestJson(urls.visibility, 'PATCH', { path, visibility: next });
            meta.visibility = payload.visibility || next;
            meta.can_manage = Boolean(window.fmShell?.superAdmin) || (Boolean(meta.can_toggle) && next === 'private');
            setRowVisibility(path, meta.visibility);
            updateVisibilityButton(meta);

            if (window.fmShell?.menu.path === path) {
                window.fmShell.menu.visibility = meta.visibility;
            }

            if (window.fmShell?.activePath === path) {
                fmShowDetails(path);
            }

            toast(`Visibilitas diubah menjadi ${meta.visibility === 'public' ? 'publik' : 'privat'}.`);
        } catch (error) {
            toast(error.message, 'error');
        }
    };

    fmToggleFavorite = async (path) => {
        try {
            const payload = await requestJson(urls.favorite, 'POST', { path });

            if (payload.favorite) {
                favoriteSet.add(path);
            } else {
                favoriteSet.delete(path);
            }

            updateFavoriteButton(path);
            toast(payload.favorite ? 'Ditambahkan ke favorit.' : 'Dihapus dari favorit.');

            if (!payload.favorite && root.dataset.mode === 'favorites') {
                window.setTimeout(() => refresh({ preserveScroll: true }), 400);
            }
        } catch (error) {
            toast(error.message, 'error');
        }
    };

    // ---------- Full preview modal ----------
    const previewModalElement = document.getElementById('media-preview-modal');
    const previewModal = previewModalElement && window.bootstrap
        ? new window.bootstrap.Modal(previewModalElement)
        : null;
    let previewEditor = null;
    let previewPath = '';
    let pendingPreviewPath = '';

    const setPreviewStatus = (text) => {
        const element = document.getElementById('media-preview-status');

        if (element) {
            element.textContent = text;
        }
    };

    const clearPreviewBody = () => {
        previewEditor?.destroy();
        previewEditor = null;

        const body = document.getElementById('media-preview-body');

        if (body) {
            body.innerHTML = '';
        }
    };

    const renderPreviewModal = (meta) => {
        const container = document.getElementById('media-preview-body');

        if (!meta || !container) {
            return;
        }

        clearPreviewBody();
        setPreviewStatus('');

        const extension = (meta.extension || '').toLowerCase();
        const url = meta.url || '';

        if (imageExtensions.includes(extension)) {
            const image = document.createElement('img');
            image.className = 'fm-preview-image';
            image.src = url;
            image.alt = meta.name || '';
            container.appendChild(image);
            return;
        }

        if (videoExtensions.includes(extension)) {
            const video = document.createElement('video');
            video.className = 'fm-preview-media';
            video.src = url;
            video.controls = true;
            container.appendChild(video);
            return;
        }

        if (audioExtensions.includes(extension)) {
            const audio = document.createElement('audio');
            audio.className = 'fm-preview-media';
            audio.src = url;
            audio.controls = true;
            container.appendChild(audio);
            return;
        }

        if (extension === 'pdf') {
            const frame = document.createElement('iframe');
            frame.className = 'fm-preview-frame';
            frame.src = url;
            frame.title = meta.name || 'PDF';
            container.appendChild(frame);
            return;
        }

        if (textExtensions.includes(extension)) {
            setPreviewStatus('Memuat...');

            fetch(`${urls.content}?path=${encodeURIComponent(meta.path)}`, {
                headers: { Accept: 'application/json' },
            })
                .then(async (response) => {
                    const payload = await response.json().catch(() => ({}));

                    if (!response.ok) {
                        throw new Error((payload.errors || ['Gagal memuat file.']).join('\n'));
                    }

                    return payload;
                })
                .then(async (payload) => {
                    if (previewPath !== meta.path) {
                        return;
                    }

                    container.innerHTML = '';
                    const editorExtension = (payload.extension || extension).toLowerCase();

                    if (!editableExtensions.includes(editorExtension)) {
                        const pre = document.createElement('pre');
                        pre.className = 'fm-preview-text';
                        pre.textContent = payload.content || '(file kosong)';
                        container.appendChild(pre);
                        setPreviewStatus('Hanya baca');
                        return;
                    }

                    const module = await import('./editor');

                    if (previewPath !== meta.path) {
                        return;
                    }

                    previewEditor = module.createEditor(
                        container,
                        payload.content || '',
                        editorExtension,
                        null,
                        { readOnly: true },
                    );
                    setPreviewStatus('Hanya baca');
                })
                .catch((error) => {
                    if (previewPath !== meta.path) {
                        return;
                    }

                    container.innerHTML = '';
                    const pre = document.createElement('pre');
                    pre.className = 'fm-preview-text';
                    pre.textContent = error.message || 'Pratinjau tidak tersedia.';
                    container.appendChild(pre);
                    setPreviewStatus('Gagal memuat pratinjau.');
                });

            return;
        }

        const wrapper = document.createElement('div');
        wrapper.className = 'fm-preview-file';
        const icon = document.createElement('i');
        icon.className = `bi ${iconFor(extension)}`;
        const label = document.createElement('span');
        label.textContent = meta.name || '';
        wrapper.append(icon, label);
        container.appendChild(wrapper);
        setPreviewStatus('Pratinjau tidak tersedia. Silakan unduh.');
    };

    fmOpenPreview = (path) => {
        const meta = filesByPath[path];

        if (!meta || !previewModal) {
            toast('Pratinjau tidak tersedia.', 'error');

            return;
        }

        closeTransientOverlays();
        previewPath = path;
        pendingPreviewPath = path;

        const title = document.getElementById('media-preview-title');
        const pathLabel = document.getElementById('media-preview-path');
        const typeLabel = document.getElementById('media-preview-type');
        const download = document.getElementById('media-preview-download');

        if (title) {
            title.textContent = `Pratinjau - ${meta.name}`;
        }

        if (pathLabel) {
            pathLabel.textContent = meta.path;
        }

        if (typeLabel) {
            typeLabel.textContent = (meta.extension || '').toUpperCase();
        }

        if (download) {
            download.href = `${urls.download}?path=${encodeURIComponent(path)}`;
        }

        setPreviewStatus('');

        if (previewModalElement.classList.contains('show')) {
            pendingPreviewPath = '';
            renderPreviewModal(meta);
        } else {
            previewModal.show();
        }
    };

    previewModalElement?.addEventListener('shown.bs.modal', () => {
        if (!pendingPreviewPath) {
            return;
        }

        const path = pendingPreviewPath;
        pendingPreviewPath = '';
        renderPreviewModal(filesByPath[path]);
    });

    previewModalElement?.addEventListener('hidden.bs.modal', () => {
        previewPath = '';
        pendingPreviewPath = '';
        clearPreviewBody();
        setPreviewStatus('');
    });

    // ---------- Text editor ----------
    const editorModalElement = document.getElementById('media-editor-modal');
    const editorModal = editorModalElement && window.bootstrap
        ? new window.bootstrap.Modal(editorModalElement)
        : null;
    let editorController = null;
    let editorPath = '';
    let pendingEditor = null;

    const setEditorStatus = (text) => {
        const status = document.getElementById('media-editor-status');

        if (status) {
            status.textContent = text;
        }
    };

    const saveEditor = async () => {
        if (!editorPath || !editorController) {
            return;
        }

        setEditorStatus('Menyimpan...');

        try {
            const payload = await requestJson(urls.contentSave, 'POST', {
                path: editorPath,
                content: editorController.getContent(),
            });

            const meta = filesByPath[editorPath];
            if (meta && payload.size) {
                meta.size = payload.size;
            }

            setEditorStatus('Tersimpan.');
            toast('Berkas disimpan.');
            editorModal?.hide();

            if (meta) {
                fmShowDetails(editorPath);
            }
        } catch (error) {
            setEditorStatus('Gagal menyimpan.');
            toast(error.message, 'error');
        }
    };

    fmOpenEditor = async (path) => {
        const meta = filesByPath[path];
        const extension = (meta?.extension || '').toLowerCase();

        if (!meta) {
            return;
        }

        closeTransientOverlays();

        if (!meta.can_manage) {
            toast('Anda tidak memiliki akses untuk mengedit berkas ini.', 'warning');

            return;
        }

        if (!editableExtensions.includes(extension)) {
            toast('Tipe berkas ini tidak dapat diedit sebagai teks.', 'warning');

            return;
        }

        if (!editorModal) {
            toast('Editor tidak tersedia.', 'error');

            return;
        }

        try {
            const response = await fetch(`${urls.content}?path=${encodeURIComponent(path)}`, {
                headers: { Accept: 'application/json' },
            });
            const payload = await response.json().catch(() => ({}));

            if (!response.ok) {
                throw new Error((payload.errors || ['Gagal memuat file.']).join('\n'));
            }

            const module = await import('./editor');
            const editorExtension = (payload.extension || extension).toLowerCase();

            editorPath = path;
            pendingEditor = {
                content: payload.content || '',
                extension: editorExtension,
                create: module.createEditor,
            };

            const title = document.getElementById('media-editor-title');
            const pathLabel = document.getElementById('media-editor-path');
            const typeLabel = document.getElementById('media-editor-type');

            if (title) {
                title.textContent = `Edit - ${meta.name}`;
            }

            if (pathLabel) {
                pathLabel.textContent = path;
            }

            if (typeLabel) {
                typeLabel.textContent = editorExtension.toUpperCase();
            }

            setEditorStatus('Ctrl+S untuk menyimpan');
            editorModal.show();
        } catch (error) {
            toast(error.message, 'error');
        }
    };

    editorModalElement?.addEventListener('shown.bs.modal', () => {
        if (!pendingEditor) {
            return;
        }

        const host = document.getElementById('media-editor-host');

        if (!host) {
            return;
        }

        editorController?.destroy();
        editorController = pendingEditor.create(host, pendingEditor.content, pendingEditor.extension, saveEditor);
        editorController.focus();
        pendingEditor = null;
    });

    editorModalElement?.addEventListener('hidden.bs.modal', () => {
        editorController?.destroy();
        editorController = null;
        pendingEditor = null;
        editorPath = '';

        const host = document.getElementById('media-editor-host');

        if (host) {
            host.innerHTML = '';
        }
    });

    document.getElementById('media-editor-save')?.addEventListener('click', saveEditor);

    // ---------- Crop / rotate ----------
    const cropModalElement = document.getElementById('media-crop-modal');
    const cropModal = cropModalElement && window.bootstrap
        ? new window.bootstrap.Modal(cropModalElement)
        : null;
    const cropImage = document.getElementById('media-crop-image');
    let cropper = null;
    let cropPath = '';
    let cropExtension = '';

    fmOpenCrop = (path) => {
        const meta = filesByPath[path];
        const extension = (meta?.extension || '').toLowerCase();

        if (!meta || !cropModal || !cropImage) {
            return;
        }

        closeTransientOverlays();

        if (!croppableExtensions.includes(extension)) {
            toast('Crop hanya tersedia untuk JPG, PNG, dan WebP.', 'warning');

            return;
        }

        cropPath = path;
        cropExtension = extension;
        cropImage.src = `${meta.url}?v=${Date.now()}`;

        const name = document.getElementById('media-crop-name');

        if (name) {
            name.textContent = meta.name;
        }

        cropModal.show();
    };

    cropModalElement?.addEventListener('shown.bs.modal', async () => {
        if (!cropPath || !cropImage) {
            return;
        }

        try {
            if (!cropImage.complete) {
                await new Promise((resolve) => {
                    cropImage.onload = resolve;
                    cropImage.onerror = resolve;
                });
            }

            const module = await import('cropperjs');
            const Cropper = module.default;

            cropper?.destroy();
            cropper = new Cropper(cropImage, {
                viewMode: 1,
                dragMode: 'move',
                autoCropArea: 0.85,
                background: false,
                responsive: true,
                restore: false,
                checkOrientation: false,
            });
        } catch (error) {
            toast('Gagal membuka alat crop.', 'error');
        }
    });

    cropModalElement?.addEventListener('hidden.bs.modal', () => {
        cropper?.destroy();
        cropper = null;
        cropPath = '';
        cropExtension = '';
    });

    document.querySelectorAll('[data-crop-rotate]').forEach((button) => {
        button.addEventListener('click', () => {
            cropper?.rotate(Number(button.dataset.cropRotate || 0));
        });
    });

    document.querySelector('[data-crop-reset]')?.addEventListener('click', () => {
        cropper?.reset();
    });

    const submitTransform = async (action) => {
        if (!cropper || !cropPath) {
            return;
        }

        const mime = cropExtension === 'png'
            ? 'image/png'
            : (cropExtension === 'webp' ? 'image/webp' : 'image/jpeg');
        const canvas = cropper.getCroppedCanvas({
            maxWidth: 4096,
            maxHeight: 4096,
            imageSmoothingQuality: 'high',
        });

        if (!canvas) {
            toast('Gagal memproses gambar.', 'error');

            return;
        }

        const blob = await new Promise((resolve) => canvas.toBlob(resolve, mime, 0.92));

        if (!blob) {
            toast('Gagal membuat gambar.', 'error');

            return;
        }

        const filename = `${(filesByPath[cropPath]?.name || 'image').replace(/\.[^.]+$/, '')}.${cropExtension}`;
        const data = new FormData();
        data.append('file', new File([blob], filename, { type: mime }));
        data.append('path', cropPath);
        data.append('action', action);

        try {
            const response = await fetch(urls.replace, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrf,
                    Accept: 'application/json',
                },
                body: data,
            });
            const payload = await response.json().catch(() => ({}));

            if (!response.ok) {
                throw new Error((payload.errors || ['Gagal menyimpan gambar.']).join('\n'));
            }

            toast(action === 'copy' ? 'Salinan gambar dibuat.' : 'Gambar diganti.');
            cropModal?.hide();
            window.setTimeout(() => refresh({ preserveScroll: true }), 300);
        } catch (error) {
            toast(error.message, 'error');
        }
    };

    document.getElementById('media-crop-replace')?.addEventListener('click', () => submitTransform('replace'));
    document.getElementById('media-crop-copy')?.addEventListener('click', () => submitTransform('copy'));

    // ---------- Safe replace ----------
    const replaceInput = document.getElementById('media-replace-input');
    const replaceModalElement = document.getElementById('media-replace-modal');
    const replaceModal = replaceModalElement && window.bootstrap
        ? new window.bootstrap.Modal(replaceModalElement)
        : null;
    let replacePath = '';
    let replaceFile = null;

    fmOpenReplace = (path) => {
        const meta = filesByPath[path];

        if (!meta || !replaceInput || !replaceModal) {
            return;
        }

        closeTransientOverlays();

        replacePath = path;
        replaceFile = null;
        replaceInput.value = '';

        const name = document.getElementById('media-replace-name');

        if (name) {
            name.textContent = meta.name;
        }

        replaceInput.onchange = () => {
            replaceFile = replaceInput.files?.[0] || null;

            if (!replaceFile) {
                return;
            }

            const sourceExtension = (replaceFile.name.split('.').pop() || '').toLowerCase();
            const targetExtension = (meta.extension || '').toLowerCase();

            if (sourceExtension && sourceExtension !== targetExtension) {
                toast(`Ekstensi berkas harus sama (${targetExtension}).`, 'warning');
                replaceFile = null;

                return;
            }

            replaceModal.show();
        };

        replaceInput.click();
    };

    const submitReplace = async (action) => {
        if (!replacePath || !replaceFile) {
            return;
        }

        const data = new FormData();
        data.append('file', replaceFile);
        data.append('path', replacePath);
        data.append('action', action);

        try {
            const response = await fetch(urls.replace, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrf,
                    Accept: 'application/json',
                },
                body: data,
            });
            const payload = await response.json().catch(() => ({}));

            if (!response.ok) {
                throw new Error((payload.errors || ['Gagal mengganti file.']).join('\n'));
            }

            toast(action === 'copy' ? 'Salinan berkas dibuat.' : 'Berkas diganti.');
            replaceModal?.hide();
            window.setTimeout(() => refresh({ preserveScroll: true }), 300);
        } catch (error) {
            toast(error.message, 'error');
        }
    };

    document.getElementById('media-replace-confirm')?.addEventListener('click', () => submitReplace('replace'));
    document.getElementById('media-replace-copy')?.addEventListener('click', () => submitReplace('copy'));

    const downloadPath = (path) => {
        const anchor = document.createElement('a');
        anchor.href = `${urls.download}?path=${encodeURIComponent(path)}`;
        anchor.click();
    };

    const compressPaths = async (paths) => {
        if (paths.length === 0) {
            return;
        }

        const first = filesByPath[paths[0]];
        const stamp = new Date().toISOString().slice(0, 16).replace(/[-:T]/g, '');
        const suggested = paths.length === 1 && first
            ? (first.name || 'arsip').replace(/\.[^.]+$/, '')
            : `arsip-${stamp}`;

        const name = await promptText({
            title: 'Buat Arsip ZIP',
            label: 'Nama arsip',
            value: suggested,
            placeholder: 'contoh: arsip-foto-kegiatan',
            confirmText: 'Buat ZIP',
        });

        if (!name) {
            return;
        }

        try {
            await requestJson(urls.compress, 'POST', {
                paths,
                folder: root.dataset.folder || '',
                name,
            });
            toast('Arsip ZIP dibuat.');
            await refresh({ preserveScroll: true });
        } catch (error) {
            toast(error.message, 'error');
        }
    };

    const deletePaths = async (paths) => {
        if (paths.length === 0) {
            return;
        }

        const confirmed = await confirmAction({
            title: 'Hapus File',
            message: `Hapus ${paths.length} file? File akan masuk ke trash.`,
            confirmText: 'Hapus',
            danger: true,
        });

        if (!confirmed) {
            return;
        }

        try {
            const payload = await requestJson(urls.delete, 'DELETE', { paths });

            if (payload.errors?.length) {
                toast(payload.errors.join('\n'), 'error');
            }

            if (payload.deleted?.length) {
                toast(`${payload.deleted.length} berkas dipindahkan ke sampah.`);
                await refresh({ preserveScroll: true });
            }
        } catch (error) {
            toast(error.message, 'error');
        }
    };

    const renameModalElement = document.getElementById('media-rename-modal');
    const renameModal = renameModalElement && window.bootstrap ? new window.bootstrap.Modal(renameModalElement) : null;

    const openRename = (meta) => {
        const pathField = document.getElementById('media-rename-path');
        const nameField = document.getElementById('media-rename-name');

        if (!pathField || !nameField || !renameModal) {
            return;
        }

        closeTransientOverlays();

        const extension = meta.extension ? `.${meta.extension}` : '';
        const base = extension && (meta.name || '').toLowerCase().endsWith(extension.toLowerCase())
            ? meta.name.slice(0, -extension.length)
            : (meta.name || '');

        pathField.value = meta.path;
        nameField.value = base;

        const extensionLabel = document.getElementById('media-rename-extension');

        if (extensionLabel) {
            extensionLabel.textContent = extension;
            extensionLabel.classList.toggle('d-none', extension === '');
        }

        renameModal.show();
    };

    document.getElementById('media-rename-save')?.addEventListener('click', async () => {
        try {
            await requestJson(urls.rename, 'PATCH', {
                path: document.getElementById('media-rename-path').value,
                name: document.getElementById('media-rename-name').value,
            });
            toast('Berkas diganti nama.');
            renameModal?.hide();
            await refresh();
        } catch (error) {
            toast(error.message, 'error');
        }
    });

    const transferModalElement = document.getElementById('media-transfer-modal');
    const transferModal = transferModalElement && window.bootstrap
        ? new window.bootstrap.Modal(transferModalElement)
        : null;

    const openTransfer = (mode, paths) => {
        const transferFolder = document.getElementById('media-transfer-folder');
        const transferMode = document.getElementById('media-transfer-mode');

        if (!transferModal || !transferFolder || !transferMode) {
            return;
        }

        closeTransientOverlays();

        const folders = parseDataset('folders', []);

        transferMode.value = mode;
        document.getElementById('media-transfer-title').textContent =
            mode === 'copy' ? 'Salin File' : 'Pindahkan File';
        transferFolder.innerHTML = '';

        folders.forEach((item) => {
            const option = document.createElement('option');
            option.value = item.path;
            option.textContent = item.label;

            if (item.path === (root.dataset.folder || '')) {
                option.selected = true;
            }

            transferFolder.appendChild(option);
        });

        transferFolder.dataset.paths = JSON.stringify(paths);
        transferModal.show();
    };

    document.getElementById('media-transfer-save')?.addEventListener('click', async () => {
        const transferFolder = document.getElementById('media-transfer-folder');
        const mode = document.getElementById('media-transfer-mode').value;
        const paths = JSON.parse(transferFolder.dataset.paths || '[]');

        try {
            const url = mode === 'copy' ? urls.copy : urls.move;
            const method = mode === 'copy' ? 'POST' : 'PATCH';
            await requestJson(url, method, { paths, folder: transferFolder.value });
            toast(mode === 'copy' ? 'Berkas disalin.' : 'Berkas dipindahkan.');
            transferModal?.hide();
            await refresh();
        } catch (error) {
            toast(error.message, 'error');
        }
    });

    fmDispatch = (action, path) => {
        const meta = filesByPath[path];

        if (!meta) {
            return;
        }

        switch (action) {
            case 'open':
                fmOpenPreview(path);
                break;
            case 'edit':
                fmOpenEditor(path);
                break;
            case 'crop':
                fmOpenCrop(path);
                break;
            case 'replace':
                fmOpenReplace(path);
                break;
            case 'download':
                downloadPath(path);
                break;
            case 'rename':
                openRename(meta);
                break;
            case 'move':
            case 'copy':
                openTransfer(action, [path]);
                break;
            case 'compress':
                compressPaths([path]);
                break;
            case 'favorite':
                fmToggleFavorite(path);
                break;
            case 'visibility':
                fmToggleVisibility(path);
                break;
            case 'copypath':
                copyText(path, 'Path disalin.');
                break;
            case 'delete':
                deletePaths([path]);
                break;
            default:
                break;
        }
    };

    fmBulk = (action, paths) => {
        if (paths.length === 0) {
            return;
        }

        switch (action) {
            case 'download':
                paths.forEach((path, index) => {
                    setTimeout(() => downloadPath(path), index * 300);
                });
                break;
            case 'move':
            case 'copy':
                openTransfer(action, paths);
                break;
            case 'compress':
                compressPaths(paths);
                break;
            case 'delete':
                deletePaths(paths);
                break;
            default:
                break;
        }
    };

    // Header helpers
    const createFolderFlow = async () => {
        const name = await promptText({
            title: 'Folder Baru',
            label: 'Nama folder',
            placeholder: 'contoh: banner-desa',
            confirmText: 'Buat',
        });

        if (!name) {
            return;
        }

        try {
            await requestJson(urls.folder, 'POST', { folder: root.dataset.folder || '', name });
            toast('Folder dibuat.');
            await refresh();
        } catch (error) {
            toast(error.message, 'error');
        }
    };

    const deleteFolderFlow = async (folderPath) => {
        const confirmed = await confirmAction({
            title: 'Hapus Folder',
            message: 'Hapus folder kosong ini?',
            confirmText: 'Hapus',
            danger: true,
        });

        if (!confirmed) {
            return;
        }

        try {
            await requestJson(urls.folderDelete, 'DELETE', { folder: folderPath });
            toast('Folder dihapus.');
            await refresh();
        } catch (error) {
            toast(error.message, 'error');
        }
    };

    root.addEventListener('click', (event) => {
        const copyPath = event.target.closest('#media-copy-path');

        if (copyPath) {
            const path = copyPath.dataset.path;

            if (path) {
                copyText(path, 'Path disalin.');
            }

            return;
        }

        if (event.target.closest('#media-new-folder')) {
            createFolderFlow();

            return;
        }

        if (event.target.closest('#media-new-upload')) {
            document.getElementById('media-upload')?.click();

            return;
        }

        const largestTrash = event.target.closest('[data-fm-trash-path]');

        if (largestTrash) {
            deletePaths([largestTrash.dataset.fmTrashPath]);
            return;
        }

        const folderDelete = event.target.closest('.media-folder-delete');

        if (folderDelete) {
            deleteFolderFlow(folderDelete.dataset.folder);
        }
    });

    // Details actions
    document.getElementById('media-details-copy')?.addEventListener('click', async (event) => {
        const url = event.currentTarget.dataset.url;

        if (url) {
            await copyText(url, 'URL disalin.');
        }
    });

    document.getElementById('media-details-favorite')?.addEventListener('click', () => {
        if (window.fmShell?.activePath) {
            fmToggleFavorite(window.fmShell.activePath);
        }
    });

    // Upload
    let uploadInput = document.getElementById('media-upload');

    const uploadFile = (file, index) => new Promise((resolve, reject) => {
        const xhr = new XMLHttpRequest();
        xhr.open('POST', urls.upload);
        xhr.setRequestHeader('X-CSRF-TOKEN', csrf);
        xhr.setRequestHeader('Accept', 'application/json');

        const updateItem = (patch) => {
            const shell = window.fmShell;

            if (!shell || !shell.upload.items[index]) {
                return;
            }

            Object.assign(shell.upload.items[index], patch);
        };

        xhr.upload.onprogress = (event) => {
            if (!event.lengthComputable) {
                return;
            }

            const percent = Math.round((event.loaded / event.total) * 100);
            updateItem({ progress: percent, label: `${percent}%` });
        };

        xhr.onload = () => {
            let payload = {};

            try {
                payload = JSON.parse(xhr.responseText);
            } catch (error) {
                // ignore
            }

            if (xhr.status >= 200 && xhr.status < 300) {
                resolve(payload);
            } else {
                reject(new Error((payload.errors || ['Upload gagal.']).join('\n')));
            }
        };

        xhr.onerror = () => reject(new Error('Upload gagal.'));

        const data = new FormData();
        data.append('file', file);
        data.append('folder', root.dataset.folder || '');
        xhr.send(data);
    });

    const uploadFiles = async (fileListInput) => {
        const incoming = Array.from(fileListInput || []);

        if (incoming.length === 0) {
            return;
        }

        const allowed = (root.dataset.allowedExtensions || '')
            .toLowerCase()
            .split(',')
            .map((extension) => extension.trim().replace(/^\./, ''))
            .filter(Boolean);
        const maxKb = Number(root.dataset.maxUploadKb || 0) || 0;
        const validationErrors = [];
        const files = incoming.filter((file) => {
            const extension = (file.name.split('.').pop() || '').toLowerCase();

            if (allowed.length > 0 && !allowed.includes(extension)) {
                validationErrors.push(`${file.name}: tipe berkas tidak didukung.`);

                return false;
            }

            if (maxKb > 0 && file.size > maxKb * 1024) {
                validationErrors.push(`${file.name}: ukuran melebihi ${maxKb} KB.`);

                return false;
            }

            return true;
        });

        if (validationErrors.length > 0) {
            toast(validationErrors.join('\n'), 'error');
        }

        if (files.length === 0) {
            return;
        }

        if (uploadInput) {
            uploadInput.value = '';
        }

        if (window.fmShell) {
            window.fmShell.upload.items = files.map((file) => ({
                name: file.name,
                status: 'pending',
                label: 'Menunggu',
                progress: 0,
                error: '',
            }));
            window.fmShell.upload.done = 0;
            window.fmShell.upload.active = true;
        }

        const errors = [];

        for (let index = 0; index < files.length; index++) {
            if (window.fmShell?.upload.items[index]) {
                window.fmShell.upload.items[index].status = 'uploading';
                window.fmShell.upload.items[index].label = '0%';
            }

            try {
                await uploadFile(files[index], index);

                if (window.fmShell?.upload.items[index]) {
                    window.fmShell.upload.items[index].status = 'done';
                    window.fmShell.upload.items[index].progress = 100;
                    window.fmShell.upload.items[index].label = 'Selesai';
                }
            } catch (error) {
                errors.push(`${files[index].name}: ${error.message}`);

                if (window.fmShell?.upload.items[index]) {
                    window.fmShell.upload.items[index].status = 'error';
                    window.fmShell.upload.items[index].label = 'Gagal';
                    window.fmShell.upload.items[index].error = error.message;
                }
            }

            if (window.fmShell) {
                window.fmShell.upload.done = (window.fmShell.upload.done || 0) + 1;
            }
        }

        if (errors.length > 0) {
            toast(errors.join('\n'), 'error');
        } else {
            toast(`${files.length} berkas diunggah.`);
        }

        if (window.fmShell) {
            window.fmShell.upload.active = false;
        }

        setTimeout(() => refresh({ preserveScroll: true }), errors.length > 0 ? 2400 : 1000);
    };

    root.addEventListener('change', (event) => {
        if (event.target.id === 'media-upload') {
            uploadFiles(event.target.files);
        }
    });

    let dragDepth = 0;

    const canUpload = () => Boolean(document.getElementById('media-upload'));

    ['dragenter', 'dragover'].forEach((name) => {
        root.addEventListener(name, (event) => {
            if (!canUpload()) {
                return;
            }

            event.preventDefault();

            if (name === 'dragenter') {
                dragDepth++;
            }

            if (window.fmShell) {
                window.fmShell.dragActive = true;
            }
        });
    });

    ['dragleave', 'drop'].forEach((name) => {
        root.addEventListener(name, (event) => {
            if (!canUpload()) {
                return;
            }

            event.preventDefault();

            if (name === 'dragleave') {
                dragDepth = Math.max(0, dragDepth - 1);
            } else {
                dragDepth = 0;
            }

            if (dragDepth === 0 && window.fmShell) {
                window.fmShell.dragActive = false;
            }
        });
    });

    root.addEventListener('drop', (event) => {
        if (canUpload() && event.dataTransfer?.files?.length) {
            uploadFiles(event.dataTransfer.files);
        }
    });

    // Keyboard shortcuts
    document.addEventListener('keydown', (event) => {
        const shell = window.fmShell;
        const activeElement = document.activeElement;
        const typing = ['INPUT', 'TEXTAREA', 'SELECT'].includes(activeElement?.tagName)
            || activeElement?.isContentEditable;

        if (!shell) {
            return;
        }

        if (event.key === '/' && !typing) {
            event.preventDefault();
            document.getElementById('media-search')?.focus();
            return;
        }

        if (event.key === 'Escape') {
            shell.menu.open = false;
            shell.detailsOpen = false;
            shell.clearSelection();
            return;
        }

        if (typing) {
            return;
        }

        if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'a') {
            event.preventDefault();
            shell.toggleAll(true);
            return;
        }

        if (event.key === 'Delete' && shell.selected.length > 0) {
            event.preventDefault();

            if (shell.canManageSelection) {
                fmBulk('delete', [...shell.selected]);
            } else {
                toast('Sebagian berkas tidak dapat dihapus.', 'warning');
            }

            return;
        }

        if (event.key === 'F2') {
            const path = shell.activePath || shell.selected[0];
            const meta = path ? filesByPath[path] : null;

            if (meta?.can_manage) {
                event.preventDefault();
                openRename(meta);
            }

            return;
        }

        if (event.key === 'Enter') {
            const path = shell.activePath || shell.selected[0];

            if (path) {
                event.preventDefault();
                fmShowDetails(path);
            }
        }
    });

    // Close the context menu before click handlers can stop propagation.
    document.addEventListener('pointerdown', (event) => {
        const shell = window.fmShell;

        if (!shell?.menu.open) {
            return;
        }

        if (!(event.target instanceof Element)) {
            shell.menu.open = false;

            return;
        }

        if (event.target.closest('.fm-context-menu') || event.target.closest('[data-fm-menu-trigger]')) {
            return;
        }

        shell.menu.open = false;
    }, true);

    window.addEventListener('resize', () => {
        if (window.fmShell?.menu.open) {
            window.fmShell.menu.open = false;
        }
    });

    const mobileQuery = window.matchMedia('(max-width: 991.98px)');
    const handleSidebarViewport = (event) => {
        if (event.matches && window.fmShell) {
            window.fmShell.sidebarOpen = false;
        }
    };

    if (mobileQuery.addEventListener) {
        mobileQuery.addEventListener('change', handleSidebarViewport);
    } else {
        mobileQuery.addListener(handleSidebarViewport);
    }

    window.addEventListener('scroll', (event) => {
        if (event.target instanceof Element && event.target.closest('.fm-context-menu')) {
            return;
        }

        if (window.fmShell?.menu.open) {
            window.fmShell.menu.open = false;
        }
    }, true);
}
