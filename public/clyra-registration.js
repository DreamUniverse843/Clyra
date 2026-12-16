(() => {
    const modal = document.getElementById('registration-modal');
    const preview = document.getElementById('registration-preview');
    const confirm = document.getElementById('registration-confirm');
    const next = modal.querySelector('[form="registration-preview"]');
    const submit = modal.querySelector('[form="registration-confirm"]');
    const back = document.getElementById('registration-back');
    const input = preview.elements.code;
    let pending;

    function reset() {
        pending?.abort();
        pending = null;
        input.classList.remove('is-invalid');
        preview.reset();
        confirm.elements.token.value = '';
        submit.hidden = back.hidden = confirm.hidden = true;
        preview.hidden = next.hidden = next.disabled = input.readOnly = false;
    }

    $(modal).on('shown.bs.modal', () => input.focus()).on('hidden.bs.modal', reset);
    back.addEventListener('click', () => {
        reset();
        input.focus();
    });
    preview.addEventListener('submit', async event => {
        event.preventDefault();
        if (pending || preview.hidden) return;
        const request = new AbortController();
        pending = request;
        next.disabled = input.readOnly = true;
        input.classList.remove('is-invalid');
        try {
            const response = await fetch(preview.action, {
                method: 'POST', headers: { Accept: 'application/json' },
                body: new FormData(preview), signal: request.signal
            });
            const data = await response.json();
            if (!response.ok) {
                throw new Error(response.status === 429 ? preview.dataset.limit : data.errors?.code?.[0] || preview.dataset.error);
            }
            if (request.signal.aborted) return;
            confirm.elements.token.value = data.token;
            for (const field of confirm.querySelectorAll('[data-detail]')) {
                const value = data[field.dataset.detail];
                field.previousElementSibling.hidden = field.hidden = !value;
                field.textContent = value ?? '';
            }
            preview.hidden = next.hidden = true;
            submit.hidden = back.hidden = confirm.hidden = false;
            modal.querySelector('.modal-body').scrollTop = 0;
            back.focus();
        } catch (error) {
            if (request.signal.aborted) return;
            document.getElementById('registration-error').textContent = error.constructor === Error ? error.message : preview.dataset.error;
            input.classList.add('is-invalid');
            input.select();
        } finally {
            if (pending === request) {
                pending = null;
                next.disabled = input.readOnly = false;
            }
        }
    });
})();
