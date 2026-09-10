document.addEventListener('DOMContentLoaded', () => {
    const form = document.querySelector('[data-property-address-form]');

    if (!form) {
        return;
    }

    const buildingSelect = form.querySelector('[data-building-select]');
    const mainAddress = form.querySelector('#main_address');
    const subAddress = form.querySelector('#unit_address');
    const status = form.querySelector('#unit_address_status');
    const saveButton = form.querySelector('[data-save-property]');
    const checkUrl = form.dataset.checkAddressUrl;
    const buildings = JSON.parse(form.dataset.buildings || '[]');
    const ignoreUnitId = form.dataset.ignoreUnitId || '';

    const baseInputClass = 'w-full rounded-lg border px-3 py-2 text-sm';
    const lockedClass = `${baseInputClass} cursor-not-allowed border-slate-300 bg-slate-50 text-slate-700`;
    const unlockedClass = `${baseInputClass} border-slate-300`;

    let debounceTimer = null;
    let requestToken = 0;
    let addressAvailable = null;

    function selectedBuilding() {
        if (!buildingSelect) {
            return null;
        }

        const id = Number.parseInt(buildingSelect.value, 10);

        if (!id) {
            return null;
        }

        return buildings.find((building) => Number(building.id) === id) ?? null;
    }

    function setMainAddressMode(locked, address) {
        if (!mainAddress) {
            return;
        }

        if (typeof address === 'string') {
            mainAddress.value = address;
        }

        mainAddress.readOnly = locked;
        mainAddress.required = !locked;
        mainAddress.className = locked ? lockedClass : unlockedClass;
    }

    function applyBuildingAddress() {
        if (!mainAddress || !buildingSelect) {
            return;
        }

        const building = selectedBuilding();

        setMainAddressMode(true, building?.address ?? '');
    }

    function setStatus(message, state) {
        if (!status || !subAddress) {
            return;
        }

        status.textContent = message;
        status.className = `mt-1 text-xs ${
            state === 'error' ? 'text-red-600'
                : state === 'success' ? 'text-emerald-700'
                    : 'text-slate-500'
        }`;

        if (!subAddress.readOnly) {
            subAddress.className = `${baseInputClass} ${
                state === 'error' ? 'border-red-400'
                    : state === 'success' ? 'border-emerald-400'
                        : 'border-slate-300'
            }`;
        }

        if (state === 'success') {
            addressAvailable = true;
        } else if (state === 'error') {
            addressAvailable = false;
        } else {
            addressAvailable = null;
        }

        if (saveButton) {
            // Only block Save for a known duplicate. Disabling during "pending"
            // drops the first click: leaving the billing ref field blurs, starts
            // a check, and disables the button before the click registers.
            saveButton.disabled = addressAvailable === false;
        }
    }

    function uniquenessHint() {
        return 'Must be unique for this building.';
    }

    function resetStatus() {
        setStatus(uniquenessHint(), 'idle');
    }

    async function checkAddress() {
        if (!subAddress || !checkUrl || !status) {
            return;
        }

        const address = subAddress.value.trim();
        const token = ++requestToken;

        if (address === '') {
            resetStatus();
            return;
        }

        setStatus('Checking billing ref…', 'pending');

        try {
            const url = new URL(checkUrl, window.location.origin);
            url.searchParams.set('unit_address', address);

            const building = selectedBuilding();
            if (building) {
                url.searchParams.set('property_id', String(building.id));
            }

            if (ignoreUnitId) {
                url.searchParams.set('ignore_unit_id', ignoreUnitId);
            }

            if (mainAddress) {
                url.searchParams.set('main_address', mainAddress.value.trim());
            }

            const response = await fetch(url.toString(), {
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });

            if (token !== requestToken) {
                return;
            }

            if (!response.ok) {
                setStatus('Could not check billing ref right now. You can still try saving.', 'idle');
                return;
            }

            const data = await response.json();

            if (token !== requestToken) {
                return;
            }

            setStatus(
                data.message || (data.available ? 'Billing ref is available.' : 'This billing ref is already used.'),
                data.available ? 'success' : 'error',
            );
        } catch {
            if (token !== requestToken) {
                return;
            }

            setStatus('Could not check address right now. You can still try saving.', 'idle');
        }
    }

    buildingSelect?.addEventListener('change', () => {
        applyBuildingAddress();
        checkAddress();
    });

    mainAddress?.addEventListener('input', () => {
        if (!mainAddress.readOnly) {
            checkAddress();
        }
    });

    subAddress?.addEventListener('input', () => {
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(checkAddress, 350);
    });

    subAddress?.addEventListener('blur', (event) => {
        const next = event.relatedTarget;

        if (next instanceof HTMLElement && (next === saveButton || next.closest('[data-save-property]'))) {
            return;
        }

        clearTimeout(debounceTimer);
        checkAddress();
    });

    form.addEventListener('submit', (event) => {
        if (addressAvailable === false) {
            event.preventDefault();
            setStatus(
                uniquenessHint().replace('Must be unique', 'This billing ref is already used'),
                'error',
            );
        }
    });

    applyBuildingAddress();

    if (subAddress?.value.trim()) {
        checkAddress();
    } else {
        resetStatus();
    }
});
