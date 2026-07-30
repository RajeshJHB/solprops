@extends('layouts.app')

@section('title', 'Edit tenant')

@section('content')
@php
    use App\Enums\TenantPersonKind;
    $openKind = old('kind');
    $editingPersonId = old('editing_person_id');
    $addContactOpen = $openKind === TenantPersonKind::Contact->value && blank($editingPersonId);
    $addOccupantOpen = $openKind === TenantPersonKind::Occupant->value && blank($editingPersonId);
@endphp
<div class="mx-auto max-w-3xl space-y-6">
    <div class="rounded-lg border border-slate-200 bg-white p-6">
        <h1 class="mb-6 text-2xl font-bold text-slate-900">Edit tenant</h1>

        @if(session('success'))
            <div class="mb-4 rounded border border-cyan-200 bg-brand-soft px-4 py-3 text-sm">{{ session('success') }}</div>
        @endif

        <form
            method="POST"
            action="{{ route('tenants.update', $tenant) }}"
            enctype="multipart/form-data"
            id="tenant-details-form"
            class="space-y-4"
        >
            @csrf
            @method('PUT')
            @include('tenants._form', ['tenant' => $tenant])
        </form>

        <div class="mt-6">
            @include('tenants.partials.attachment-upload', ['tenant' => $tenant])
        </div>

        @include('tenants.partials.people-sections', ['tenant' => $tenant, 'editable' => true])

        <div class="mt-6 flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap gap-3">
                <button
                    type="button"
                    data-people-open="{{ TenantPersonKind::Contact->value }}"
                    @class([
                        'rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50',
                        'hidden' => $addContactOpen,
                    ])
                >
                    Add contact
                </button>
                <button
                    type="button"
                    data-people-open="{{ TenantPersonKind::Occupant->value }}"
                    @class([
                        'rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50',
                        'hidden' => $addOccupantOpen,
                    ])
                >
                    Add occupant
                </button>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <form method="POST" action="{{ route('tenants.destroy', $tenant) }}" onsubmit="return confirm('Delete this tenant?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="rounded-lg px-4 py-2 text-sm font-medium text-red-600 hover:bg-red-50">Delete</button>
                </form>
                <a href="{{ route('tenants.show', $tenant) }}" class="rounded-lg px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100">Cancel</a>
                <button
                    type="submit"
                    form="tenant-details-form"
                    class="rounded-lg bg-brand px-4 py-2 text-sm font-semibold hover:bg-brand-hover"
                >
                    Save
                </button>
            </div>
        </div>
    </div>
</div>

@include('tenants.partials.attachment-preview-modal')

<script>
document.addEventListener('DOMContentLoaded', function () {
    const storageKey = 'tenant-edit-scroll:{{ $tenant->id }}';
    const saved = sessionStorage.getItem(storageKey);

    if (saved !== null) {
        sessionStorage.removeItem(storageKey);
        const top = Number.parseInt(saved, 10);

        if (!Number.isNaN(top)) {
            window.scrollTo(0, top);
        }
    }

    function rememberScroll() {
        sessionStorage.setItem(storageKey, String(window.scrollY));
    }

    document.querySelectorAll('#tenant-attachments form').forEach(function (form) {
        form.addEventListener('submit', rememberScroll);
    });

    const openButtons = document.querySelectorAll('[data-people-open]');

    function closeAllPeopleForms(except = null) {
        document.querySelectorAll('[data-people-form], [data-people-edit-form]').forEach(function (formWrap) {
            if (formWrap === except) {
                return;
            }

            formWrap.classList.add('hidden');
            formWrap.querySelector('form')?.reset();
        });

        document.querySelectorAll('[data-people-edit]').forEach(function (button) {
            button.classList.remove('hidden');
        });
    }

    function syncOpenButtons() {
        openButtons.forEach(function (button) {
            const kind = button.getAttribute('data-people-open');
            const section = document.querySelector('[data-people-section="' + kind + '"]');
            const formWrap = section?.querySelector('[data-people-form]');
            const isOpen = formWrap && !formWrap.classList.contains('hidden');

            button.classList.toggle('hidden', Boolean(isOpen));
        });
    }

    openButtons.forEach(function (button) {
        button.addEventListener('click', function () {
            const kind = button.getAttribute('data-people-open');
            const section = document.querySelector('[data-people-section="' + kind + '"]');
            const formWrap = section?.querySelector('[data-people-form]');

            closeAllPeopleForms(formWrap);
            formWrap?.classList.remove('hidden');
            formWrap?.querySelector('input[name="name"]')?.focus();
            syncOpenButtons();
        });
    });

    document.querySelectorAll('[data-people-cancel]').forEach(function (cancelButton) {
        cancelButton.addEventListener('click', function () {
            const formWrap = cancelButton.closest('[data-people-form]');
            formWrap?.querySelector('form')?.reset();
            formWrap?.classList.add('hidden');
            syncOpenButtons();
        });
    });

    document.querySelectorAll('[data-people-edit]').forEach(function (editButton) {
        editButton.addEventListener('click', function () {
            const personId = editButton.getAttribute('data-person-id');
            const formWrap = document.querySelector('[data-people-edit-form][data-person-id="' + personId + '"]');

            closeAllPeopleForms(formWrap);
            editButton.classList.add('hidden');
            formWrap?.classList.remove('hidden');
            formWrap?.querySelector('input[name="name"]')?.focus();
            syncOpenButtons();
        });
    });

    document.querySelectorAll('[data-people-edit-cancel]').forEach(function (cancelButton) {
        cancelButton.addEventListener('click', function () {
            const formWrap = cancelButton.closest('[data-people-edit-form]');
            const personId = formWrap?.getAttribute('data-person-id');
            const editButton = document.querySelector('[data-people-edit][data-person-id="' + personId + '"]');

            formWrap?.classList.add('hidden');
            editButton?.classList.remove('hidden');
            syncOpenButtons();
        });
    });

    syncOpenButtons();
});
</script>
@endsection
