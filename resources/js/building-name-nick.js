document.addEventListener('DOMContentLoaded', () => {
    const form = document.querySelector('[data-building-name-nick]');

    if (!form) {
        return;
    }

    const nameInput = form.querySelector('[name="building_name"]');
    const nickInput = form.querySelector('[name="building_nick_name"]');

    if (!nameInput || !nickInput) {
        return;
    }

    let lastCopied = nickInput.value === '' || nickInput.value === nameInput.value
        ? nameInput.value
        : null;

    nameInput.addEventListener('input', () => {
        if (nickInput.value !== '' && nickInput.value !== lastCopied) {
            return;
        }

        nickInput.value = nameInput.value;
        lastCopied = nameInput.value;
    });
});
