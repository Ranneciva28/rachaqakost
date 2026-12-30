(() => {
    const form = document.querySelector('[data-announcement-form]');
    if (form) {
        const type = form.elements.announcement_type;
        const duration = form.elements.announcement_duration;
        const image = form.elements.announcement_image;
        const end = form.elements.announcement_end;
        const label = form.elements.announcement_cta_label;
        const url = form.elements.announcement_cta_url;
        const sync = () => {
            const withImage = type.value === 'image';
            const limited = duration.value === 'until';
            form.querySelector('[data-announcement-image]').hidden = !withImage;
            image.disabled = !withImage;
            image.required = withImage && form.dataset.hasImage !== '1';
            form.elements.announcement_message.required = !withImage;
            form.querySelector('[data-announcement-message-hint]').textContent = withImage ? '(opsional)' : '';
            form.querySelector('[data-announcement-end]').hidden = !limited;
            end.disabled = !limited;
            end.required = limited;
            label.required = Boolean(url.value.trim());
            url.required = Boolean(label.value.trim());
        };
        form.addEventListener('change', sync);
        form.addEventListener('input', sync);
        sync();
    }

    const dialog = document.querySelector('#rk-announcement');
    if (!dialog || typeof dialog.showModal !== 'function') return;
    const key = 'rk-announcement-dismissed';
    const revision = dialog.dataset.announcementRevision;
    try {
        if (sessionStorage.getItem(key) === revision) return;
    } catch (_) { /* The close button still works if storage is unavailable. */ }

    const remember = () => {
        try { sessionStorage.setItem(key, revision); } catch (_) {}
    };
    const dismiss = () => {
        remember();
        if (dialog.open) dialog.close();
    };
    dialog.querySelector('[data-announcement-close]').addEventListener('click', dismiss);
    dialog.querySelector('[data-announcement-cta]')?.addEventListener('click', dismiss);
    dialog.addEventListener('cancel', remember);
    dialog.addEventListener('close', () => {
        document.documentElement.classList.remove('rk-announcement-open');
    });
    dialog.addEventListener('click', event => {
        if (event.target !== dialog) return;
        const bounds = dialog.getBoundingClientRect();
        if (event.clientX < bounds.left || event.clientX > bounds.right || event.clientY < bounds.top || event.clientY > bounds.bottom) dismiss();
    });
    dialog.showModal();
    document.documentElement.classList.add('rk-announcement-open');
})();
