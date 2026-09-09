document.addEventListener('DOMContentLoaded', () => {
    const root = document.querySelector('[data-lease-note-lines]');

    if (!root) {
        return;
    }

    root.querySelector('[data-add-note-line]')?.addEventListener('click', () => {
        appendRow(root);
        updateButtons(root);
    });

    root.querySelector('[data-remove-note-line]')?.addEventListener('click', () => {
        const rows = root.querySelectorAll('[data-note-line-rows] tr');

        if (rows.length <= 1) {
            return;
        }

        rows[rows.length - 1].remove();
        updateButtons(root);
    });

    updateButtons(root);
});

function appendRow(root) {
    const template = root.querySelector('[data-note-line-template]');
    const body = root.querySelector('[data-note-line-rows]');

    if (!template || !body) {
        return;
    }

    const index = Number(root.dataset.nextIndex || '0');
    root.dataset.nextIndex = String(index + 1);
    body.insertAdjacentHTML('beforeend', template.innerHTML.replaceAll('__INDEX__', String(index)));
}

function updateButtons(root) {
    const count = root.querySelectorAll('[data-note-line-rows] tr').length;
    const remove = root.querySelector('[data-remove-note-line]');

    if (!remove) {
        return;
    }

    const disabled = count <= 1;
    remove.disabled = disabled;
    remove.classList.toggle('opacity-40', disabled);
    remove.classList.toggle('pointer-events-none', disabled);
}
