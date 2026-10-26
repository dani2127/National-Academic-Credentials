/**
 * Behaviour for the signed-in app shell (layouts/nacvs.blade.php).
 * Safe to run on any page: it does nothing when the elements are absent.
 */
export function initLayout() {
    // Mobile sidebar: the hamburger opens it together with the dark overlay;
    // the overlay and any menu link close both. (The old markup called a
    // closeSidebar() function that didn't exist, and nothing showed the overlay.)
    const toggleBtn = document.getElementById('sidebarToggle');
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebarOverlay');

    const setOpen = (open) => {
        sidebar?.classList.toggle('open', open);
        overlay?.classList.toggle('visible', open);
    };

    toggleBtn?.addEventListener('click', () => setOpen(!sidebar?.classList.contains('open')));
    // The "Menu" button in the phone bottom bar
    document.querySelectorAll('[data-open-sidebar]').forEach((el) => {
        el.addEventListener('click', () => setOpen(true));
    });
    document.querySelectorAll('[data-close-sidebar]').forEach((el) => {
        el.addEventListener('click', () => setOpen(false));
    });
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') setOpen(false);
    });

    // Dialogs that must reopen after a failed submit (e.g. wrong password on Profile → Delete Account)
    document.querySelectorAll('.modal[data-show-on-load]').forEach((el) => {
        window.bootstrap.Modal.getOrCreateInstance(el).show();
    });

    // Auto-dismiss flash messages after 5 seconds
    setTimeout(() => {
        document.querySelectorAll('.alert.fade.show').forEach((el) => {
            window.bootstrap.Alert.getOrCreateInstance(el).close();
        });
    }, 5000);
}
