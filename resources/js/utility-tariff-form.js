import { calculateUtilityCost, parseDecimal } from './utility-tariff';

document.addEventListener('DOMContentLoaded', () => {
    const form = document.querySelector('[data-utility-tariff-form]');

    if (!form) {
        return;
    }

    form.addEventListener('input', () => {
        preview(form);
    });

    form.addEventListener('change', () => {
        preview(form);
    });

    form.querySelector('[data-add-band]')?.addEventListener('click', () => {
        appendBand(form);
        preview(form);
    });

    form.querySelector('[data-remove-band]')?.addEventListener('click', () => {
        const rows = form.querySelectorAll('[data-tariff-bands] tr');

        if (rows.length <= 1) {
            return;
        }

        rows[rows.length - 1].remove();
        relabelBands(form);
        preview(form);
    });

    relabelBands(form);
    preview(form);
});

function appendBand(form) {
    const template = form.querySelector('[data-tariff-band-template]');
    const body = form.querySelector('[data-tariff-bands]');

    if (!template || !body) {
        return;
    }

    const index = body.querySelectorAll('tr').length;
    const html = template.innerHTML.replaceAll('__INDEX__', String(index));
    body.insertAdjacentHTML('beforeend', html);
    relabelBands(form);
}

function relabelBands(form) {
    let previousUpper = 0;
    const rows = [...form.querySelectorAll('[data-tariff-bands] tr')];

    rows.forEach((row, index) => {
        const label = row.querySelector('[data-band-label]');

        if (label) {
            label.textContent = String(index + 1);
        }

        const range = row.querySelector('[data-band-range]');

        if (range) {
            range.textContent = bandRangeLabel(previousUpper, parseDecimal(row.querySelector('[data-band-units]')?.value), index === rows.length - 1);
        }

        const upper = parseDecimal(row.querySelector('[data-band-units]')?.value);

        if (index !== rows.length - 1 && upper !== null) {
            previousUpper = upper;
        }

        row.querySelectorAll('input[name]').forEach((input) => {
            input.name = input.name.replace(/bands\[\d+]/, `bands[${index}]`);
        });
    });
}

function bandRangeLabel(previousUpper, upper, isLast) {
    if (isLast || upper === null) {
        return previousUpper <= 0 ? 'All usage' : `> ${previousUpper} kWh`;
    }

    const from = previousUpper <= 0 ? 0 : previousUpper + 1;

    return `${from}–${upper} kWh`;
}

function preview(form) {
    relabelBands(form);
    const usage = form.querySelector('[data-tariff-preview-usage]')?.value;
    const output = form.querySelector('[data-tariff-preview-cost]');
    const taxRate = Number(form.querySelector('[data-tariff-tax-rate]')?.value || '1');
    const includeTax = form.querySelector('[data-include-tax]')?.checked === true;
    const bands = [...form.querySelectorAll('[data-tariff-bands] tr')].map((row) => ({
        units: row.querySelector('[data-band-units]')?.value,
        cost_per_unit: row.querySelector('[data-band-cost]')?.value,
        factor: row.querySelector('[data-band-factor]')?.value,
    }));
    const cost = calculateUtilityCost(usage, bands, taxRate, includeTax);

    if (output) {
        output.textContent = cost.toLocaleString('en-ZA', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        });
    }
}
