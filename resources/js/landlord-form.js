document.addEventListener('DOMContentLoaded', () => {
    const form = document.querySelector('[data-landlord-form]');
    const checkbox = form?.querySelector('[data-charge-tax]');
    const fields = form?.querySelector('[data-tax-fields]');

    if (!checkbox || !fields) {
        return;
    }

    const sync = () => {
        const charging = checkbox.checked;
        fields.classList.toggle('hidden', !charging);
        fields.querySelectorAll('input, select').forEach((input) => {
            input.disabled = !charging;
        });
    };

    checkbox.addEventListener('change', sync);
    sync();
});
