// Blocking, same-origin script before CSS, including when storage is unavailable.
(() => {
    const key = 'intercropping.theme';
    const dark = matchMedia('(prefers-color-scheme: dark)');
    let choice;
    function apply(value) {
        choice = ['light', 'dark'].includes(value) ? value : 'system';
        document.documentElement.dataset.theme = choice === 'system' ? (dark.matches ? 'dark' : 'light') : choice;
        const picker = document.getElementById('theme');
        if (picker) picker.value = choice;
    }
    try { apply(localStorage.getItem(key)); } catch { apply(); }
    dark.addEventListener('change', () => apply(choice));
    addEventListener('storage', e => { if (e.key === key || !e.key) apply(e.newValue); });
    document.addEventListener('DOMContentLoaded', () => {
        apply(choice);
        document.getElementById('theme').onchange = e => {
            apply(e.target.value);
            try { localStorage.setItem(key, choice); } catch { /* Use this page's choice. */ }
        };
    });
})();
