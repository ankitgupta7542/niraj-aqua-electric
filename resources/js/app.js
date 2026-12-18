// Show / hide password fields rendered by <x-password-input>.
document.addEventListener('click', (event) => {
    const toggle = event.target.closest('[data-password-toggle]');

    if (!toggle) {
        return;
    }

    const field = toggle.closest('[data-password-field]');
    const input = field.querySelector('input');
    const willShow = input.type === 'password';

    input.type = willShow ? 'text' : 'password';
    field.querySelector('[data-icon="show"]').classList.toggle('hidden', willShow);
    field.querySelector('[data-icon="hide"]').classList.toggle('hidden', !willShow);

    const label = willShow ? 'Hide password' : 'Show password';
    toggle.setAttribute('aria-label', label);
    toggle.setAttribute('title', label);
});

// New bill form (only on the billing page).
const billForm = document.querySelector('[data-bill-form]');
if (billForm) {
    import('./bill-form.js').then(({ initBillForm }) => initBillForm(billForm));
}
