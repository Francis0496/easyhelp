document.addEventListener('DOMContentLoaded', () => {
    const navigation = document.querySelector('.nav-disclosure');
    const mobile = window.matchMedia('(max-width: 700px)');

    const syncNavigation = () => {
        if (!navigation) {
            return;
        }

        navigation.open = !mobile.matches;
    };

    syncNavigation();
    mobile.addEventListener('change', syncNavigation);
    const normalizePath = (value) => value.replace(/\/+$/, '') || '/';
    const currentPath = normalizePath(window.location.pathname);
    const navCandidates = [...document.querySelectorAll('.nav-links a[href]')]
        .map((link) => ({ link, path: normalizePath(new URL(link.href, window.location.origin).pathname) }))
        .filter(({ path }) => path === currentPath || (path !== '/easyhelp' && currentPath.startsWith(`${path}/`)))
        .sort((a, b) => b.path.length - a.path.length);
    if (navCandidates[0]) navCandidates[0].link.setAttribute('aria-current', 'page');

    const sidebar = document.querySelector('.workspace-sidebar');
    const sidebarToggle = document.querySelector('[data-sidebar-toggle]');
    const sidebarClose = document.querySelector('[data-sidebar-close]');
    const sidebarOverlay = document.querySelector('[data-sidebar-overlay]');
    const setSidebar = (open) => {
        document.body.classList.toggle('sidebar-open', open);
        if (sidebarToggle) sidebarToggle.setAttribute('aria-expanded', String(open));
        if (sidebarOverlay) sidebarOverlay.hidden = !open;
        if (open) sidebarClose?.focus();
    };
    sidebarToggle?.addEventListener('click', () => setSidebar(true));
    sidebarClose?.addEventListener('click', () => { setSidebar(false); sidebarToggle?.focus(); });
    sidebarOverlay?.addEventListener('click', () => { setSidebar(false); sidebarToggle?.focus(); });
    sidebar?.querySelectorAll('a').forEach((link) => link.addEventListener('click', () => setSidebar(false)));
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && document.body.classList.contains('sidebar-open')) {
            setSidebar(false);
            sidebarToggle?.focus();
        }
    });
    document.querySelectorAll('.table-scroll').forEach((region) => {
        region.setAttribute('tabindex', '0');
        region.setAttribute('role', 'region');
        region.setAttribute('aria-label', region.getAttribute('aria-label') || 'Scrollable data table');
    });
});
