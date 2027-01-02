(() => {
    const menu = document.getElementById('rk-mobile-menu');
    const summary = menu?.querySelector('summary');
    if (menu && summary) {
        menu.querySelectorAll('a').forEach(link => link.addEventListener('click', () => { menu.open = false; }));
        document.addEventListener('click', event => {
            if (menu.open && !menu.contains(event.target)) menu.open = false;
        });
        document.addEventListener('keydown', event => {
            if (event.key === 'Escape' && menu.open) {
                menu.open = false;
                summary.focus();
            }
        });
        // Don't leave the dropdown expanded when switching between desktop and mobile.
        const desktop = window.matchMedia('(min-width: 821px)');
        const closeOnDesktop = () => { if (desktop.matches) menu.open = false; };
        if (desktop.addEventListener) desktop.addEventListener('change', closeOnDesktop);
        else if (desktop.addListener) desktop.addListener(closeOnDesktop);
    }

    const dialog = document.getElementById('rk-room-video-dialog');
    if (!dialog || typeof dialog.showModal !== 'function') return;
    const video = dialog.querySelector('video');
    const title = dialog.querySelector('h2');
    const detail = dialog.querySelector('[data-room-video-detail]');
    const error = dialog.querySelector('.rk-room-video-error');
    let opener = null;

    const stop = () => {
        video.pause();
        video.removeAttribute('src');
        video.load();
        document.documentElement.classList.remove('rk-room-video-open');
    };
    const close = () => {
        if (dialog.open) dialog.close();
    };
    dialog.querySelector('[data-room-video-close]').addEventListener('click', close);
    dialog.addEventListener('close', () => {
        if (dialog.open) return;
        stop();
        if (opener?.isConnected) opener.focus({preventScroll:true});
        opener = null;
    });
    dialog.addEventListener('click', event => {
        if (event.target !== dialog) return;
        const rect = dialog.getBoundingClientRect();
        if (event.clientX < rect.left || event.clientX > rect.right || event.clientY < rect.top || event.clientY > rect.bottom) close();
    });
    video.addEventListener('error', () => {
        if (dialog.open && video.hasAttribute('src')) error.hidden = false;
    });
    document.querySelectorAll('[data-room-video-url]').forEach(link => {
        link.addEventListener('click', event => {
            // Keep regular modified-click navigation and the detail-page fallback.
            if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || event.button !== 0) return;
            if (dialog.open) return;
            if (menu) menu.open = false;
            try { dialog.showModal(); } catch (_) { return; }
            event.preventDefault();
            opener = link;
            error.hidden = true;
            title.textContent = link.dataset.roomVideoTitle;
            video.setAttribute('aria-label', link.dataset.roomVideoTitle);
            detail.href = link.href;
            document.documentElement.classList.add('rk-room-video-open');
            video.src = link.dataset.roomVideoUrl;
            // Playback is requested synchronously from the visitor's own tap/click.
            // If a browser disallows it, the native Play control remains available.
            const playback = video.play();
            if (playback && typeof playback.catch === 'function') playback.catch(() => {
                if (dialog.open && video.error) error.hidden = false;
            });
        });
    });
    window.addEventListener('pagehide', () => {
        if (dialog.open) {
            dialog.close();
            stop();
        }
    });
})();
