document.addEventListener('DOMContentLoaded', () => {
    const form = document.querySelector('[data-invoice-form]');

    if (!form) {
        return;
    }

    const debitTypes = readTypes('[data-debit-types]');
    const creditTypes = readTypes('[data-credit-types]');

    form.addEventListener('input', () => {
        recalc(form);
    });

    form.addEventListener('change', (event) => {
        const kindSelect = event.target.closest('[data-kind]');
        const serviceSelect = event.target.closest('[data-utility-type]');

        if (kindSelect) {
            fillTypes(kindSelect.closest('tr'), kindSelect.value, debitTypes, creditTypes);
        }

        if (serviceSelect) {
            const kindInput = serviceSelect.closest('tr')?.querySelector('[data-utility-kind]');

            if (kindInput) {
                kindInput.value = serviceSelect.value ? 'utility' : '';
            }
        }

        recalc(form);
    });

    form.querySelector('[data-add-utility]')?.addEventListener('click', () => {
        appendRow(form, '[data-utility-template]', '[data-utility-rows]');
        updateRemoveButtons(form);
    });

    form.querySelector('[data-add-journal]')?.addEventListener('click', () => {
        appendRow(form, '[data-journal-template]', '[data-journal-rows]');
        updateRemoveButtons(form);
    });

    form.querySelector('[data-remove-utility]')?.addEventListener('click', () => {
        removeLastRow('[data-utility-rows]');
        recalc(form);
        updateRemoveButtons(form);
    });

    form.querySelector('[data-remove-journal]')?.addEventListener('click', () => {
        removeLastRow('[data-journal-rows]');
        recalc(form);
        updateRemoveButtons(form);
    });

    recalc(form);
    updateRemoveButtons(form);
});

function readTypes(selector) {
    const node = document.querySelector(selector);

    if (!node) {
        return [];
    }

    try {
        return JSON.parse(node.textContent || '[]');
    } catch {
        return [];
    }
}

function appendRow(form, templateSelector, bodySelector) {
    const template = document.querySelector(templateSelector);
    const body = document.querySelector(bodySelector);

    if (!template || !body) {
        return;
    }

    const index = Number(form.dataset.nextIndex || '0');
    form.dataset.nextIndex = String(index + 1);
    const html = template.innerHTML.replaceAll('__INDEX__', String(index));
    body.insertAdjacentHTML('beforeend', html);
}

function removeLastRow(bodySelector) {
    const body = document.querySelector(bodySelector);
    const lastRow = body?.querySelector('tr:last-child');

    lastRow?.remove();
}

function updateRemoveButtons(form) {
    const utilityRows = document.querySelectorAll('[data-utility-rows] tr').length;
    const journalRows = document.querySelectorAll('[data-journal-rows] tr').length;
    const removeUtility = form.querySelector('[data-remove-utility]');
    const removeJournal = form.querySelector('[data-remove-journal]');

    if (removeUtility) {
        removeUtility.disabled = utilityRows === 0;
        removeUtility.classList.toggle('opacity-40', utilityRows === 0);
        removeUtility.classList.toggle('pointer-events-none', utilityRows === 0);
    }

    if (removeJournal) {
        removeJournal.disabled = journalRows === 0;
        removeJournal.classList.toggle('opacity-40', journalRows === 0);
        removeJournal.classList.toggle('pointer-events-none', journalRows === 0);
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
        option.dataset.slug = type.slug;
        select.appendChild(option);
    });
    select.disabled = types.length === 0;
}

function recalc(form) {
    const opening = Number(form.dataset.opening || '0');
    let calculatedUtil = 0;
    let chargedUtil = 0;
    let movement = 0;
    let extraRequired = 0;
    let extraPaid = 0;

    form.querySelectorAll('[data-line="utility"]').forEach((row) => {
        const previous = Number(row.querySelector('[data-prev-reading]')?.value || '');
        const current = Number(row.querySelector('[data-curr-reading]')?.value || '');
        const consumptionInput = row.querySelector('[data-consumption]');
        const service = row.querySelector('[data-utility-type]')?.value;

        if (service && Number.isFinite(previous) && Number.isFinite(current) && row.querySelector('[data-prev-reading]')?.value !== '' && row.querySelector('[data-curr-reading]')?.value !== '') {
            consumptionInput.value = (current - previous).toFixed(2);
        }

        if (!service) {
            return;
        }

        const calculated = Number(row.querySelector('[data-calculated]')?.value || '0');
        const chargedRaw = row.querySelector('[data-charged]')?.value;
        const charged = chargedRaw === '' ? calculated : Number(chargedRaw || '0');
        calculatedUtil += calculated;
        chargedUtil += charged;
        movement += charged;
    });

    form.querySelectorAll('[data-line="journal"]').forEach((row) => {
        const kind = row.querySelector('[data-kind]')?.value;
        const amount = Number(row.querySelector('[data-amount]')?.value || '0');
        const slug = row.querySelector('[data-type] option:checked')?.dataset.slug;

        if (kind === 'debit') {
            movement += amount;
            if (slug === 'deposit-reqd') {
                extraRequired += amount;
            }
        }

        if (kind === 'credit') {
            movement -= amount;
            if (slug === 'deposit-paid') {
                extraPaid += amount;
            }
        }
    });

    setText(form, '[data-invoice-total]', opening + movement);
    setText(form, '[data-calculated-util]', calculatedUtil);
    setText(form, '[data-charged-util]', chargedUtil);
    setText(form, '[data-deposit-required-label]', Number(form.dataset.depositRequired || '0') + extraRequired);
    setText(form, '[data-deposit-paid-label]', Number(form.dataset.depositPaid || '0') + extraPaid);
}

function setText(form, selector, value) {
    const node = form.querySelector(selector);

    if (node) {
        node.textContent = Number(value).toLocaleString('en-ZA', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        });
    }
}
