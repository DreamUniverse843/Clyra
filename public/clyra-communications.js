const kind = document.getElementById('kind');
const receiver = document.getElementById('receiver');

function syncAudience() {
    const privateMessage = kind.value === 'message';
    document.getElementById('public-notice').hidden = privateMessage;
    document.getElementById('audience').hidden = !privateMessage;
    for (const field of document.querySelectorAll('[data-recipient]')) {
        const active = privateMessage && receiver.value === field.dataset.recipient;
        const input = field.querySelector('input, select');
        field.hidden = !active;
        input.disabled = !active;
        input.required = active;
    }
}

kind.addEventListener('change', syncAudience);
receiver.addEventListener('change', syncAudience);
syncAudience();
