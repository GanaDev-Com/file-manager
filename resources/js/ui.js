let toastRoot = null;

const ensureRoot = () => {
    if (!toastRoot) {
        toastRoot = document.createElement('div');
        toastRoot.className = 'fm-toast-stack';
        toastRoot.setAttribute('role', 'status');
        toastRoot.setAttribute('aria-live', 'polite');
        document.body.appendChild(toastRoot);
    }

    return toastRoot;
};

export const toast = (message, type = 'success') => {
    const root = ensureRoot();
    const item = document.createElement('div');
    item.className = `fm-toast fm-toast-${type}`;
    item.textContent = message;
    root.appendChild(item);

    window.setTimeout(() => {
        item.classList.add('fm-toast-out');
        window.setTimeout(() => item.remove(), 200);
    }, 3200);
};

const createOverlay = () => {
    const overlay = document.createElement('div');
    overlay.className = 'fm-dialog-overlay';
    document.body.appendChild(overlay);

    return overlay;
};

const closeOverlay = (overlay) => {
    overlay.classList.add('fm-dialog-out');
    window.setTimeout(() => overlay.remove(), 150);
};

export const confirmAction = ({
    title = 'Konfirmasi',
    message = 'Lanjutkan?',
    confirmText = 'Ya',
    cancelText = 'Batal',
    danger = false,
} = {}) => new Promise((resolve) => {
    const overlay = createOverlay();
    const dialog = document.createElement('div');
    dialog.className = 'fm-dialog';
    dialog.setAttribute('role', 'dialog');
    dialog.setAttribute('aria-modal', 'true');
    dialog.innerHTML = `
        <div class="fm-dialog-title"></div>
        <div class="fm-dialog-message"></div>
        <div class="fm-dialog-actions">
            <button type="button" class="fm-btn fm-btn-light" data-cancel></button>
            <button type="button" class="fm-btn ${danger ? 'fm-btn-danger' : 'fm-btn-primary'}" data-confirm></button>
        </div>
    `;
    dialog.querySelector('.fm-dialog-title').textContent = title;
    dialog.querySelector('.fm-dialog-message').textContent = message;
    dialog.querySelector('[data-cancel]').textContent = cancelText;
    dialog.querySelector('[data-confirm]').textContent = confirmText;
    overlay.appendChild(dialog);

    let onKey = null;

    const finish = (value) => {
        if (onKey) {
            document.removeEventListener('keydown', onKey);
            onKey = null;
        }

        closeOverlay(overlay);
        resolve(value);
    };

    dialog.querySelector('[data-cancel]').addEventListener('click', () => finish(false));
    dialog.querySelector('[data-confirm]').addEventListener('click', () => finish(true));
    overlay.addEventListener('click', (event) => {
        if (event.target === overlay) {
            finish(false);
        }
    });

    onKey = (event) => {
        if (event.key === 'Escape') {
            finish(false);
        }
    };
    document.addEventListener('keydown', onKey);

    dialog.querySelector('[data-confirm]').focus();
});

export const promptText = ({
    title = 'Input',
    label = '',
    value = '',
    placeholder = '',
    confirmText = 'Simpan',
    cancelText = 'Batal',
} = {}) => new Promise((resolve) => {
    const overlay = createOverlay();
    const dialog = document.createElement('div');
    dialog.className = 'fm-dialog';
    dialog.setAttribute('role', 'dialog');
    dialog.setAttribute('aria-modal', 'true');
    dialog.innerHTML = `
        <div class="fm-dialog-title"></div>
        <label class="fm-dialog-label"></label>
        <input type="text" class="fm-dialog-input">
        <div class="fm-dialog-actions">
            <button type="button" class="fm-btn fm-btn-light" data-cancel></button>
            <button type="button" class="fm-btn fm-btn-primary" data-confirm></button>
        </div>
    `;
    dialog.querySelector('.fm-dialog-title').textContent = title;
    dialog.querySelector('.fm-dialog-label').textContent = label;
    const input = dialog.querySelector('.fm-dialog-input');
    input.value = value;
    input.placeholder = placeholder;
    dialog.querySelector('[data-cancel]').textContent = cancelText;
    dialog.querySelector('[data-confirm]').textContent = confirmText;
    overlay.appendChild(dialog);

    const finish = (result) => {
        closeOverlay(overlay);
        resolve(result);
    };

    dialog.querySelector('[data-cancel]').addEventListener('click', () => finish(null));
    dialog.querySelector('[data-confirm]').addEventListener('click', () => finish(input.value));
    input.addEventListener('keydown', (event) => {
        if (event.key === 'Enter') {
            finish(input.value);
        }
        if (event.key === 'Escape') {
            finish(null);
        }
    });
    overlay.addEventListener('click', (event) => {
        if (event.target === overlay) {
            finish(null);
        }
    });

    input.focus();
    input.select();
});
