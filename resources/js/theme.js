/**
 * Light / dark theme. The first paint is handled by the inline script in
 * components/head.blade.php; this wires the toggle buttons ([data-theme-toggle])
 * and follows the device setting while the choice is "auto".
 */
const KEY = 'nacvs-theme';
const ORDER = ['auto', 'light', 'dark'];
const LABELS = { auto: 'Theme: match device', light: 'Theme: light', dark: 'Theme: dark' };
const media = window.matchMedia('(prefers-color-scheme: dark)');

const read = () => {
    try { return localStorage.getItem(KEY) || 'auto'; } catch { return 'auto'; }
};

const apply = (choice) => {
    const dark = choice === 'dark' || (choice === 'auto' && media.matches);
    const root = document.documentElement;
    root.setAttribute('data-bs-theme', dark ? 'dark' : 'light');
    root.setAttribute('data-theme-choice', choice);
    document.querySelectorAll('[data-theme-toggle]').forEach((btn) => {
        btn.setAttribute('aria-label', LABELS[choice]);
        btn.setAttribute('title', LABELS[choice]);
    });
    // Charts read colours from CSS variables when drawn; let them redraw
    window.dispatchEvent(new CustomEvent('nacvs:theme-change', { detail: { dark } }));
};

export function initTheme() {
    let current = read();
    apply(current);

    document.querySelectorAll('[data-theme-toggle]').forEach((btn) => {
        btn.addEventListener('click', () => {
            current = ORDER[(ORDER.indexOf(current) + 1) % ORDER.length];
            try { localStorage.setItem(KEY, current); } catch { /* private mode: still switch for this page */ }
            apply(current);
        });
    });

    media.addEventListener('change', () => {
        if (current === 'auto') apply('auto');
    });
}
