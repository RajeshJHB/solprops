document.addEventListener('DOMContentLoaded', () => {
    const root = document.querySelector('[data-lease-default-lines]');

    if (!root) {
        return;
    }

    const debitTypes = readTypes(root.querySelector('[data-debit-types]'));
    const creditTypes = readTypes(root.querySelector('[data-credit-types]'));

    root.addEventListener('change', (event) => {
        const kindSelect = event.target.closest('[data-kind]');

        if (kindSelect) {
            fillTypes(kindSelect.closest('tr'), kindSelect.value, debitTypes, creditTypes);
        }
    });

    root.querySelector('[data-add-default-line]')?.addEventListener('click', () => {
        appendRow(root);
        updateButtons(root);
    });

    root.querySelector('[data-remove-default-line]')?.addEventListener('click', () => {
        const rows = root.querySelectorAll('[data-default-line-rows] tr');

        if (rows.length <= 1) {
            return;
        }

        rows[rows.length - 1].remove();
        updateButtons(root);
    });

    updateButtons(root);
});

function readTypes(node) {
    if (!node) {
        return [];
    }

    try {
        return JSON.parse(node.textContent || '[]');
    } catch {
        return [];
    }
}

function fillTypes(row, kind, debitTypes, creditTypes) {
    const select = row?.querySelector('[data-type]');

    if (!select) {
        return;
    }

    const types = kind === 'debit' ? debitTypes : kind === 'credit' ? creditTypes : [];
    select.innerHTML = '<option value="">—</option>';
    types.forEach((type) => {
        const option = document.createElement('option');
        option.value = String(type.id);
        option.textContent = type.name;
        select.appendChild(option);
    });
}

function appendRow(root) {
    const template = root.querySelector('[data-default-line-template]');
    const body = root.querySelector('[data-default-line-rows]');

    if (!template || !body) {
        return;
    }

    const index = Number(root.dataset.nextIndex || '0');
    root.dataset.nextIndex = String(index + 1);
    body.insertAdjacentHTML('beforeend', template.innerHTML.replaceAll('__INDEX__', String(index)));
}

function updateButtons(root) {
    const count = root.querySelectorAll('[data-default-line-rows] tr').length;
    const remove = root.querySelector('[data-remove-default-line]');

    if (!remove) {
        return;
    }

    const disabled = count <= 1;
    remove.disabled = disabled;
    remove.classList.toggle('opacity-40', disabled);
    remove.classList.toggle('pointer-events-none', disabled);
}
