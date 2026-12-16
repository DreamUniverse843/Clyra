const screenSize = window.matchMedia('(min-width: 992px)');
function syncView() {
    const selected = new URLSearchParams(location.search).get('view') || (screenSize.matches ? 'table' : 'cards');
    document.querySelectorAll('[data-user-view]').forEach(link => {
        const active = link.dataset.userView === selected;
        link.classList.toggle('active', active);
        link.setAttribute('aria-pressed', String(active));
    });
}
screenSize.addEventListener('change', syncView);
syncView();

$('.modal[id^="edit-"]').on('show.bs.modal', function (event) {
    const field = event.relatedTarget.dataset.editField;
    this.querySelector('.modal-title').textContent = event.relatedTarget.getAttribute('title') || event.relatedTarget.textContent.trim();
    for (const input of this.querySelectorAll('.form-control')) {
        input.disabled = input.name !== field;
        input.closest('.form-group').hidden = input.disabled;
    }
}).on('shown.bs.modal', function () {
    this.querySelector('.form-control:enabled').focus();
}).on('hidden.bs.modal', function () {
    this.querySelector('form').reset();
});
