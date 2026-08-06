@extends('layouts.app')

@section('title', 'Add unit')

@section('content')
<div class="mx-auto max-w-3xl rounded-lg border border-slate-200 bg-white p-6">
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-slate-900">Add unit</h1>
        <p class="mt-1 text-sm text-slate-600">
            {{ $property->building_name }} ({{ $property->building_nick_name }})
            · Physical unit details only. Lease details are set later.
        </p>
    </div>

    @if(session('success'))
        <div class="mb-4 rounded border border-cyan-200 bg-brand-soft px-4 py-3 text-sm">{{ session('success') }}</div>
    @endif

    <form id="add-unit-form" method="POST" action="{{ route('properties.units.store', $property) }}" class="space-y-6">
        @csrf

        @if($needsLandlord)
            <div>
                <label class="mb-1 block text-sm font-medium">Landlord *</label>
                <select name="landlord_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="">Select…</option>
                    @foreach($landlords as $landlord)
                        <option value="{{ $landlord->id }}" @selected(old('landlord_id') == $landlord->id)>
                            {{ $landlord->unique_code }} — {{ $landlord->displayName() }}
                        </option>
                    @endforeach
                </select>
                @error('landlord_id')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
                <p class="mt-1 text-xs text-slate-500">Required for the first unit on this property.</p>
            </div>
        @endif

        @include('units.partials.physical-fields', [
            'unit' => null,
            'nested' => false,
            'requireAddress' => true,
            'checkAddressUrl' => route('properties.units.check-address', $property),
        ])

        <div class="flex gap-3">
            <button
                id="save-unit-button"
                type="submit"
                class="rounded-lg bg-brand px-4 py-2 text-sm font-semibold hover:bg-brand-hover disabled:cursor-not-allowed disabled:opacity-50"
            >
                Save unit
            </button>
            <a href="{{ route('properties.show', $property) }}" class="rounded-lg px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100">Cancel</a>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const input = document.getElementById('unit_address');
    const status = document.getElementById('unit_address_status');
    const form = document.getElementById('add-unit-form');
    const saveButton = document.getElementById('save-unit-button');
    const checkUrl = input?.dataset.checkAddressUrl;

    if (!input || !status || !form || !saveButton || !checkUrl) {
        return;
    }

    const baseInputClass = 'w-full rounded-lg border px-3 py-2 text-sm';
    let debounceTimer = null;
    let requestToken = 0;
    let addressAvailable = null;

    function setStatus(message, state) {
        status.textContent = message;
        status.className = 'mt-1 text-xs ' + (
            state === 'error' ? 'text-red-600'
                : state === 'success' ? 'text-emerald-700'
                    : 'text-slate-500'
        );

        input.className = baseInputClass + ' ' + (
            state === 'error' ? 'border-red-400'
                : state === 'success' ? 'border-emerald-400'
                    : 'border-slate-300'
        );

        if (state === 'success') {
            addressAvailable = true;
        } else if (state === 'error') {
            addressAvailable = false;
        } else if (state === 'pending') {
            addressAvailable = null;
        } else {
            addressAvailable = null;
        }

        saveButton.disabled = addressAvailable === false || state === 'pending';
    }

    function resetStatus() {
        setStatus('Must be unique for this property.', 'idle');
    }

    async function checkAddress() {
        const address = input.value.trim();
        const token = ++requestToken;

        if (address === '') {
            resetStatus();
            return;
        }

        setStatus('Checking address…', 'pending');

        try {
            const url = new URL(checkUrl, window.location.origin);
            url.searchParams.set('unit_address', address);

            const response = await fetch(url.toString(), {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });

            if (token !== requestToken) {
                return;
            }

            if (!response.ok) {
                setStatus('Could not check address right now. You can still try saving.', 'idle');
                return;
            }

            const data = await response.json();

            if (token !== requestToken) {
                return;
            }

            setStatus(
                data.message || (data.available ? 'Address is available.' : 'This address is already used on this property.'),
                data.available ? 'success' : 'error'
            );
        } catch (error) {
            if (token !== requestToken) {
                return;
            }

            setStatus('Could not check address right now. You can still try saving.', 'idle');
        }
    }

    input.addEventListener('input', function () {
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(checkAddress, 350);
    });

    input.addEventListener('blur', function () {
        clearTimeout(debounceTimer);
        checkAddress();
    });

    form.addEventListener('submit', function (event) {
        if (input.value.trim() === '') {
            return;
        }

        if (addressAvailable === false || saveButton.disabled) {
            event.preventDefault();
            setStatus(addressAvailable === false
                ? 'This address is already used on this property.'
                : 'Please wait until the address check finishes.', addressAvailable === false ? 'error' : 'pending');
        }
    });

    if (input.value.trim() !== '') {
        checkAddress();
    }
});
</script>
@endsection
