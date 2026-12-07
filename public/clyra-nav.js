const toggle = document.getElementById('nav-toggle');
if (toggle) {
    const narrow = matchMedia('(max-width: 991.98px)');
    const body = document.body;
    function sync() {
        toggle.setAttribute('aria-expanded', String(narrow.matches ? body.classList.contains('sidebar-open') : !body.classList.contains('sidebar-collapse')));
    }
    function close() {
        body.classList.remove('sidebar-open');
        sync();
    }
    toggle.addEventListener('click', () => {
        body.classList.toggle(narrow.matches ? 'sidebar-open' : 'sidebar-collapse');
        sync();
    });
    document.getElementById('nav-dismiss').addEventListener('click', close);
    document.addEventListener('keydown', event => { if (event.key === 'Escape') close(); });
    narrow.addEventListener('change', close);
    sync();
}
