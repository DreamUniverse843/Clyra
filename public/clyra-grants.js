const role = document.querySelector('#role');
const scope = document.querySelector('#participation');
function syncScope() {
    const scoped = role.value !== '' && role.value !== 'ALL';
    const kind = role.value === 'SCHOOL_ADMIN' ? 'school' : 'score';
    scope.disabled = !scoped;
    scope.required = scoped;
    scope.options[0].text = scoped ? '选择赛事与单位' : '全系统';
    for (const option of scope.querySelectorAll('[data-kind]')) {
        option.disabled = option.hidden = option.dataset.kind !== kind;
    }
    if (!scoped || scope.selectedOptions[0]?.disabled) scope.value = '';
}
role.addEventListener('change', syncScope);
syncScope();
