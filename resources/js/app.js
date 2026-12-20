// Dialogs: data-open="id" opens one; data-close or a tap outside closes it
document.querySelectorAll('[data-open]').forEach((button) => {
    button.addEventListener('click', () => {
        document.querySelector('dialog[open]')?.close();
        document.getElementById(button.dataset.open).showModal();
    });
});
document.querySelectorAll('dialog').forEach((dialog) => {
    dialog.addEventListener('click', (event) => {
        if (event.target === dialog || event.target.closest('[data-close]')) dialog.close();
    });
});

// Delete dialog
const deleteDialog = document.getElementById('delete-dialog');
document.querySelectorAll('[data-delete]').forEach((button) => {
    button.addEventListener('click', () => {
        const form = deleteDialog.querySelector('form');
        form.reset();
        form.action = button.dataset.delete;
        deleteDialog.querySelector('[data-delete-name]').textContent = button.dataset.name;
        deleteDialog.querySelector('[data-delete-note]').textContent = button.dataset.note ?? '';
        deleteDialog.showModal();
        form.elements.delete_password.focus();
    });
});

// Install as an app
if ('serviceWorker' in navigator && window.isSecureContext) {
    navigator.serviceWorker.register('/sw.js').catch(() => {});
}

const install = document.getElementById('install');
if (install) {
    const ua = navigator.userAgent;
    const ios = /iPhone|iPad|iPod/.test(ua) || (/Macintosh/.test(ua) && navigator.maxTouchPoints > 1);
    const macSafari = !ios && /Macintosh/.test(ua) && /Safari/.test(ua) && !/Chrome|Chromium|Edg|OPR|Firefox/.test(ua);
    const mobile = ios || /Android/.test(ua);
    const installed = matchMedia('(display-mode: standalone)').matches || navigator.standalone === true;
    const dismissedAt = Number(localStorage.getItem('install-dismissed') || 0);
    const dismissed = Date.now() - dismissedAt < 30 * 24 * 60 * 60 * 1000;
    let promptEvent = null;

    const labels = install.dataset;
    install.querySelector('[data-install-label]').textContent = mobile ? labels.labelMobile : macSafari ? labels.labelMac : labels.labelDesktop;
    const show = () => {
        if (!installed && !dismissed) install.hidden = false;
    };

    // Chrome, Edge, Samsung Internet: the browser's own install prompt
    window.addEventListener('beforeinstallprompt', (event) => {
        event.preventDefault();
        promptEvent = event;
        show();
    });
    // Safari has no prompt; a guide with the steps opens instead
    if (ios || macSafari) {
        const guide = document.getElementById('install-guide');
        guide.querySelector('[data-guide=ios]').hidden = !ios;
        guide.querySelector('[data-guide=mac]').hidden = ios;
        guide.querySelector('h2').textContent = ios ? labels.labelMobile : labels.labelMac;
        show();
    }

    install.querySelector('[data-install]').addEventListener('click', async () => {
        if (promptEvent) {
            promptEvent.prompt();
            const { outcome } = await promptEvent.userChoice;
            promptEvent = null;
            if (outcome === 'accepted') install.hidden = true;
        } else if (ios || macSafari) {
            document.getElementById('install-guide').showModal();
        }
    });
    install.querySelector('[data-install-dismiss]').addEventListener('click', () => {
        localStorage.setItem('install-dismissed', String(Date.now()));
        install.hidden = true;
    });
    window.addEventListener('appinstalled', () => (install.hidden = true));
}

// Month strip: centre the selected month
const strip = document.querySelector('[data-month-strip]');
const current = strip?.querySelector('[aria-current]');
if (current) strip.scrollLeft = current.offsetLeft - (strip.clientWidth - current.offsetWidth) / 2;

// Filters that submit when a choice changes
document.querySelectorAll('[data-auto-submit]').forEach((form) => {
    form.addEventListener('change', () => form.requestSubmit());
});

// Forms that ask for confirmation, and double-submit protection
document.addEventListener('submit', (event) => {
    const form = event.target;
    if (form.dataset.confirm && !window.confirm(form.dataset.confirm)) {
        event.preventDefault();
        return;
    }
    if (form.method === 'post') {
        // A disabled button is not sent, so keep the value of the one that was pressed.
        const { submitter } = event;
        if (submitter?.name) {
            const input = Object.assign(document.createElement('input'), { type: 'hidden', name: submitter.name, value: submitter.value });
            form.append(input);
        }
        form.querySelectorAll('button:not([type=button])').forEach((button) => (button.disabled = true));
    }
});

// Unlock buttons on a page restored with the back button
window.addEventListener('pageshow', (event) => {
    if (!event.persisted) return;
    document.querySelector('dialog[open]')?.close();
    document.querySelectorAll('form[method=post] button:disabled').forEach((button) => (button.disabled = false));
});
