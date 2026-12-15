const themeButton = document.getElementById('toggle-dark-mode');
if (themeButton) {
    function applyTheme(dark) {
        document.body.classList.toggle('dark-mode', dark);
        themeButton.setAttribute('aria-pressed', String(dark));
        themeButton.querySelector('i').className = dark ? 'fas fa-moon' : 'fas fa-sun';
    }
    applyTheme(localStorage.getItem('clyra.theme') === 'dark');
    themeButton.addEventListener('click', event => {
        event.preventDefault();
        const dark = !document.body.classList.contains('dark-mode');
        applyTheme(dark);
        localStorage.setItem('clyra.theme', dark ? 'dark' : 'light');
    });
}
