(() => {
    const form = document.getElementById('appearance');
    const header = document.querySelector('.main-header');
    const sidebar = document.querySelector('.main-sidebar');

    function preview() {
        const navbar = form.querySelector('[name="navbar_color"]:checked');
        header.className = 'main-header navbar navbar-expand navbar-' + navbar.value + ' navbar-' + navbar.dataset.tone;
        const mode = form.elements.sidebar_mode.value;
        const current = Array.from(sidebar.classList).find(name => /^sidebar-(dark|light)-/.test(name));
        sidebar.classList.replace(current, 'sidebar-' + mode + '-' + form.elements.sidebar_color.value);
    }

    const footer = document.getElementById('footer-preview');
    const buttons = form.querySelectorAll('[data-preview]');
    buttons.forEach(button => button.addEventListener('click', async () => {
        const fields = new FormData();
        for (const name of ['_token', 'footer', 'footer_en', 'footer_credit', 'footer_credit_en']) {
            fields.set(name, form.elements[name].value);
        }
        fields.set('locale', button.dataset.preview);
        buttons.forEach(item => item.disabled = true);
        try {
            const response = await fetch(footer.dataset.url, {
                method: 'POST', body: fields, headers: { Accept: 'application/json' }, redirect: 'error'
            });
            if (!response.ok) throw new Error();
            footer.innerHTML = await response.text();
        } catch {
            footer.textContent = footer.dataset.error;
        } finally {
            buttons.forEach(item => item.disabled = false);
        }
    }));

    form.addEventListener('change', preview);
    document.getElementById('default-colors').addEventListener('click', () => {
        form.elements.navbar_color.value = 'cyan';
        form.elements.sidebar_color.value = 'maroon';
        form.elements.sidebar_mode.value = 'dark';
        preview();
    });
    preview();
})();
