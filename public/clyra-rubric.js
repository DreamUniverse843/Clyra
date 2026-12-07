const rows = document.querySelector('#rubric-rows');
const add = document.querySelector('#add-dimension');
const template = document.querySelector('#rubric-template');

function syncRows() {
    const entries = [...rows.children];
    entries.forEach((row, index) => {
        row.querySelectorAll('input').forEach(input => {
            const field = input.dataset.field ?? input.name.split('[').at(-1).slice(0, -1);
            input.name = `rubric[${index}][${field}]`;
        });
        row.querySelector('[data-remove]').disabled = entries.length === 1;
    });
    add.disabled = entries.length >= 20;
}

add.addEventListener('click', () => {
    if (rows.children.length >= 20) return;
    rows.append(template.content.cloneNode(true));
    syncRows();
    rows.lastElementChild.querySelector('input').focus();
});

rows.addEventListener('click', event => {
    const remove = event.target.closest('[data-remove]');
    if (remove && rows.children.length > 1) {
        remove.closest('[data-rubric-row]').remove();
        syncRows();
        add.focus();
    }
});

syncRows();
