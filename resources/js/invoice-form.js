import { calculateUtilityCost } from './utility-tariff';

document.addEventListener('DOMContentLoaded', () => {
    const form = document.querySelector('[data-invoice-form]');

    if (!form) {
        return;
    }

    const debitTypes = readTypes('[data-debit-types]');
    const creditTypes = readTypes('[data-credit-types]');
    const profiles = readTypes('[data-utility-profiles]');
    const profileSelect = form.querySelector('[data-invoice-utility-profile]');

    form.addEventListener('input', (event) => {
        if (event.target.matches('[data-charged]')) {
            markChargedManual(event.target);
        }

        recalc(form);
    });

    form.addEventListener('change', (event) => {
        const kindSelect = event.target.closest('[data-kind]');
        const serviceSelect = event.target.closest('[data-utility-type]');
        const billingSelect = event.target.closest('[data-utility-billing]');

        if (kindSelect) {
            fillTypes(kindSelect.closest('tr'), kindSelect.value, debitTypes, creditTypes);
        }

        if (serviceSelect) {
            const kindInput = serviceSelect.closest('tr')?.querySelector('[data-utility-kind]');

            if (kindInput) {
                kindInput.value = serviceSelect.value ? 'utility' : '';
            }

            fillPreviousReading(serviceSelect);
        }

        if (billingSelect) {
            const chargedInput = billingSelect.closest('tr')?.querySelector('[data-charged]');

            if (chargedInput) {
                delete chargedInput.dataset.chargedManual;
            }
        }

        recalc(form);
    });

    profileSelect?.addEventListener('change', () => {
        applyProfile(form, profiles, profileSelect.value);
        persistProfile(form, profileSelect.value);
    });

    form.querySelector('[data-add-utility]')?.addEventListener('click', () => {
        appendRow(form, '[data-utility-template]', '[data-utility-rows]');
        updateUtilityLineButtons(form);
    });

    form.querySelector('[data-add-journal]')?.addEventListener('click', () => {
        appendRow(form, '[data-journal-template]', '[data-journal-rows]');
        updateRemoveButtons(form);
    });

    form.querySelector('[data-remove-utility]')?.addEventListener('click', () => {
        removeLastRow('[data-utility-rows]');
        recalc(form);
        updateUtilityLineButtons(form);
    });

    form.querySelector('[data-remove-journal]')?.addEventListener('click', () => {
        removeLastRow('[data-journal-rows]');
        recalc(form);
        updateRemoveButtons(form);
    });

    preserveExistingChargedAmounts(form);
    recalc(form);
    updateUtilityLineButtons(form);
    updateRemoveButtons(form);
    bindOldInvoiceActions();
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

function readTariffs(selector) {
    const map = {};

    readTypes(selector).forEach((item) => {
        map[String(item.id)] = item;
    });

    return map;
}

function applyProfile(form, profiles, profileId) {
    const profile = profiles.find((item) => String(item.id) === String(profileId));
    const types = profile?.types || [];
    const max = types.length;

    form.dataset.maxUtilityLines = String(max);
    writeJson('[data-utility-tariffs]', profile?.tariffs || []);
    fillUtilityOptionsIn(document.querySelector('[data-utility-template]')?.content, types);

    while (utilityRowCount() > max) {
        removeLastRow('[data-utility-rows]');
    }

    if (utilityRowCount() === 0 && max > 0) {
        const target = Math.min(2, max);

        for (let index = 0; index < target; index += 1) {
            appendRow(form, '[data-utility-template]', '[data-utility-rows]');
        }
    }

    fillUtilityOptionsIn(form, types);
    updateEmptyMessage(form, profileId, types.length);
    updateUtilityLineButtons(form);
    recalc(form);
}

function persistProfile(form, profileId) {
    const url = form.dataset.utilityProfileUrl;
    const token = form.querySelector('input[name="_token"]')?.value;
    const leaseId = form.querySelector('input[name="unit_lease_id"]')?.value;

    if (!url || !token || !leaseId) {
        return;
    }

    fetch(url, {
        method: 'PUT',
        credentials: 'same-origin',
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': token,
            'X-Requested-With': 'XMLHttpRequest',
        },
        body: JSON.stringify({
            unit_lease_id: Number(leaseId),
            utility_profile_id: profileId ? Number(profileId) : null,
        }),
    }).catch(() => {});
}

function fillUtilityOptionsIn(root, types) {
    if (!root) {
        return;
    }

    root.querySelectorAll('[data-utility-type]').forEach((select) => {
        fillUtilityOptions(select, types);
        select.value = '';
        const row = select.closest('tr');
        const kindInput = row?.querySelector('[data-utility-kind]');

        if (kindInput) {
            kindInput.value = '';
        }

        clearUtilityReadings(row);
    });
}

function fillUtilityOptions(select, types) {
    select.innerHTML = '<option value="">None</option>';
    types.forEach((type) => {
        const option = document.createElement('option');
        option.value = String(type.id);
        option.textContent = type.name;
        option.dataset.slug = type.slug;
        select.appendChild(option);
    });
}

function fillPreviousReading(select) {
    const row = select.closest('tr');
    const previous = row?.querySelector('[data-prev-reading]');
    const slug = select.selectedOptions[0]?.dataset.slug;
    const readings = readPreviousReadings();

    if (!previous || previous.value !== '' || !slug || readings[slug] == null) {
        return;
    }

    previous.value = readings[slug];
}

function clearUtilityReadings(row) {
    if (!row) {
        return;
    }

    row.querySelectorAll('[data-prev-reading], [data-curr-reading], [data-consumption], [data-calculated], [data-charged]').forEach((input) => {
        input.value = '';
        delete input.dataset.chargedManual;
    });
}

function readPreviousReadings() {
    const data = readTypes('[data-previous-readings]');

    if (!data || Array.isArray(data) || typeof data !== 'object') {
        return {};
    }

    return data;
}

function writeJson(selector, value) {
    const node = document.querySelector(selector);

    if (node) {
        node.textContent = JSON.stringify(value);
    }
}

function updateEmptyMessage(form, profileId, typeCount) {
    const empty = form.querySelector('[data-utility-empty]');
    const text = form.querySelector('[data-utility-empty-text]');

    if (!empty) {
        return;
    }

    empty.classList.toggle('hidden', typeCount > 0);

    if (text) {
        text.textContent = profileId
            ? 'This profile has no utilities configured yet.'
            : 'Assign a utility profile on this lease ID to bill utilities.';
    }
}

function appendRow(form, templateSelector, bodySelector) {
    if (templateSelector === '[data-utility-template]') {
        const max = Number(form.dataset.maxUtilityLines || '0');

        if (utilityRowCount() >= max) {
            return;
        }
    }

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

function utilityRowCount() {
    return document.querySelectorAll('[data-utility-rows] tr').length;
}

function updateUtilityLineButtons(form) {
    updateRemoveButtons(form);
    const max = Number(form.dataset.maxUtilityLines || '0');
    const count = utilityRowCount();
    const add = form.querySelector('[data-add-utility]');

    if (!add) {
        return;
    }

    const atMax = count >= max;
    add.disabled = atMax;
    add.classList.toggle('opacity-40', atMax);
    add.classList.toggle('pointer-events-none', atMax);
}

function updateRemoveButtons(form) {
    const utilityRows = utilityRowCount();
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

function bindOldInvoiceActions() {
    const select = document.querySelector('[data-old-invoice]');
    const viewButton = document.querySelector('[data-view-old-invoice]');
    const editButton = document.querySelector('[data-edit-old-invoice]');

    if (!select || !viewButton || !editButton) {
        return;
    }

    const sync = () => {
        const option = select.selectedOptions[0];
        const viewUrl = option?.dataset.viewUrl || '';
        const editUrl = option?.dataset.editUrl || '';

        viewButton.disabled = viewUrl === '';
        editButton.disabled = editUrl === '';
        viewButton.classList.toggle('opacity-40', viewUrl === '');
        viewButton.classList.toggle('pointer-events-none', viewUrl === '');
        editButton.classList.toggle('opacity-40', editUrl === '');
        editButton.classList.toggle('pointer-events-none', editUrl === '');
    };

    select.addEventListener('change', sync);
    viewButton.addEventListener('click', () => {
        const url = select.selectedOptions[0]?.dataset.viewUrl;

        if (url) {
            window.location = url;
        }
    });
    editButton.addEventListener('click', () => {
        const url = select.selectedOptions[0]?.dataset.editUrl;

        if (url) {
            window.location = url;
        }
    });

    sync();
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

function preserveExistingChargedAmounts(form) {
    form.querySelectorAll('[data-line="utility"] [data-charged]').forEach((input) => {
        if (input.value !== '') {
            input.dataset.chargedManual = '1';
        }
    });
}

function markChargedManual(input) {
    const billing = input.closest('tr')?.querySelector('[data-utility-billing]')?.value;

    if (billing === 'postpaid') {
        input.dataset.chargedManual = '1';
    }
}

function setChargedEditable(input, editable) {
    input.readOnly = !editable;
    input.classList.toggle('border-slate-200', !editable);
    input.classList.toggle('bg-slate-50', !editable);
    input.classList.toggle('border-slate-300', editable);
    input.classList.toggle('bg-white', editable);
}

function applyChargedFromBilling(row, calculatedInput, calculated) {
    const billing = row.querySelector('[data-utility-billing]')?.value;
    const chargedInput = row.querySelector('[data-charged]');

    if (!chargedInput) {
        return;
    }

    if (billing === 'prepaid') {
        chargedInput.value = '0.00';
        delete chargedInput.dataset.chargedManual;
        setChargedEditable(chargedInput, false);

        return;
    }

    setChargedEditable(chargedInput, true);

    if (billing !== 'postpaid' || chargedInput.dataset.chargedManual === '1') {
        return;
    }

    if (calculatedInput?.value !== '' && Number.isFinite(calculated)) {
        chargedInput.value = calculated.toFixed(2);
    }
}

function recalc(form) {
    const opening = Number(form.dataset.opening || '0');
    const utilityTariffs = readTariffs('[data-utility-tariffs]');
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

        const tariff = utilityTariffs[service];
        const calculatedInput = row.querySelector('[data-calculated]');

        if (tariff?.bands?.length && consumptionInput?.value !== '') {
            const usage = Number(consumptionInput.value);

            if (Number.isFinite(usage) && calculatedInput) {
                calculatedInput.value = calculateUtilityCost(
                    usage,
                    tariff.bands,
                    Number(tariff.tax_rate || tariff.factor || 1),
                    Boolean(tariff.include_tax),
                ).toFixed(2);
            }
        }

        const calculated = Number(calculatedInput?.value || '0');
        applyChargedFromBilling(row, calculatedInput, calculated);
        const chargedRaw = row.querySelector('[data-charged]')?.value;
        const charged = chargedRaw === '' || chargedRaw === null ? 0 : Number(chargedRaw);
        const amountInput = row.querySelector('[data-utility-amount]');

        if (amountInput) {
            amountInput.value = Number.isFinite(charged) ? charged.toFixed(2) : '0.00';
        }

        if (!service) {
            return;
        }

        calculatedUtil += Number.isFinite(calculated) ? calculated : 0;

        if (Number.isFinite(charged)) {
            chargedUtil += charged;
            movement += charged;
        }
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
