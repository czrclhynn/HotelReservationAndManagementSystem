for (const button of document.querySelectorAll('[data-password-toggle]')) {
    const field = document.getElementById(button.getAttribute('aria-controls'));
    if (!field) {
        continue;
    }

    button.hidden = false;
    button.addEventListener('click', () => {
        const reveal = field.type === 'password';
        const action = reveal ? 'Hide' : 'Show';
        field.type = reveal ? 'text' : 'password';
        button.textContent = action;
        button.setAttribute('aria-label', `${action} ${button.dataset.passwordToggle}`);
    });
}
