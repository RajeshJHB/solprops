export function parseDecimal(value) {
    if (value === null || value === undefined || value === '') {
        return null;
    }

    if (typeof value === 'number') {
        return Number.isFinite(value) ? value : null;
    }

    const trimmed = String(value).trim().replace(/\s/g, '');

    if (trimmed === '') {
        return null;
    }

    let normalized = trimmed;

    if (trimmed.includes(',') && !trimmed.includes('.')) {
        normalized = trimmed.replace(',', '.');
    } else if (trimmed.includes('.') && trimmed.includes(',')) {
        normalized = trimmed.replace(/\./g, '').replace(',', '.');
    }

    const amount = Number(normalized);

    return Number.isFinite(amount) ? amount : null;
}

export function calculateUtilityCost(usage, bands, taxRate, includeTax = false) {
    const amount = parseDecimal(usage);
    const multiplier = includeTax ? parseDecimal(taxRate) ?? 1 : 1;

    if (amount === null || amount <= 0 || !Array.isArray(bands) || bands.length === 0) {
        return 0;
    }

    let remaining = amount;
    let subtotal = 0;
    let previousUpper = 0;
    const lastIndex = bands.length - 1;

    bands.forEach((band, index) => {
        if (remaining <= 0) {
            return;
        }

        const upper = parseDecimal(band?.units);
        const rate = (parseDecimal(band?.cost_per_unit) ?? 0) * (parseDecimal(band?.factor) ?? 1);
        const isOpenEnded = index === lastIndex || upper === null;
        const width = isOpenEnded ? remaining : Math.max(0, upper - previousUpper);
        const take = Math.min(remaining, width);

        subtotal += take * (Number.isFinite(rate) ? rate : 0);
        remaining -= take;

        if (!isOpenEnded) {
            previousUpper = upper;
        }
    });

    const total = subtotal * (Number.isFinite(multiplier) ? multiplier : 1);

    return Math.round(total * 100) / 100;
}
