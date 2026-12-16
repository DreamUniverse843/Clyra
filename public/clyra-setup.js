const generate = document.getElementById('use-generated');
generate.addEventListener('click', () => {
    const password = generate.dataset.password;
    generate.form.elements.password.value = password;
    generate.form.elements.password_confirmation.value = password;
    const output = document.getElementById('generated-value');
    output.textContent = generate.dataset.label + password;
    output.hidden = false;
});
