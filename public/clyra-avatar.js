const fileInput = document.querySelector('#avatar');
const preview = document.querySelector('#avatar-preview');
const currentAvatar = document.querySelector('#current-avatar');

fileInput.addEventListener('change', () => {
    const file = fileInput.files[0];
    if (preview.src) URL.revokeObjectURL(preview.src);
    preview.hidden = true;
    currentAvatar.hidden = false;
    fileInput.setCustomValidity('');
    if (!file) return;
    if (file.size > 2 * 1024 * 1024) {
        fileInput.setCustomValidity(fileInput.dataset.limit);
        fileInput.reportValidity();
        return;
    }
    preview.src = URL.createObjectURL(file);
});
preview.addEventListener('load', () => {
    preview.style.objectFit = 'cover';
    preview.hidden = false;
    currentAvatar.hidden = true;
});
preview.addEventListener('error', () => {
    fileInput.setCustomValidity(fileInput.dataset.invalid);
    fileInput.reportValidity();
});
