const role = document.querySelector('#role');
const scope = document.querySelector('#participation');
function syncScope() {
    const scoped = role.value !== '' && role.value !== 'ALL';
    const kind = role.selectedOptions[0]?.dataset.kind;
    scope.disabled = !scoped;
    scope.required = scoped && role.value !== 'CONTESTANT';
    scope.options[0].text = role.value === 'CONTESTANT' ? scope.dataset.independent : (scoped ? scope.dataset.scoped : scope.dataset.global);
    for (const option of scope.querySelectorAll('[data-kind]')) {
        option.disabled = option.hidden = option.dataset.kind !== kind;
    }
    if (!scoped || scope.selectedOptions[0]?.disabled) scope.value = '';
}
role.addEventListener('change', syncScope);
syncScope();
