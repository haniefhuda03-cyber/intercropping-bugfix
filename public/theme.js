// Apply only known display preferences before the first paint.
(() => {
    const root = document.documentElement;
    const dark = matchMedia('(prefers-color-scheme: dark)');
    const reduced = matchMedia('(prefers-reduced-motion: reduce)');
    const defaults = {theme:'system', size:'100', contrast:false, links:false, motion:false, bars:false, native:false};
    const prefs = {...defaults};
    const prefix = 'intercropping.';

    function read() {
        try {
            for (const key in prefs) {
                const value = localStorage.getItem(prefix + key);
                if (key === 'theme') prefs.theme = ['light','dark'].includes(value) ? value : 'system';
                else if (key === 'size') prefs.size = ['115','130'].includes(value) ? value : '100';
                else prefs[key] = value === 'true';
            }
        } catch { /* Keep in-memory choices when storage is blocked. */ }
        apply();
    }

    function apply() {
        const theme = prefs.theme === 'system' ? (dark.matches ? 'dark' : 'light') : prefs.theme;
        if (root.dataset.theme !== theme) root.dataset.theme = theme;
        root.dataset.size = prefs.size;
        root.toggleAttribute('data-contrast', prefs.contrast);
        root.toggleAttribute('data-links', prefs.links);
        root.toggleAttribute('data-native', prefs.native);
        root.toggleAttribute('data-bars', prefs.bars);
        root.toggleAttribute('data-still', prefs.motion || reduced.matches);
        for (const field of document.querySelectorAll('#theme input, #preferences input')) {
            const value = prefs[field.name];
            field.checked = field.type === 'radio' ? value === field.value : value;
            if (field.name === 'motion') {
                field.disabled = reduced.matches;
                field.checked ||= reduced.matches;
                document.querySelector('.system-motion').hidden = !reduced.matches;
            }
        }
    }

    function save(key, value) {
        prefs[key] = value;
        try { localStorage.setItem(prefix + key, value); } catch { /* Local to this page. */ }
    }

    read();
    if (location.pathname === '/' && !location.hash && !root.hasAttribute('data-still')) {
        try {
            if (!sessionStorage.getItem('intercropping.welcome')) {
                sessionStorage.setItem('intercropping.welcome','1');
                root.setAttribute('data-dawn','');
                const skip = () => root.removeAttribute('data-dawn');
                for (const type of ['pointerdown','keydown','wheel','touchstart']) {
                    addEventListener(type, skip, {once:true,passive:true});
                }
                setTimeout(skip, 1450);
            }
        } catch { /* The page also works without storage. */ }
    }
    dark.addEventListener('change', apply);
    reduced.addEventListener('change', apply);
    addEventListener('storage', event => {
        if (!event.key || event.key.startsWith(prefix)) read();
    });
    document.addEventListener('DOMContentLoaded', () => {
        const dialog = document.querySelector('#preferences');
        const dock = document.querySelector('#theme-dock');
        const themes = document.querySelector('#theme');
        const trigger = document.querySelector('#access');
        apply();
        trigger.onclick = () => {
            const box = trigger.getBoundingClientRect();
            dialog.style.setProperty('--edge-right', Math.max(12, innerWidth - box.right) + 'px');
            dialog.style.setProperty('--edge-top', Math.min(box.bottom + 12, innerHeight * .16) + 'px');
            document.querySelector('#theme-slot').append(themes);
            dialog.showModal();
        };
        dialog.onclose = () => {
            dock.append(themes);
            trigger.focus({preventScroll:true});
        };
        dialog.onclick = event => {
            if (event.target !== dialog) return;
            const {left,right,top,bottom} = dialog.getBoundingClientRect();
            if (event.clientX < left || event.clientX > right || event.clientY < top || event.clientY > bottom) dialog.close();
        };
        document.addEventListener('change', ({target}) => {
            if (!target.matches('#theme input, #preferences input')) return;
            save(target.name, target.type === 'radio' ? target.value : target.checked);
            apply();
        });
        document.querySelector('#restore').onclick = () => {
            for (const key in defaults) save(key, defaults[key]);
            apply();
        };
    });
})();
