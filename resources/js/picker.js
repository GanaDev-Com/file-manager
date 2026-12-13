const config = window.FileManagerPickerConfig || {};
const browseUrl = config.browseUrl;

const extensionOf = (url) => {
    const clean = url.split('?')[0].split('#')[0];
    return clean.split('.').pop().toLowerCase();
};

const renderPreview = (holder, urls) => {
    holder.innerHTML = '';

    if (!urls.length) {
        const empty = document.createElement('div');
        empty.className = 'text-muted p-2';
        empty.textContent = 'Belum ada file dipilih.';
        holder.appendChild(empty);
        return;
    }

    urls.forEach((url) => {
        if (!url) {
            return;
        }

        const wrapper = document.createElement('div');
        wrapper.className = holder.dataset.preview === 'compact'
            ? 'fm-picker-preview-item'
            : 'preview-image col-12 col-md-6';
        const extension = extensionOf(url);

        if (['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp', 'svg'].includes(extension)) {
            const image = document.createElement('img');
            image.src = url;
            image.alt = '';
            image.loading = 'lazy';
            wrapper.appendChild(image);
        } else if (['mp4', 'webm', 'ogg'].includes(extension)) {
            const video = document.createElement('video');
            video.width = 320;
            video.controls = true;
            const source = document.createElement('source');
            source.src = url;
            source.type = `video/${extension}`;
            video.appendChild(source);
            wrapper.appendChild(video);
        } else {
            const link = document.createElement('a');
            link.href = url;
            link.target = '_blank';
            link.rel = 'noopener noreferrer';
            link.textContent = url.split('/').pop();
            wrapper.appendChild(link);
        }

        holder.appendChild(wrapper);
    });
};

const bind = () => {
    if (!browseUrl) {
        return;
    }

    const initialValues = new Map();
    const initialPreviews = new Map();

    document.querySelectorAll('[id^=thumbnail]').forEach((input) => {
        initialValues.set(input.id, input.value);
    });

    document.querySelectorAll('[id^=holder]').forEach((holder) => {
        initialPreviews.set(holder.id, holder.innerHTML);
    });

    const normalizeExtensions = (value) => (value || '')
        .toLowerCase()
        .split(',')
        .map((extension) => extension.trim().replace(/^\./, ''))
        .filter(Boolean);

    const openPicker = (inputId, holderId, multiple, extensions, max) => {
        const url = new URL(browseUrl, window.location.origin);
        url.searchParams.set('picker', '1');
        url.searchParams.set('multiple', multiple ? '1' : '0');
        url.searchParams.set('target', inputId);
        url.searchParams.set('holder', holderId);
        url.searchParams.set('type', extensions.length ? 'Files' : 'Images');

        if (extensions.length) {
            url.searchParams.set('extensions', extensions.join(','));
        }

        if (max) {
            url.searchParams.set('max', String(max));
        }

        window.open(url.toString(), 'file-manager-picker', 'width=1100,height=760');
    };

    document.querySelectorAll('[data-fm-picker]').forEach((button) => {
        const inputId = button.dataset.input;
        const holderId = button.dataset.holder;

        if (!inputId || !holderId) {
            return;
        }

        button.addEventListener('click', (event) => {
            event.preventDefault();

            openPicker(
                inputId,
                holderId,
                button.dataset.multiple === '1' || button.dataset.multiple === 'true',
                normalizeExtensions(button.dataset.extensions),
                Number(button.dataset.max || 0) || null,
            );
        });
    });

    document.querySelectorAll('[id^=lfm]').forEach((button, index) => {
        const suffix = button.id.match(/^lfm(\d+)$/)?.[1] ?? String(index + 1);
        const inputId = button.dataset.input || `thumbnail${suffix}`;
        const inputSuffix = inputId.match(/^thumbnail(\d+)$/)?.[1] ?? suffix;
        const holderId = button.dataset.holder || `holder${inputSuffix}`;
        const multiple = button.dataset.multiple === 'true';
        const extensions = normalizeExtensions(button.dataset.extensions || button.dataset.accept);

        button.addEventListener('click', (event) => {
            event.preventDefault();

            openPicker(inputId, holderId, multiple, extensions, null);
        });
    });

    window.addEventListener('message', (event) => {
        if (event.origin !== window.location.origin) {
            return;
        }

        const data = event.data || {};

        if (data.type !== 'file-manager:selected' || !data.target) {
            return;
        }

        const input = document.getElementById(data.target);

        if (!input) {
            return;
        }

        const urls = Array.isArray(data.urls) ? data.urls : [data.urls];
        input.value = urls.join(',');
        input.dispatchEvent(new Event('change', { bubbles: true }));

        const holderElement = document.getElementById(data.holder || '');

        if (holderElement) {
            renderPreview(holderElement, urls);
        }
    });

    document.querySelectorAll('button[type="reset"]').forEach((button) => {
        button.addEventListener('click', () => {
            document.querySelectorAll('[id^=thumbnail]').forEach((input) => {
                if (initialValues.has(input.id)) {
                    input.value = initialValues.get(input.id);
                }
            });

            document.querySelectorAll('[id^=holder]').forEach((holder) => {
                if (initialPreviews.has(holder.id)) {
                    holder.innerHTML = initialPreviews.get(holder.id);
                }
            });
        });
    });
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', bind);
} else {
    bind();
}
